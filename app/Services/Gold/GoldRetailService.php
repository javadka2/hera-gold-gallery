<?php

namespace App\Services\Gold;

use App\Domain\Gold\Exact;
use App\Enums\ChequeType;
use App\Models\Customer;
use App\Models\FiscalYear;
use App\Models\Gold\GoldDeal;
use App\Models\Gold\GoldDealLine;
use App\Models\Gold\GoldPiece;
use App\Models\Gold\GoldPieceCategory;
use App\Models\Gold\GoldRateSnapshot;
use App\Models\Gold\GoldTaxPolicy;
use App\Models\Payment;
use App\Models\User;
use App\Services\ChequeService;
use App\Services\DocumentService;
use App\Services\PaymentService;
use Brick\Math\BigDecimal;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Supplier receipt and single-piece retail sale with atomic accounting postings. */
final class GoldRetailService
{
    public function __construct(
        private readonly GoldPricingService $pricing,
        private readonly GoldAccountingService $accounting,
        private readonly GoldInventoryService $inventory,
        private readonly PaymentService $payments,
        private readonly ChequeService $cheques,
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

        return [(int) $companyId, (int) $yearId];
    }

    private function customer(int $customerId, int $companyId, int $yearId): Customer
    {
        $customer = Customer::withoutGlobalScopes()->whereKey($customerId)
            ->where('company_id', $companyId)->where('fiscal_year_id', $yearId)->where('is_customer', true)->first();
        if (! $customer || ! $customer->subject_id) {
            throw ValidationException::withMessages(['customer_id' => 'مشتری/تأمین‌کننده فاقد حساب معتبر در همین سال مالی است.']);
        }
        $this->accounting->assertSubject((int) $customer->subject_id, $yearId);

        return $customer;
    }

    private function supplier(int $supplierId, int $companyId, int $yearId): Customer
    {
        $supplier = Customer::withoutGlobalScopes()->whereKey($supplierId)
            ->where('company_id', $companyId)->where('fiscal_year_id', $yearId)
            ->where('is_supplier', true)->first();
        if (! $supplier || ! $supplier->subject_id) {
            throw ValidationException::withMessages(['supplier_customer_id' => 'تأمین‌کننده فاقد حساب معتبر در همین سال مالی است.']);
        }
        $this->accounting->assertSubject((int) $supplier->subject_id, $yearId);

        return $supplier;
    }

    /** Supplier credit purchase. Inventory and supplier ledger are posted together. */
    public function receivePiece(User $user, array $input): GoldPiece
    {
        [$companyId, $yearId] = $this->context($user);
        $net = Exact::weight($input['net_gold_weight_g']);
        $karat = Exact::karat($input['karat']);
        $fineness = Exact::karatToFineness($karat);
        $equivalent750 = Exact::equivalent750($net, $fineness);
        $makingFeePercent = Exact::percent($input['making_fee_percent']);
        $cost = Exact::rial($input['acquisition_cost_rial'], false);
        $supplierId = (int) $input['supplier_customer_id'];
        $categoryId = (int) $input['category_id'];
        $sku = trim($input['sku']);

        if ($sku === '') {
            throw ValidationException::withMessages(['sku' => 'شناسه کالا الزامی است.']);
        }

        return DB::transaction(function () use (
            $user, $input, $companyId, $yearId, $net, $fineness, $equivalent750,
            $makingFeePercent, $cost, $supplierId, $categoryId, $sku
        ) {
            $supplier = $this->supplier($supplierId, $companyId, $yearId);
            $category = GoldPieceCategory::where('company_id', $companyId)
                ->where('is_active', true)->find($categoryId);
            if (! $category) {
                throw ValidationException::withMessages(['category_id' => 'دسته‌بندی انتخاب‌شده معتبر نیست.']);
            }

            $settings = $this->accounting->setting($companyId, $yearId);
            $piece = GoldPiece::create([
                'company_id' => $companyId,
                'category_id' => $category->id,
                'sku' => $sku,
                'name' => trim($input['name']),
                'net_gold_weight_g' => $net,
                'fineness_per_mille' => $fineness,
                'equivalent_750_weight_g' => $equivalent750,
                'making_fee_percent' => $makingFeePercent,
                'acquisition_cost_rial' => $cost,
                'supplier_customer_id' => $supplier->id,
                'origin' => 'supplier_purchase',
                'status' => 'available',
                'created_by' => $user->id,
            ]);

            $doc = $this->accounting->post($user, $companyId, $yearId, 'خرید نسیه قطعه طلا '.$sku, [
                ['subject_id' => (int) $settings->inventory_subject_id, 'value' => '-'.$cost, 'desc' => 'ورود کالای طلا '.$sku],
                ['subject_id' => (int) $supplier->subject_id, 'value' => $cost, 'desc' => 'بستانکار تأمین‌کننده '.$sku],
            ]);
            $piece->acquisition_document_id = $doc->id;
            $piece->save();

            DB::table('gold_inventory_movements')->insert([
                'company_id' => $companyId,
                'gold_piece_id' => $piece->id,
                'type' => 'supplier_receipt',
                'net_weight_g' => $net,
                'equivalent_750_weight_g' => $equivalent750,
                'performed_by' => $user->id,
                'created_at' => now(),
            ]);

            return $piece;
        }, 3);
    }

    /** Non-posting quote using the latest manually-entered rate and active tax policy. */
    public function quote(User $user, int $pieceId, array $input): array
    {
        [$companyId, $yearId] = $this->context($user);
        $this->customer((int) $input['customer_id'], $companyId, $yearId);
        $piece = GoldPiece::where('company_id', $companyId)->findOrFail($pieceId);
        if (! $this->inventory->maySell($piece, (int) $input['customer_id'])) {
            throw ValidationException::withMessages(['gold_piece_id' => 'قطعه برای این مشتری قابل فروش نیست.']);
        }

        [$rate, $policy] = $this->rateAndTax($companyId);
        $price = $this->quotePiece($piece, $rate, $input);
        $price['rate_snapshot_id'] = (string) $rate->id;
        $price['tax_policy_id'] = (string) $policy->id;

        return $price;
    }

    /**
     * Posts a single-piece retail sale. Editable weight/karat values are stored
     * in the immutable sale snapshot; the registered stock master is unchanged.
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
                $settlement = $this->settlementSnapshot($input, (string) $existing->total_rial, $yearId);
                $originalSettlement = $existing->pricing_snapshot['settlement'] ?? $this->defaultSettlementSnapshot();
                if ((int) $existing->customer_id !== (int) $input['customer_id']
                    || (int) $existing->lines()->value('gold_piece_id') !== $pieceId
                    || $original !== $this->priceInputs($input)
                    || $originalSettlement !== $settlement) {
                    throw ValidationException::withMessages(['idempotency_key' => 'این شناسه قبلاً برای معامله یا روش تسویه متفاوت استفاده شده است.']);
                }

                return $existing;
            }

            $customer = $this->customer((int) $input['customer_id'], $companyId, $yearId);
            $piece = GoldPiece::where('company_id', $companyId)->whereKey($pieceId)
                ->lockForUpdate()->firstOrFail();
            if ($piece->status === 'reserved' && $piece->reserved_until?->isPast()) {
                $this->inventory->clearReservation($piece, $user, 'reservation_expired');
            }
            if (! $this->inventory->maySell($piece, (int) $input['customer_id'])) {
                throw ValidationException::withMessages(['gold_piece_id' => 'این قطعه فروخته شده یا برای مشتری دیگری رزرو شده است.']);
            }

            [$rate, $policy] = $this->rateAndTax($companyId);
            $price = $this->quotePiece($piece, $rate, $input);
            $price['rate_snapshot_id'] = (string) $rate->id;
            $price['tax_policy_id'] = (string) $policy->id;

            if ((string) $rate->id !== (string) $input['rate_snapshot_id']
                || (string) $policy->id !== (string) $input['tax_policy_id']
                || $price['total_rial'] !== Exact::rial($input['expected_total_rial'])) {
                throw ValidationException::withMessages([
                    'rate' => 'پیش‌فاکتور منقضی شده یا نرخ/مالیات تغییر کرده است؛ مجدداً محاسبه کنید.',
                ]);
            }

            $settlement = $this->settlementSnapshot($input, (string) $price['total_rial'], $yearId);
            $settings = $this->accounting->setting($companyId, $yearId);
            $deal = GoldDeal::create([
                'company_id' => $companyId,
                'fiscal_year_id' => $yearId,
                'customer_id' => $customer->id,
                'rate_snapshot_id' => $rate->id,
                'tax_policy_id' => $policy->id,
                'type' => 'sale',
                'status' => 'draft',
                'idempotency_key' => $idempotencyKey,
                'pricing_snapshot' => [
                    'request' => $this->priceInputs($input),
                    'price' => $price,
                    'tax_source' => $policy->source_reference,
                    'rate_source' => $rate->source_reference,
                    'settlement' => $settlement,
                ],
                'total_rial' => $price['total_rial'],
                'created_by' => $user->id,
            ]);

            $piece->loadMissing('category');
            GoldDealLine::create([
                'gold_deal_id' => $deal->id,
                'gold_piece_id' => $piece->id,
                'piece_snapshot' => [
                    'sku' => $piece->sku,
                    'name' => $piece->name,
                    'category_name' => $piece->category?->name,
                    'net_gold_weight_g' => $piece->net_gold_weight_g,
                    'fineness_per_mille' => $piece->fineness_per_mille,
                    'equivalent_750_weight_g' => $piece->equivalent_750_weight_g,
                    'making_fee_percent' => $piece->making_fee_percent,
                    'acquisition_cost_rial' => $piece->acquisition_cost_rial,
                ],
                'pricing_snapshot' => $price,
            ]);

            // Debit/credit totals remain balanced even when independent whole-toman
            // rounding creates a one-toman difference between displayed components.
            $revenue = (string) Exact::number($price['total_rial'])->minus(Exact::number($price['vat_rial']));
            $cost = Exact::rial((string) $piece->acquisition_cost_rial, false);
            $doc = $this->accounting->post($user, $companyId, $yearId, 'فروش طلای '.$piece->sku, [
                ['subject_id' => (int) $customer->subject_id, 'value' => '-'.$price['total_rial'], 'desc' => 'بدهکار مشتری'],
                ['subject_id' => (int) $settings->sales_subject_id, 'value' => $revenue, 'desc' => 'درآمد فروش طلا'],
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
                'company_id' => $companyId,
                'gold_piece_id' => $piece->id,
                'gold_deal_id' => $deal->id,
                'type' => 'sale',
                'net_weight_g' => $piece->net_gold_weight_g,
                'equivalent_750_weight_g' => $piece->equivalent_750_weight_g,
                'performed_by' => $user->id,
                'created_at' => now(),
            ]);

            $deal->document_id = $doc->id;
            $deal->status = 'posted';
            $deal->posted_at = now();
            $deal->save();

            $this->applyInitialSettlement($user, $deal, $settlement);

            DB::table('gold_moadian_submissions')->insert([
                'gold_deal_id' => $deal->id,
                'status' => 'not_submitted',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $deal;
        }, 3);
    }

    /**
     * Record an additional cash, card-reader or bank transfer against a posted gold sale.
     * The amount is entered in whole tomans and stored/posting is always in integer rials.
     */
    public function recordPayment(User $user, int $dealId, array $data): Payment
    {
        [$companyId, $yearId] = $this->context($user);

        return DB::transaction(function () use ($user, $dealId, $data, $companyId, $yearId) {
            $deal = GoldDeal::where('company_id', $companyId)
                ->where('fiscal_year_id', $yearId)
                ->lockForUpdate()->findOrFail($dealId);

            if ($deal->status !== 'posted' || $deal->type !== 'sale') {
                throw ValidationException::withMessages(['gold_deal_id' => 'فقط فروش قطعی امکان ثبت دریافت دارد.']);
            }

            $idempotencyKey = (string) ($data['idempotency_key'] ?? '');
            if (! Str::isUuid($idempotencyKey)) {
                throw ValidationException::withMessages(['idempotency_key' => 'شناسه ثبت دریافت معتبر نیست؛ صفحه را تازه‌سازی کنید.']);
            }

            try {
                $amountRial = Exact::tomanToRial((string) $data['amount_toman'], false);
            } catch (\InvalidArgumentException) {
                throw ValidationException::withMessages(['amount_toman' => 'مبلغ دریافت باید به تومان صحیح و بزرگ‌تر از صفر باشد.']);
            }

            $existingPayment = Payment::where('gold_deal_id', $deal->id)
                ->where('idempotency_key', $idempotencyKey)->first();
            if ($existingPayment) {
                if ((string) BigDecimal::of((string) $existingPayment->amount)->toScale(0) === $amountRial
                    && (int) $existingPayment->settlement_subject_id === (int) ($data['settlement_subject_id'] ?? 0)) {
                    return $existingPayment;
                }

                throw ValidationException::withMessages(['idempotency_key' => 'این شناسه قبلاً برای دریافت دیگری استفاده شده است.']);
            }

            if (BigDecimal::of($amountRial)->isGreaterThan($deal->remainingAmountRial())) {
                throw ValidationException::withMessages(['amount_toman' => 'مبلغ دریافت از مانده بدهی مشتری بیشتر است.']);
            }

            $subjectId = (int) ($data['settlement_subject_id'] ?? 0);
            $this->assertSettlementSubject($subjectId, $yearId);

            return $this->postCashPayment(
                $user,
                $deal,
                $amountRial,
                $subjectId,
                $data['description'] ?? null,
                $data['date'] ?? now()->toDateString(),
                $idempotencyKey,
            );
        }, 3);
    }

    /** @return array<string, mixed> */
    private function settlementSnapshot(array $input, string $totalRial, int $yearId): array
    {
        $method = (string) ($input['payment_method'] ?? 'credit');
        if (! in_array($method, ['credit', 'cash', 'cheque', 'mixed'], true)) {
            throw ValidationException::withMessages(['payment_method' => 'روش تسویه انتخاب‌شده معتبر نیست.']);
        }

        try {
            $cashRial = in_array($method, ['cash', 'mixed'], true)
                ? Exact::tomanToRial((string) ($input['cash_amount_toman'] ?? ''), false)
                : '0';
            $chequeRial = in_array($method, ['cheque', 'mixed'], true)
                ? Exact::tomanToRial((string) ($input['cheque_amount_toman'] ?? ''), false)
                : '0';
        } catch (\InvalidArgumentException) {
            throw ValidationException::withMessages(['payment_amount' => 'مبلغ نقدی و چکی باید به تومان صحیح و بزرگ‌تر از صفر باشد.']);
        }

        $cash = BigDecimal::of($cashRial);
        $cheque = BigDecimal::of($chequeRial);
        $total = BigDecimal::of($totalRial);
        if (in_array($method, ['cash', 'mixed'], true) && ! $cash->isGreaterThan(0)) {
            throw ValidationException::withMessages(['cash_amount_toman' => 'مبلغ دریافت نقدی/بانکی باید بزرگ‌تر از صفر باشد.']);
        }
        if (in_array($method, ['cheque', 'mixed'], true) && ! $cheque->isGreaterThan(0)) {
            throw ValidationException::withMessages(['cheque_amount_toman' => 'مبلغ چک دریافتی باید بزرگ‌تر از صفر باشد.']);
        }
        if ($cash->plus($cheque)->isGreaterThan($total)) {
            throw ValidationException::withMessages(['payment_amount' => 'جمع مبالغ نقدی و چکی نمی‌تواند از مبلغ کل فروش بیشتر باشد.']);
        }

        $subjectId = null;
        if ($cash->isGreaterThan(0)) {
            $subjectId = (int) ($input['settlement_subject_id'] ?? 0);
            $this->assertSettlementSubject($subjectId, $yearId);
        }

        $sayad = null;
        $issueDate = null;
        $dueDate = null;
        $chequeNumber = null;
        $serial = null;
        $description = null;
        if ($cheque->isGreaterThan(0)) {
            $sayad = preg_replace('/\D/', '', (string) ($input['sayad_number'] ?? ''));
            if (! preg_match('/^\d{16}$/', $sayad)) {
                throw ValidationException::withMessages(['sayad_number' => 'شناسه صیاد چک باید دقیقاً ۱۶ رقم باشد.']);
            }
            $issueDate = (string) ($input['issue_date'] ?? '');
            $dueDate = (string) ($input['due_date'] ?? '');
            try {
                $issue = Carbon::createFromFormat('!Y-m-d', $issueDate);
                $due = Carbon::createFromFormat('!Y-m-d', $dueDate);
            } catch (\Throwable) {
                $issue = false;
                $due = false;
            }
            if (! $issue || ! $due || $due->lt($issue)) {
                throw ValidationException::withMessages(['due_date' => 'تاریخ سررسید چک باید معتبر و برابر یا بعد از تاریخ صدور باشد.']);
            }
            $chequeNumber = filled($input['cheque_number'] ?? null) ? trim((string) $input['cheque_number']) : null;
            $serial = filled($input['serial'] ?? null) ? trim((string) $input['serial']) : null;
            $description = filled($input['payment_description'] ?? null) ? trim((string) $input['payment_description']) : null;
        }

        return [
            'method' => $method,
            'cash_amount_rial' => (string) $cash->toScale(0),
            'settlement_subject_id' => $subjectId,
            'cheque_amount_rial' => (string) $cheque->toScale(0),
            'sayad_number' => $sayad,
            'issue_date' => $issueDate,
            'due_date' => $dueDate,
            'cheque_number' => $chequeNumber,
            'serial' => $serial,
            'description' => $description,
        ];
    }

    private function defaultSettlementSnapshot(): array
    {
        return [
            'method' => 'credit',
            'cash_amount_rial' => '0',
            'settlement_subject_id' => null,
            'cheque_amount_rial' => '0',
            'sayad_number' => null,
            'issue_date' => null,
            'due_date' => null,
            'cheque_number' => null,
            'serial' => null,
            'description' => null,
        ];
    }

    private function assertSettlementSubject(int $subjectId, int $yearId): void
    {
        if (! $subjectId || ! in_array($subjectId, array_map('intval', $this->payments->goldRetailSettlementSubjectIds()), true)) {
            throw ValidationException::withMessages(['settlement_subject_id' => 'حساب دریافت باید از حساب‌های صندوق یا بانک همین سال مالی باشد.']);
        }

        $this->accounting->assertSubject($subjectId, $yearId);
    }

    private function applyInitialSettlement(User $user, GoldDeal $deal, array $settlement): void
    {
        if (BigDecimal::of($settlement['cash_amount_rial'])->isGreaterThan(0)) {
            $this->postCashPayment(
                $user,
                $deal,
                $settlement['cash_amount_rial'],
                (int) $settlement['settlement_subject_id'],
                'دریافت هنگام ثبت فروش طلا شماره '.$deal->id,
                now()->toDateString(),
            );
        }

        if (BigDecimal::of($settlement['cheque_amount_rial'])->isGreaterThan(0)) {
            $this->cheques->register($user, [
                'gold_deal_id' => $deal->id,
                'amount' => $settlement['cheque_amount_rial'],
                'issue_date' => $settlement['issue_date'],
                'due_date' => $settlement['due_date'],
                'sayad_number' => $settlement['sayad_number'],
                'cheque_number' => $settlement['cheque_number'],
                'serial' => $settlement['serial'],
                'description' => $settlement['description'] ?? 'چک دریافتی بابت فروش طلا شماره '.$deal->id,
                'direction' => ChequeType::RECEIVABLE->value,
                'purpose' => ChequeType::SETTLEMENT->value,
                'customer_id' => $deal->customer_id,
            ]);
        }
    }

    private function postCashPayment(
        User $user,
        GoldDeal $deal,
        string $amountRial,
        int $settlementSubjectId,
        ?string $description = null,
        ?string $date = null,
        ?string $idempotencyKey = null
    ): Payment {
        $customer = $this->customer((int) $deal->customer_id, (int) $deal->company_id, (int) $deal->fiscal_year_id);
        $desc = $description ?: 'دریافت وجه فروش طلا شماره '.$deal->id;
        $document = $this->accounting->post($user, (int) $deal->company_id, (int) $deal->fiscal_year_id, $desc, [
            ['subject_id' => (int) $customer->subject_id, 'value' => $amountRial, 'desc' => 'تسویه بدهی مشتری بابت فروش طلا شماره '.$deal->id],
            ['subject_id' => $settlementSubjectId, 'value' => '-'.$amountRial, 'desc' => 'دریافت وجه بابت فروش طلا شماره '.$deal->id],
        ], $date ?? now()->toDateString());

        $payment = Payment::create([
            'invoice_id' => null,
            'gold_deal_id' => $deal->id,
            'idempotency_key' => $idempotencyKey,
            'payer_id' => $customer->id,
            'amount' => $amountRial,
            'date' => $date ?? now()->toDateString(),
            'description' => $desc,
            'document_id' => $document->id,
            'settlement_subject_id' => $settlementSubjectId,
            'creator_id' => $user->id,
        ]);

        DocumentService::syncDocumentable($document, $payment);

        return $payment;
    }

    /** @return array{GoldRateSnapshot, GoldTaxPolicy} */
    private function rateAndTax(int $companyId): array
    {
        $rate = GoldRateSnapshot::where('company_id', $companyId)->latest('id')->first();
        if (! $rate || $rate->created_at->lt(now()->subHours(24))) {
            throw ValidationException::withMessages(['rate' => 'قیمت هر گرم طلای ۱۸ عیار در ۲۴ ساعت اخیر ثبت نشده است.']);
        }

        $tax = GoldTaxPolicy::where('company_id', $companyId)
            ->whereDate('effective_from', '<=', now()->toDateString())
            ->orderByDesc('effective_from')->first();
        if (! $tax) {
            throw ValidationException::withMessages(['vat' => 'قانون مالیات مصوب برای تاریخ معامله ثبت نشده است.']);
        }

        return [$rate, $tax];
    }

    private function quotePiece(GoldPiece $piece, GoldRateSnapshot $rate, array $input): array
    {
        if (! Exact::number((string) $rate->base_fineness)->isEqualTo('750')) {
            throw ValidationException::withMessages(['rate' => 'نرخ ثبت‌شده باید قیمت هر گرم طلای ۱۸ عیار باشد.']);
        }

        return $this->pricing->quote(
            (string) $input['weight_g'],
            (string) $input['karat'],
            (string) $rate->rate_per_gram_750_rial,
            (string) $input['making_fee_percent'],
            (string) $input['seller_profit_percent'],
            (string) $input['tax_percent'],
        );
    }

    private function priceInputs(array $input): array
    {
        return [
            'weight_g' => Exact::weight((string) $input['weight_g']),
            'karat' => Exact::karat((string) $input['karat']),
            'making_fee_percent' => Exact::percent((string) $input['making_fee_percent']),
            'seller_profit_percent' => Exact::percent((string) $input['seller_profit_percent']),
            'tax_percent' => Exact::percent((string) $input['tax_percent']),
            'rate_snapshot_id' => (string) ($input['rate_snapshot_id'] ?? ''),
            'tax_policy_id' => (string) ($input['tax_policy_id'] ?? ''),
            'expected_total_rial' => (string) ($input['expected_total_rial'] ?? ''),
        ];
    }
}
