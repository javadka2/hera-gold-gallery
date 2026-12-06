<?php

namespace Tests\Feature\Gold;

use App\Enums\SubjectType;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Document;
use App\Models\Gold\GoldAccountSetting;
use App\Models\Gold\GoldDeal;
use App\Models\Gold\GoldPiece;
use App\Models\Gold\GoldPieceCategory;
use App\Models\Gold\GoldRateSnapshot;
use App\Models\Gold\GoldTaxPolicy;
use App\Models\Subject;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Gold\GoldRetailService;
use App\Services\Gold\GoldInventoryService;
use App\Services\DocumentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class GoldRetailPostingTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Company $company;
    private Customer $supplier;
    private Customer $buyer;
    private GoldPieceCategory $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->company = Company::factory()->create(['fiscal_year' => 1405]);
        $this->user = User::factory()->create();
        $this->company->users()->attach($this->user);
        $year = $this->company->fiscalYear;
        config([
            'active-company-id' => $year->company_identity_id,
            'active-legacy-company-id' => $this->company->id,
            'active-fiscal-year-id' => $year->id,
        ]);

        $accounts = [];
        foreach (['supplier', 'buyer', 'sales', 'inventory', 'cogs', 'vat'] as $index => $name) {
            $accounts[$name] = Subject::create([
                'company_id' => $this->company->id,
                'name' => $name,
                'code' => (string) (700 + $index),
                'parent_id' => null,
                'type' => $name === 'sales' || $name === 'vat' ? SubjectType::CREDITOR : SubjectType::DEBTOR,
            ]);
        }
        $this->supplier = Customer::create([
            'company_id' => $this->company->id,
            'name' => 'Supplier',
            'subject_id' => $accounts['supplier']->id,
            'is_customer' => false,
            'is_supplier' => true,
        ]);
        $this->buyer = Customer::create([
            'company_id' => $this->company->id,
            'name' => 'Buyer',
            'subject_id' => $accounts['buyer']->id,
            'is_customer' => true,
            'is_supplier' => false,
        ]);
        $this->category = GoldPieceCategory::create([
            'company_id' => $this->company->id, 'name' => 'انگشتر', 'sort_order' => 10, 'is_active' => true,
        ]);

        GoldAccountSetting::create([
            'company_id' => $this->company->id,
            'fiscal_year_id' => $year->id,
            'sales_subject_id' => $accounts['sales']->id,
            'inventory_subject_id' => $accounts['inventory']->id,
            'cogs_subject_id' => $accounts['cogs']->id,
            'vat_subject_id' => $accounts['vat']->id,
        ]);
        GoldRateSnapshot::create([
            'company_id' => $this->company->id,
            'base_fineness' => '750',
            'rate_per_gram_750_rial' => '100000000',
            'source_reference' => 'Manual shop rate',
            'entered_by' => $this->user->id,
        ]);
        GoldTaxPolicy::create([
            'company_id' => $this->company->id,
            'effective_from' => '2026-03-21',
            'vat_percent' => '10',
            'source_reference' => 'VAT policy, test only',
            'approved_by' => $this->user->id,
        ]);
    }

    public function test_tax_policy_can_be_registered_without_source_reference(): void
    {
        $this->withoutMiddleware();

        $response = $this->actingAs($this->user)
            ->from(route('gold.settings.index'))
            ->post(route('gold.settings.tax'), [
                'effective_from' => '2026-04-01',
                'vat_percent' => '10.5',
            ]);

        $response->assertRedirect(route('gold.settings.index'));
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('gold_tax_policies', [
            'company_id' => $this->company->id,
            'effective_from' => '2026-04-01',
            'vat_percent' => '10.50',
            'source_reference' => 'ورود دستی توسط کاربر',
            'approved_by' => $this->user->id,
        ]);

        $this->assertSame(2, GoldTaxPolicy::where('company_id', $this->company->id)->count());
    }

    private function receive(): GoldPiece
    {
        return app(GoldRetailService::class)->receivePiece($this->user, [
            'sku' => 'HR-1001',
            'name' => 'انگشتر کلاسیک',
            'category_id' => $this->category->id,
            'net_gold_weight_g' => '1.235',
            'karat' => '18',
            'making_fee_percent' => '15',
            'acquisition_cost_rial' => '100000000',
            'supplier_customer_id' => $this->supplier->id,
        ]);
    }

    private function saleInput(GoldPiece $piece): array
    {
        $input = [
            'customer_id' => $this->buyer->id,
            'weight_g' => (string) $piece->net_gold_weight_g,
            'karat' => '18',
            'making_fee_percent' => '15',
            'seller_profit_percent' => '7',
            'tax_percent' => '10',
        ];
        $quote = app(GoldRetailService::class)->quote($this->user, $piece->id, $input);

        return array_merge($input, [
            'rate_snapshot_id' => $quote['rate_snapshot_id'],
            'tax_policy_id' => $quote['tax_policy_id'],
            'expected_total_rial' => $quote['total_rial'],
            'idempotency_key' => (string) Str::uuid(),
        ]);
    }

    public function test_supplier_receipt_posts_balanced_journal_and_stores_category_and_fee(): void
    {
        $piece = $this->receive();
        $this->assertSame('available', $piece->status);
        $this->assertSame('1.235000', (string) $piece->net_gold_weight_g);
        $this->assertSame('750.00', (string) $piece->fineness_per_mille);
        $this->assertSame('15.00', (string) $piece->making_fee_percent);
        $this->assertSame($this->category->id, $piece->category_id);
        $this->assertNotNull($piece->acquisition_document_id);
        $entries = Transaction::where('document_id', $piece->acquisition_document_id)->pluck('value')->all();
        $this->assertCount(2, $entries);
        $this->assertEquals(0, array_sum($entries));
        $this->assertDatabaseHas('gold_inventory_movements', [
            'gold_piece_id' => $piece->id, 'type' => 'supplier_receipt',
        ]);
    }

    public function test_bot_formula_is_used_for_gold_quote(): void
    {
        $piece = $this->receive();
        $quote = app(GoldRetailService::class)->quote($this->user, $piece->id, [
            'customer_id' => $this->buyer->id,
            'weight_g' => '3', 'karat' => '18',
            'making_fee_percent' => '15', 'seller_profit_percent' => '7', 'tax_percent' => '10',
        ]);
        $this->assertSame('300000000', $quote['metal_base_rial']);
        $this->assertSame('45000000', $quote['making_fee_rial']);
        $this->assertSame('24150000', $quote['seller_profit_rial']);
        $this->assertSame('6915000', $quote['vat_rial']);
        $this->assertSame('376065000', $quote['total_rial']);
        $this->assertSame(0, GoldDeal::count());
    }

    public function test_manual_sale_weight_and_karat_are_snapshotted_without_changing_stock_master(): void
    {
        $piece = $this->receive();
        $quote = app(GoldRetailService::class)->quote($this->user, $piece->id, [
            'customer_id' => $this->buyer->id,
            'weight_g' => '1.500', 'karat' => '21',
            'making_fee_percent' => '12.5', 'seller_profit_percent' => '7', 'tax_percent' => '10',
        ]);
        $this->assertSame('1.500000', $quote['net_weight_g']);
        $this->assertSame('21.00', $quote['karat']);
        $this->assertSame('875.00', $quote['fineness_per_mille']);
        $this->assertSame('1.750000', $quote['equivalent_750_weight_g']);
        $freshPiece = $piece->fresh();
        $this->assertSame('1.235000', number_format((float) $freshPiece->net_gold_weight_g, 6, '.', ''));
        $this->assertSame('750.00', number_format((float) $freshPiece->fineness_per_mille, 2, '.', ''));
    }

    public function test_sale_changes_stock_and_journal_atomically_and_is_idempotent(): void
    {
        $piece = $this->receive();
        $input = $this->saleInput($piece);
        $deal = app(GoldRetailService::class)->sell($this->user, $piece->id, $input);
        $this->assertSame('posted', $deal->status);
        $this->assertSame('154813430', (string) $deal->total_rial);
        $this->assertSame('sold', $piece->fresh()->status);
        $this->assertEquals(0, Transaction::where('document_id', $deal->document_id)->sum('value'));
        $this->assertNotNull(Document::find($deal->document_id)->approved_at);
        $this->assertSame($deal->id, app(GoldRetailService::class)->sell($this->user, $piece->id, $input)->id);
        $this->assertSame(1, GoldDeal::count());
        $this->assertSame(2, Document::count());
        $this->assertDatabaseHas('gold_moadian_submissions', ['gold_deal_id' => $deal->id, 'status' => 'not_submitted']);
    }

    public function test_other_sale_key_cannot_resell_piece(): void
    {
        $piece = $this->receive();
        $input = $this->saleInput($piece);
        app(GoldRetailService::class)->sell($this->user, $piece->id, $input);
        $input['idempotency_key'] = (string) Str::uuid();
        $this->expectException(ValidationException::class);
        app(GoldRetailService::class)->sell($this->user, $piece->id, $input);
    }

    public function test_rate_change_after_quote_prevents_confirmation(): void
    {
        $piece = $this->receive();
        $input = $this->saleInput($piece);
        GoldRateSnapshot::create([
            'company_id' => $this->company->id, 'base_fineness' => '750',
            'rate_per_gram_750_rial' => '110000000', 'source_reference' => 'Rate changed',
            'entered_by' => $this->user->id,
        ]);
        try {
            app(GoldRetailService::class)->sell($this->user, $piece->id, $input);
            $this->fail('An old price must not be confirmed.');
        } catch (ValidationException) {
            $this->assertSame('available', $piece->fresh()->status);
            $this->assertSame(0, GoldDeal::count());
        }
    }

    public function test_financial_document_cannot_be_deleted_after_gold_sale(): void
    {
        $piece = $this->receive();
        $deal = app(GoldRetailService::class)->sell($this->user, $piece->id, $this->saleInput($piece));
        $this->expectException(ValidationException::class);
        Document::findOrFail($deal->document_id)->delete();
    }

    public function test_reservation_blocks_other_customer_and_allows_intended_customer(): void
    {
        $piece = $this->receive();
        $inventory = app(GoldInventoryService::class);
        $inventory->reserve($this->user, $piece->id, $this->buyer->id, 30);
        $this->assertSame('reserved', $piece->fresh()->status);
        $this->assertTrue($inventory->maySell($piece->fresh(), $this->buyer->id));
        $this->assertFalse($inventory->maySell($piece->fresh(), $this->supplier->id));
        $inventory->cancel($this->user, $piece->id);
        $this->assertSame('available', $piece->fresh()->status);
        $this->assertDatabaseHas('gold_inventory_movements', [
            'gold_piece_id' => $piece->id, 'type' => 'reservation_cancelled',
        ]);
    }

    public function test_document_service_blocks_gold_receipt_deletion_at_start(): void
    {
        $piece = $this->receive();
        $this->expectException(ValidationException::class);
        DocumentService::deleteDocument($piece->acquisition_document_id);
    }

    public function test_quote_rejects_unknown_customer_before_showing_a_price(): void
    {
        $piece = $this->receive();
        $this->expectException(ValidationException::class);
        app(GoldRetailService::class)->quote($this->user, $piece->id, [
            'customer_id' => 9999999, 'weight_g' => '1.235', 'karat' => '18',
            'making_fee_percent' => '0', 'seller_profit_percent' => '0', 'tax_percent' => '10',
        ]);
    }

    public function test_rejected_sale_without_credit_confirmation_returns_to_get_form(): void
    {
        $this->withoutMiddleware();
        $piece = $this->receive();
        $input = $this->saleInput($piece);
        $response = $this->actingAs($this->user)
            ->from(route('gold.sales.quote', $piece->id))
            ->post(route('gold.sales.store', $piece->id), $input);
        $response->assertRedirect(route('gold.sales.create', $piece->id));
        $response->assertSessionHasErrors('credit_confirmation');
        $this->assertSame('available', $piece->fresh()->status);
        $this->assertSame(0, GoldDeal::count());
    }

    public function test_bad_quote_returns_to_get_form_not_post_only_url(): void
    {
        $this->withoutMiddleware();
        $piece = $this->receive();
        $response = $this->actingAs($this->user)
            ->from(route('gold.sales.quote', $piece->id))
            ->post(route('gold.sales.quote', $piece->id), [
                'customer_id' => $this->buyer->id, 'weight_g' => '1.235', 'karat' => '18',
                'making_fee_percent' => 'not a number', 'seller_profit_percent' => '7', 'tax_percent' => '10',
            ]);
        $response->assertRedirect(route('gold.sales.create', $piece->id));
        $response->assertSessionHasErrors('making_fee_percent');
        $this->assertSame(0, GoldDeal::count());
    }

    public function test_expired_reservation_can_be_sold_to_another_customer(): void
    {
        $piece = $this->receive();
        $inventory = app(GoldInventoryService::class);
        $inventory->reserve($this->user, $piece->id, $this->buyer->id, 5);
        $piece->reserved_until = now()->subMinute();
        $piece->save();

        // The reservation expires, so a different valid customer may buy it.
        // A supplier-only record is no longer a valid sale customer.
        $otherBuyerSubject = Subject::create([
            'company_id' => $this->company->id,
            'name' => 'Other buyer',
            'code' => '706',
            'parent_id' => null,
            'type' => SubjectType::DEBTOR,
        ]);
        $otherBuyer = Customer::create([
            'company_id' => $this->company->id,
            'name' => 'Other buyer',
            'subject_id' => $otherBuyerSubject->id,
            'is_customer' => true,
            'is_supplier' => false,
        ]);

        $input = [
            'customer_id' => $otherBuyer->id, 'weight_g' => '1.235', 'karat' => '18',
            'making_fee_percent' => '15', 'seller_profit_percent' => '7', 'tax_percent' => '10',
        ];
        $quote = app(GoldRetailService::class)->quote($this->user, $piece->id, $input);
        $deal = app(GoldRetailService::class)->sell($this->user, $piece->id, array_merge($input, [
            'rate_snapshot_id' => $quote['rate_snapshot_id'], 'tax_policy_id' => $quote['tax_policy_id'],
            'expected_total_rial' => $quote['total_rial'], 'idempotency_key' => (string) Str::uuid(),
        ]));
        $this->assertSame('posted', $deal->status);
        $this->assertSame('sold', $piece->fresh()->status);
        $this->assertDatabaseHas('gold_inventory_movements', [
            'gold_piece_id' => $piece->id, 'type' => 'reservation_expired',
        ]);
    }

    public function test_zero_weight_receipt_is_rejected_as_validation_error_not_http_500(): void
    {
        $this->withoutMiddleware();
        $response = $this->actingAs($this->user)->post(route('gold.pieces.store'), [
            'sku' => 'ZERO-WEIGHT', 'name' => 'Invalid', 'category_id' => $this->category->id,
            'net_gold_weight_g' => '0', 'karat' => '18', 'making_fee_percent' => '0',
            'acquisition_cost_rial' => '10000000', 'supplier_customer_id' => $this->supplier->id,
        ]);
        $response->assertSessionHasErrors('net_gold_weight_g');
        $this->assertSame(0, GoldPiece::count());
    }

    public function test_gold_account_mapping_rejects_debit_only_account_for_sales(): void
    {
        $setting = GoldAccountSetting::firstOrFail();
        $setting->sales_subject_id = $this->buyer->subject_id;
        $setting->save();
        $this->expectException(ValidationException::class);
        app(\App\Services\Gold\GoldAccountingService::class)->setting($this->company->id, $this->company->fiscalYear->id);
    }

    public function test_valid_gold_account_mapping_accepted(): void
    {
        $mapping = app(\App\Services\Gold\GoldAccountingService::class)
            ->setting($this->company->id, $this->company->fiscalYear->id);
        $this->assertNotNull($mapping);
    }

    public function test_cross_company_customer_is_rejected(): void
    {
        $piece = $this->receive();
        $input = $this->saleInput($piece);
        $other = Company::factory()->create(['fiscal_year' => 1405]);
        $input['customer_id'] = Customer::create(['name' => 'Foreign', 'company_id' => $other->id])->id;
        $this->expectException(ValidationException::class);
        app(GoldRetailService::class)->sell($this->user, $piece->id, $input);
    }
}
