<?php

namespace App\Services\Gold;

use App\Domain\Gold\Exact;
use App\Models\Customer;
use App\Models\FiscalYear;
use App\Models\Gold\GoldDeal;
use App\Models\Gold\GoldDealLine;
use App\Models\Gold\GoldPiece;
use App\Models\Gold\GoldRateSnapshot;
use App\Models\Gold\GoldTaxPolicy;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * First operational slice: supplier receipt (unpaid) and plain-gold retail sale
 * (unpaid). Both commit the physical item and the balanced legacy journal atomically.
 * Cash settlement, exchanges and used-gold purchases require separate approved workflows.
 */
final class GoldRetailService
{
    public function __construct(
        private readonly GoldPricingService $pricing,
        private readonly GoldAccountingService $accounting,
        private readonly GoldInventoryService $inventory,
    ) {}

    /** @return array{0:int,1:int} */
    private function context(User $user): array
    {
        $companyId = getActiveLegacyCompany();
        $yearId = getActiveFiscalYear();
        if (! $companyId || ! $yearId || ! $user->fiscalYears()->whereKey($yearId)
            ->where('legacy_company_id', $companyId)->exists()) {
            throw ValidationException::withMessages(['company_id' => 'سال مالی/شرکت انتخاب‌شده معتبر نیست.']);
        }
        if (FiscalYear::whereKey($yearId)->whereNotNull('closed_at')->exists()) {
            throw ValidationException::withMessages(['fiscal_year_id' => 'سال مالی بسته است.']);
        }
        return [$companyId, $yearId];
    }

    private function customer(int $customerId, int $companyId, int $yearId): Customer
    {
        $customer = Customer::withoutGlobalScopes()->whereKey($customerId)
            ->where('company_id', $companyId)->where('fiscal_year_id', $yearId)->first();
        if (! $customer || ! $customer->subject_id) {
            throw ValidationException::withMessages(['customer_id' => 'مشتری/تأمین‌کننده فاقد حساب معتبر در همین سال مالی است.']);
        }
        $this->accounting->assertSubject((int) $customer->subject_id, $yearId);

        return $customer;
    }

    /** Supplier credit purchase. Both inventory and supplier ledger are posted. */
    public function receivePiece(User $user, array $input): GoldPiece
    {
        [$companyId, $yearId] = $this->context($user);
        $this->pricing->validatePlainPiece($input['stone_weight_g'] ?? '0');
        $gross = Exact::weight($input['gross_weight_g']);
        $net = Exact::weight($input['net_gold_weight_g']);
        if (! Exact::number($gross)->isEqualTo($net)) {
            throw ValidationException::withMessages(['net_gold_weight_g' => 'برای کالای بدون سنگ، وزن خالص و ناخالص باید برابر باشد.']);
        }
        $fineness = Exact::fineness($input['fineness_per_mille']);
        $cost = Exact::rial($input['acquisition_cost_rial'], false);
        $supplierId = (int) $input['supplier_customer_id'];
        $sku = trim($input['sku']);
        if ($sku === '') {
            throw ValidationException::withMessages(['sku' => 'شناسه کالا الزامی است.']);
        }

        return DB::transaction(function () use ($user, $input, $companyId, $yearId, $gross, $net, $fineness, $cost, $supplierId, $sku) {
            $customer = $this->customer($supplierId, $companyId, $yearId);
            $settings = $this->accounting->setting($companyId, $yearId);
            $piece = GoldPiece::create([
                'company_id' => $companyId,
                'sku' => $sku,
                'name' => $input['name'],
                'location' => $input['location'] ?? 'ویترین',
                'gross_weight_g' => $gross,
                'stone_weight_g' => '0',
                'net_gold_weight_g' => $net,
                'fineness_per_mille' => $fineness,
                'equivalent_750_weight_g' => Exact::equivalent750($net, $fineness),
                'acquisition_cost_rial' => $cost,
                'supplier_customer_id' => $customer->id,
                'origin' => 'supplier_purchase',
                'status' => 'available',
                'created_by' => $user->id,
            ]);
            $doc = $this->accounting->post($user, $companyId, $yearId, 'خرید نسیه قطعه طلا '.$sku, [
                ['subject_id' => (int) $settings->inventory_subject_id, 'value' => '-'.$cost, 'desc' => 'ورود کالای طلا '.$sku],
                ['subject_id' => (int) $customer->subject_id, 'value' => $cost, 'desc' => 'بستانکار تأمین‌کننده '.$sku],
            ]);
            $piece->acquisition_document_id = $doc->id;
            $piece->save();
            DB::table('gold_inventory_movements')->insert([
                'company_id' => $companyId, 'gold_piece_id' => $piece->id,
                'type' => 'supplier_receipt', 'to_location' => $piece->location,
                'net_weight_g' => $net, 'equivalent_750_weight_g' => $piece->equivalent_750_weight_g,
                'performed_by' => $user->id, 'created_at' => now(),
            ]);

            return $piece;
        }, 3);
    }

    /** Quotation is non-posting. Only the server's most recent rate/policy are used. */
    public function quote(User $user, int $pieceId, array $input): array
    {
        [$companyId, $yearId] = $this->context($user);
        // A quote must not look valid for an unknown customer or one without
        // a financial account in the current company and fiscal year.
        $this->customer((int) $input['customer_id'], $companyId, $yearId);
        $piece = GoldPiece::where('company_id', $companyId)->findOrFail($pieceId);
        if (! $this->inventory->maySell($piece, (int) $input['customer_id'])) {
            throw ValidationException::withMessages(['gold_piece_id' => 'قطعه برای این مشتری قابل فروش نیست.']);
        }
        [$rate, $policy] = $this->rateAndTax($companyId);

        $price = $this->quotePiece($piece, $rate, $policy, $input);
        $price['rate_snapshot_id'] = (string) $rate->id;
        $price['tax_policy_id'] = (string) $policy->id;

        return $price;
    }

    /**
     * Posts an unpaid customer invoice, without pretending a cash/card payment occurred.
     * A repeated key is accepted only for the identical customer, piece and amounts.
     */
    public function sell(User $user, int $pieceId, array $input): GoldDeal
    {
        [$companyId, $yearId] = $this->context($user);
        $idempotencyKey = $input['idempotency_key'];

        return DB::transaction(function () use ($user, $companyId, $yearId, $pieceId, $input, $idempotencyKey) {
            $existing = GoldDeal::where('company_id', $companyId)
                ->where('idempotency_key', $idempotencyKey)->lockForUpdate()->first();
            if ($existing) {
                $original = $existing->pricing_snapshot['request'] ?? [];
                if ((int) $existing->customer_id !== (int) $input['customer_id']
                    || (int) $existing->lines()->value('gold_piece_id') !== $pieceId
                    || $original !== $this->priceInputs($input)) {
                    throw ValidationException::withMessages(['idempotency_key' => 'این شناسه قبلاً برای معامله متفاوت استفاده شده است.']);
                }
                return $existing;
            }
            $customer = $this->customer((int) $input['customer_id'], $companyId, $yearId);
            $piece = GoldPiece::where('company_id', $companyId)->whereKey($pieceId)
                ->lockForUpdate()->firstOrFail();
            if (! $this->inventory->maySell($piece, (int) $input['customer_id'])) {
                throw ValidationException::withMessages(['gold_piece_id' => 'این قطعه فروخته شده یا برای مشتری دیگری رزرو شده است.']);
            }
            [$rate, $policy] = $this->rateAndTax($companyId);
            $price = $this->quotePiece($piece, $rate, $policy, $input);
            if ((string) $rate->id !== (string) $input['rate_snapshot_id']
                || (string) $policy->id !== (string) $input['tax_policy_id']
                || $price['total_rial'] !== Exact::rial($input['expected_total_rial'])) {
                throw ValidationException::withMessages([
                    'rate' => 'پیش‌فاکتور منقضی شده یا نرخ/مالیات تغییر کرده است؛ مجدداً محاسبه کنید.',
                ]);
            }
            $settings = $this->accounting->setting($companyId, $yearId);

            $deal = GoldDeal::create([
                'company_id' => $companyId, 'fiscal_year_id' => $yearId,
                'customer_id' => $customer->id, 'rate_snapshot_id' => $rate->id,
                'tax_policy_id' => $policy->id, 'type' => 'sale', 'status' => 'draft',
                'idempotency_key' => $idempotencyKey,
                'pricing_snapshot' => ['request' => $this->priceInputs($input), 'price' => $price,
                    'tax_source' => $policy->source_reference, 'rate_source' => $rate->source_reference],
                'total_rial' => $price['total_rial'], 'created_by' => $user->id,
            ]);
            GoldDealLine::create([
                'gold_deal_id' => $deal->id, 'gold_piece_id' => $piece->id,
                'piece_snapshot' => $piece->only(['sku','name','net_gold_weight_g','fineness_per_mille',
                    'acquisition_cost_rial','equivalent_750_weight_g']),
                'pricing_snapshot' => $price,
            ]);

            $revenue = (string) Exact::number($price['metal_base_rial'])
                ->plus($price['making_fee_rial'])->plus($price['seller_profit_rial'])
                ->plus($price['commission_rial']);
            $cost = Exact::rial((string) $piece->acquisition_cost_rial, false);
            $doc = $this->accounting->post($user, $companyId, $yearId, 'فروش نسیه طلای '.$piece->sku, [
                ['subject_id' => (int) $customer->subject_id, 'value' => '-'.$price['total_rial'], 'desc' => 'بدهکار مشتری'],
                ['subject_id' => (int) $settings->sales_subject_id, 'value' => $revenue, 'desc' => 'درآمد فروش ساخته‌شده'],
                ['subject_id' => (int) $settings->vat_subject_id, 'value' => $price['vat_rial'], 'desc' => 'مالیات و عوارض فروش'],
                ['subject_id' => (int) $settings->inventory_subject_id, 'value' => $cost, 'desc' => 'خروج موجودی با بهای واقعی قطعه'],
                ['subject_id' => (int) $settings->cogs_subject_id, 'value' => '-'.$cost, 'desc' => 'بهای تمام‌شده قطعه'],
            ]);
            $piece->status = 'sold';
            $piece->reserved_until = null;
            $piece->reserved_for_customer_id = null;
            $piece->reserved_by = null;
            $piece->save();
            DB::table('gold_inventory_movements')->insert([
                'company_id' => $companyId, 'gold_piece_id' => $piece->id, 'gold_deal_id' => $deal->id,
                'type' => 'sale', 'from_location' => $piece->location,
                'net_weight_g' => $piece->net_gold_weight_g,
                'equivalent_750_weight_g' => $piece->equivalent_750_weight_g,
                'performed_by' => $user->id, 'created_at' => now(),
            ]);
            $deal->document_id = $doc->id;
            $deal->status = 'posted';
            $deal->posted_at = now();
            $deal->save();
            DB::table('gold_moadian_submissions')->insert([
                'gold_deal_id' => $deal->id, 'status' => 'not_submitted',
                'created_at' => now(), 'updated_at' => now(),
            ]);
            return $deal;
        }, 3);
    }

    /** @return array{GoldRateSnapshot, GoldTaxPolicy} */
    private function rateAndTax(int $companyId): array
    {
        $rate = GoldRateSnapshot::where('company_id', $companyId)->latest('id')->first();
        if (! $rate || $rate->created_at->lt(now()->subHours(24))) {
            throw ValidationException::withMessages(['rate' => 'نرخ معتبر ۲۴ ساعت اخیر ثبت نشده است.']);
        }
        $tax = GoldTaxPolicy::where('company_id', $companyId)
            ->whereDate('effective_from', '<=', now()->toDateString())
            ->orderByDesc('effective_from')->first();
        if (! $tax) {
            throw ValidationException::withMessages(['vat' => 'قانون مالیات مصوب برای تاریخ معامله ثبت نشده است.']);
        }
        return [$rate, $tax];
    }

    private function quotePiece(GoldPiece $piece, GoldRateSnapshot $rate, GoldTaxPolicy $policy, array $input): array
    {
        $this->pricing->validatePlainPiece((string) $piece->stone_weight_g);
        // DECIMAL values can be hydrated as '750' (SQLite) or '750.00' (MySQL).
        // Compare exact numeric values instead of their database-specific string form.
        if (! Exact::number((string) $rate->base_fineness)->isEqualTo('750')) {
            throw ValidationException::withMessages(['rate' => 'فقط نرخ با مبنای عیار ۷۵۰ پشتیبانی می‌شود.']);
        }
        return $this->pricing->quote((string) $piece->net_gold_weight_g,
            (string) $piece->fineness_per_mille, (string) $rate->rate_per_gram_750_rial,
            $input['making_fee_rial'], $input['seller_profit_rial'],
            $input['commission_rial'], (string) $policy->vat_percent);
    }

    private function priceInputs(array $input): array
    {
        return [
            'making_fee_rial' => Exact::rial($input['making_fee_rial']),
            'seller_profit_rial' => Exact::rial($input['seller_profit_rial']),
            'commission_rial' => Exact::rial($input['commission_rial']),
            'rate_snapshot_id' => (string) ($input['rate_snapshot_id'] ?? ''),
            'tax_policy_id' => (string) ($input['tax_policy_id'] ?? ''),
            'expected_total_rial' => (string) ($input['expected_total_rial'] ?? ''),
        ];
    }
}
