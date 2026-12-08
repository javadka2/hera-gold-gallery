<?php

namespace Tests\Feature\Gold;

use App\Domain\Gold\Exact;
use App\Enums\ChequeType;
use App\Enums\SubjectType;
use App\Models\Bank;
use App\Models\BankAccount;
use App\Models\Cheque;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Document;
use App\Models\Gold\GoldAccountSetting;
use App\Models\Gold\GoldDeal;
use App\Models\Gold\GoldPiece;
use App\Models\Gold\GoldPieceCategory;
use App\Models\Gold\GoldRateSnapshot;
use App\Models\Gold\GoldTaxPolicy;
use App\Models\Payment;
use App\Models\Subject;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Gold\GoldRetailService;
use App\Services\PaymentService;
use App\Services\Gold\GoldInventoryService;
use App\Services\ChequeService;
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

        $policy = GoldTaxPolicy::where('company_id', $this->company->id)
            ->where('source_reference', 'ورود دستی توسط کاربر')
            ->firstOrFail();

        $this->assertSame('2026-04-01', $policy->effective_from->toDateString());
        $this->assertEquals(10.5, (float) $policy->vat_percent);
        $this->assertEquals($this->user->id, $policy->approved_by);

        $this->assertSame(2, GoldTaxPolicy::where('company_id', $this->company->id)->count());
    }

    private function receive(string $sku = 'HR-1001'): GoldPiece
    {
        return app(GoldRetailService::class)->receivePiece($this->user, [
            'sku' => $sku,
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

    public function test_settlement_options_fall_back_to_canonical_cash_and_bank_roots_when_config_is_stale(): void
    {
        $bankRoot = Subject::create([
            'company_id' => $this->company->id,
            'name' => 'Banks',
            'code' => '010',
            'parent_id' => null,
            'type' => SubjectType::BOTH,
        ]);
        $bankLeaf = Subject::create([
            'company_id' => $this->company->id,
            'name' => 'Bank account',
            'code' => '010001',
            'parent_id' => $bankRoot->id,
            'type' => SubjectType::BOTH,
        ]);
        $cashRoot = Subject::create([
            'company_id' => $this->company->id,
            'name' => 'Cash',
            'code' => '011',
            'parent_id' => null,
            'type' => SubjectType::BOTH,
        ]);
        $cashLeaf = Subject::create([
            'company_id' => $this->company->id,
            'name' => 'Cash box',
            'code' => '011001',
            'parent_id' => $cashRoot->id,
            'type' => SubjectType::BOTH,
        ]);

        // Simulate old/stale config values left behind after chart-of-accounts edits.
        config([
            'amir.bank' => $this->supplier->subject_id,
            'amir.cash_book' => $this->buyer->subject_id,
        ]);

        $ids = app(PaymentService::class)->goldRetailSettlementSubjectIds();

        $this->assertContains($bankLeaf->id, $ids);
        $this->assertContains($cashLeaf->id, $ids);
        $this->assertNotContains($bankRoot->id, $ids);
        $this->assertNotContains($cashRoot->id, $ids);
    }

    private function bankSettlementSubject(): int
    {
        $subject = Subject::create([
            'company_id' => $this->company->id,
            'name' => 'Gold sales bank',
            'code' => '710',
            'parent_id' => null,
            'type' => SubjectType::DEBTOR,
        ]);
        $bank = Bank::create(['name' => 'Gold test bank', 'company_id' => $this->company->id]);
        BankAccount::create([
            'bank_id' => $bank->id,
            'name' => 'Gold sales account',
            'number' => '987654',
            'type' => 1,
            'subject_id' => $subject->id,
        ]);

        return (int) $subject->id;
    }

    private function chequeReceivableSubject(): int
    {
        $subject = Subject::create([
            'company_id' => $this->company->id,
            'name' => 'Gold cheques receivable',
            'code' => '711',
            'parent_id' => null,
            'type' => SubjectType::DEBTOR,
        ]);
        config(['amir.cheque_documents_receivable' => (string) $subject->id]);

        return (int) $subject->id;
    }

    public function test_cash_sale_posts_payment_to_selected_bank_account_and_is_fully_settled(): void
    {
        $piece = $this->receive();
        $input = $this->saleInput($piece);
        $subjectId = $this->bankSettlementSubject();
        $input['payment_method'] = 'cash';
        $input['cash_amount_toman'] = Exact::rialToToman($input['expected_total_rial']);
        $input['settlement_subject_id'] = $subjectId;

        $deal = app(GoldRetailService::class)->sell($this->user, $piece->id, $input);
        $payment = $deal->payments()->firstOrFail();

        $this->assertSame($deal->id, $payment->gold_deal_id);
        $this->assertNull($payment->invoice_id);
        $this->assertSame('0', $deal->fresh()->remainingAmountRial());
        $this->assertEquals(0, Transaction::where('document_id', $payment->document_id)->sum('value'));
        $this->assertDatabaseHas('transactions', [
            'document_id' => $payment->document_id,
            'subject_id' => $subjectId,
            'value' => '-'.$input['expected_total_rial'],
        ]);
    }

    public function test_mixed_sale_registers_cash_and_received_cheque_and_keeps_only_the_remainder_as_debt(): void
    {
        $piece = $this->receive();
        $input = $this->saleInput($piece);
        $bankSubjectId = $this->bankSettlementSubject();
        $this->chequeReceivableSubject();
        $input['payment_method'] = 'mixed';
        $input['cash_amount_toman'] = '3000000';
        $input['settlement_subject_id'] = $bankSubjectId;
        $input['cheque_amount_toman'] = '2000000';
        $input['sayad_number'] = '1234567890123456';
        $input['issue_date'] = now()->toDateString();
        $input['due_date'] = now()->addMonth()->toDateString();
        $input['cheque_number'] = 'GOLD-200';
        $input['serial'] = 'SER-200';

        $deal = app(GoldRetailService::class)->sell($this->user, $piece->id, $input);
        $payments = $deal->payments()->with('cheque')->orderBy('id')->get();

        $this->assertCount(2, $payments);
        $this->assertNull($payments->first()->cheque_id);
        $this->assertNotNull($payments->last()->cheque_id);
        $this->assertSame($deal->id, $payments->last()->gold_deal_id);
        $this->assertSame('50000000', $deal->fresh()->paidAmountRial());
        $this->assertSame('104813430', $deal->fresh()->remainingAmountRial());
        $this->assertSame(ChequeType::REGISTERED, $payments->last()->cheque->status);
        $this->assertEquals(0, Transaction::where('document_id', $payments->last()->document_id)->sum('value'));
    }

    public function test_returned_gold_sale_cheque_reopens_the_customer_balance(): void
    {
        $piece = $this->receive();
        $input = $this->saleInput($piece);
        $this->chequeReceivableSubject();
        $input['payment_method'] = 'cheque';
        $input['cheque_amount_toman'] = Exact::rialToToman($input['expected_total_rial']);
        $input['sayad_number'] = '1234567890123457';
        $input['issue_date'] = now()->toDateString();
        $input['due_date'] = now()->addMonth()->toDateString();

        $deal = app(GoldRetailService::class)->sell($this->user, $piece->id, $input);
        $payment = $deal->payments()->firstOrFail();
        $this->assertSame('0', $deal->fresh()->remainingAmountRial());

        app(ChequeService::class)->transition($payment->cheque, $this->user, 'return');

        $this->assertSame(ChequeType::RETURNED, $payment->cheque->fresh()->status);
        $this->assertSame((string) $deal->total_rial, $deal->fresh()->remainingAmountRial());
    }

    public function test_follow_up_cash_payment_reduces_only_the_remaining_gold_sale_balance(): void
    {
        $piece = $this->receive();
        $deal = app(GoldRetailService::class)->sell($this->user, $piece->id, $this->saleInput($piece));
        $subjectId = $this->bankSettlementSubject();

        $idempotencyKey = (string) Str::uuid();
        app(GoldRetailService::class)->recordPayment($this->user, $deal->id, [
            'amount_toman' => '1000000',
            'settlement_subject_id' => $subjectId,
            'idempotency_key' => $idempotencyKey,
        ]);
        app(GoldRetailService::class)->recordPayment($this->user, $deal->id, [
            'amount_toman' => '1000000',
            'settlement_subject_id' => $subjectId,
            'idempotency_key' => $idempotencyKey,
        ]);

        $this->assertSame(1, Payment::where('gold_deal_id', $deal->id)->count());
        $this->assertSame('10000000', $deal->fresh()->paidAmountRial());
        $this->assertSame('144813430', $deal->fresh()->remainingAmountRial());

        $this->expectException(ValidationException::class);
        app(GoldRetailService::class)->recordPayment($this->user, $deal->id, [
            'amount_toman' => '20000000',
            'settlement_subject_id' => $subjectId,
            'idempotency_key' => (string) Str::uuid(),
        ]);
    }

    public function test_gold_sale_cheque_can_be_edited_before_its_first_lifecycle_action(): void
    {
        $piece = $this->receive();
        $input = $this->saleInput($piece);
        $this->chequeReceivableSubject();
        $input['payment_method'] = 'cheque';
        $input['cheque_amount_toman'] = '1000000';
        $input['sayad_number'] = '1234567890123463';
        $input['issue_date'] = now()->toDateString();
        $input['due_date'] = now()->addMonth()->toDateString();

        $deal = app(GoldRetailService::class)->sell($this->user, $piece->id, $input);
        $payment = $deal->payments()->firstOrFail();
        $cheque = app(ChequeService::class)->update($payment->cheque, $this->user, [
            'amount' => '20000000',
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addMonths(2)->toDateString(),
            'sayad_number' => '1234567890123464',
            'cheque_number' => 'UPDATED-GOLD',
            'serial' => 'UPDATED-SERIAL',
            'direction' => ChequeType::RECEIVABLE->value,
            'purpose' => ChequeType::SETTLEMENT->value,
            'customer_id' => $this->buyer->id,
            'description' => 'Updated gold sale cheque',
        ]);

        $this->assertSame('20000000.00', (string) $payment->fresh()->amount);
        $this->assertSame($deal->id, $payment->fresh()->gold_deal_id);
        $this->assertSame('134813430', $deal->fresh()->remainingAmountRial());
        $this->assertSame('1234567890123464', $cheque->sayad_number);
    }

    public function test_gold_sale_payment_document_cannot_be_deleted_directly(): void
    {
        $piece = $this->receive();
        $input = $this->saleInput($piece);
        $input['payment_method'] = 'cash';
        $input['cash_amount_toman'] = Exact::rialToToman($input['expected_total_rial']);
        $input['settlement_subject_id'] = $this->bankSettlementSubject();
        $deal = app(GoldRetailService::class)->sell($this->user, $piece->id, $input);
        $payment = $deal->payments()->firstOrFail();

        $this->expectException(ValidationException::class);
        DocumentService::deleteDocument($payment->document_id);
    }

    public function test_gold_sale_cheque_cannot_be_deleted_outside_its_lifecycle(): void
    {
        $piece = $this->receive();
        $input = $this->saleInput($piece);
        $this->chequeReceivableSubject();
        $input['payment_method'] = 'cheque';
        $input['cheque_amount_toman'] = '1000000';
        $input['sayad_number'] = '1234567890123458';
        $input['issue_date'] = now()->toDateString();
        $input['due_date'] = now()->addMonth()->toDateString();

        $deal = app(GoldRetailService::class)->sell($this->user, $piece->id, $input);
        $cheque = $deal->payments()->firstOrFail()->cheque;

        $this->expectException(ValidationException::class);
        app(ChequeService::class)->delete($cheque);
    }

    public function test_gold_sale_form_and_receipt_expose_payment_options_and_follow_up_collection(): void
    {
        $this->withoutMiddleware();
        $this->withoutVite();
        view()->share('errors', new \Illuminate\Support\ViewErrorBag());
        $piece = $this->receive();
        $cashRoot = Subject::create([
            'company_id' => $this->company->id,
            'name' => 'Cash',
            'code' => '011',
            'parent_id' => null,
            'type' => SubjectType::BOTH,
        ]);
        Subject::create([
            'company_id' => $this->company->id,
            'name' => 'صندوق',
            'code' => '011001',
            'parent_id' => $cashRoot->id,
            'type' => SubjectType::BOTH,
        ]);
        config(['amir.cash_book' => $this->buyer->subject_id]);

        $this->actingAs($this->user)->post(route('gold.sales.quote', $piece->id), $this->saleInput($piece))
            ->assertOk()
            ->assertSee('روش تسویه فروش')
            ->assertSee('نقدی / کارت‌خوان / واریز بانکی')
            ->assertSee('چک دریافتی')
            ->assertSee('صندوق')
            ->assertDontSee('value="cash" disabled')
            ->assertDontSee('value="cheque" disabled')
            ->assertDontSee('value="mixed" disabled')
            ->assertDontSee('برای دریافت نقدی یا بانکی، ابتدا حساب صندوق یا بانک را در حسابداری تعریف کنید.');

        $deal = app(GoldRetailService::class)->sell($this->user, $piece->id, $this->saleInput($piece));

        $this->actingAs($this->user)->get(route('gold.sales.show', $deal->id))
            ->assertOk()
            ->assertSee('ثبت دریافت نقدی / بانکی')
            ->assertSee('ثبت چک دریافتی')
            ->assertSee('وضعیت تسویه و سوابق دریافت');
    }

    public function test_http_cash_sale_creates_a_linked_payment_and_redirects_to_the_receipt(): void
    {
        $this->withoutMiddleware();
        $piece = $this->receive();
        $input = $this->saleInput($piece);
        $subjectId = $this->bankSettlementSubject();
        $input['credit_confirmation'] = '1';
        $input['payment_method'] = 'cash';
        $input['cash_amount_toman'] = Exact::rialToToman($input['expected_total_rial']);
        $input['settlement_subject_id'] = $subjectId;

        $response = $this->actingAs($this->user)
            ->from(route('gold.sales.quote', $piece->id))
            ->post(route('gold.sales.store', $piece->id), $input);

        $deal = GoldDeal::firstOrFail();
        $response->assertRedirect(route('gold.sales.show', $deal->id));
        $response->assertSessionHasNoErrors();
        $this->assertSame('0', $deal->fresh()->remainingAmountRial());
        $this->assertSame(1, Payment::where('gold_deal_id', $deal->id)->count());
    }

    public function test_http_cheque_sale_registers_a_received_cheque_against_the_gold_deal(): void
    {
        $this->withoutMiddleware();
        $piece = $this->receive();
        $this->chequeReceivableSubject();
        $input = $this->saleInput($piece);
        $input['credit_confirmation'] = '1';
        $input['payment_method'] = 'cheque';
        $input['cheque_amount_toman'] = Exact::rialToToman($input['expected_total_rial']);
        $input['sayad_number'] = '1234567890123460';
        $input['issue_date'] = toEnglish(formatDate(now()));
        $input['due_date'] = toEnglish(formatDate(now()->addMonth()));

        $response = $this->actingAs($this->user)
            ->from(route('gold.sales.quote', $piece->id))
            ->post(route('gold.sales.store', $piece->id), $input);

        $deal = GoldDeal::firstOrFail();
        $response->assertRedirect(route('gold.sales.show', $deal->id));
        $response->assertSessionHasNoErrors();
        $payment = $deal->payments()->firstOrFail();
        $this->assertNotNull($payment->cheque_id);
        $this->assertSame($deal->id, $payment->gold_deal_id);
        $this->assertSame('0', $deal->fresh()->remainingAmountRial());
    }

    public function test_http_later_cheque_is_attached_to_the_gold_deal(): void
    {
        $this->withoutMiddleware();
        $piece = $this->receive();
        $deal = app(GoldRetailService::class)->sell($this->user, $piece->id, $this->saleInput($piece));
        $this->chequeReceivableSubject();

        $response = $this->actingAs($this->user)->post(route('gold.sales.payments.store-cheque', $deal->id), [
            'amount_toman' => '1000000',
            'sayad_number' => '1234567890123461',
            'issue_date' => toEnglish(formatDate(now())),
            'due_date' => toEnglish(formatDate(now()->addMonth())),
            'cheque_number' => 'LATER-1',
        ]);

        $response->assertRedirect(route('gold.sales.show', $deal->id));
        $response->assertSessionHasNoErrors();
        $this->assertSame('10000000', $deal->fresh()->paidAmountRial());
        $this->assertDatabaseHas('payments', [
            'gold_deal_id' => $deal->id,
            'amount' => '10000000.00',
        ]);
    }

    public function test_http_follow_up_payment_is_attached_to_the_gold_deal(): void
    {
        $this->withoutMiddleware();
        $piece = $this->receive();
        $deal = app(GoldRetailService::class)->sell($this->user, $piece->id, $this->saleInput($piece));
        $subjectId = $this->bankSettlementSubject();

        $response = $this->actingAs($this->user)->post(route('gold.sales.payments.store', $deal->id), [
            'amount_toman' => '1000000',
            'settlement_subject_id' => $subjectId,
            'idempotency_key' => (string) Str::uuid(),
        ]);

        $response->assertRedirect(route('gold.sales.show', $deal->id));
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('payments', [
            'gold_deal_id' => $deal->id,
            'amount' => '10000000.00',
            'settlement_subject_id' => $subjectId,
        ]);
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

    public function test_purchase_form_accepts_tomans_and_posts_exact_rials(): void
    {
        $this->withoutMiddleware();
        $this->withoutVite();
        view()->share('errors', new \Illuminate\Support\ViewErrorBag());

        $this->actingAs($this->user)->get(route('gold.pieces.create'))
            ->assertOk()
            ->assertSee('بهای خرید واقعی (تومان)')
            ->assertSee('name="acquisition_cost_toman"', false)
            ->assertDontSee('name="acquisition_cost_rial"', false);

        $data = [
            'sku' => 'TOMAN-001', 'name' => 'Toman receipt', 'category_id' => $this->category->id,
            'net_gold_weight_g' => '1', 'karat' => '18', 'making_fee_percent' => '0',
            'acquisition_cost_toman' => '۲٬۰۰۰٬۰۰۰', 'supplier_customer_id' => $this->supplier->id,
        ];
        $this->post(route('gold.pieces.store'), $data)
            ->assertRedirect(route('gold.pieces.index'))
            ->assertSessionHasNoErrors();

        $piece = GoldPiece::where('sku', 'TOMAN-001')->firstOrFail();
        $this->assertSame('20000000', (string) $piece->acquisition_cost_rial);
        $entries = Transaction::where('document_id', $piece->acquisition_document_id)->pluck('value');
        $this->assertCount(2, $entries);
        $this->assertEquals(20000000, $entries->max());
        $this->assertEquals(-20000000, $entries->min());

        foreach (['0', '1.5', '100000000000'] as $invalid) {
            $this->post(route('gold.pieces.store'), array_merge($data, [
                'sku' => 'INVALID-TOMAN', 'acquisition_cost_toman' => $invalid,
            ]))->assertSessionHasErrors('acquisition_cost_toman');
        }
        $this->assertSame(1, GoldPiece::count());
    }

    public function test_two_sales_for_same_customer_keep_separate_documents_and_balances(): void
    {
        $firstPiece = $this->receive();
        $secondPiece = $this->receive('HR-1002');
        $service = app(GoldRetailService::class);
        $first = $service->sell($this->user, $firstPiece->id, $this->saleInput($firstPiece));
        $second = $service->sell($this->user, $secondPiece->id, $this->saleInput($secondPiece));

        $this->assertNotEquals($first->id, $second->id);
        $this->assertNotEquals($first->document_id, $second->document_id);
        $this->assertNotEquals($firstPiece->acquisition_document_id, $secondPiece->acquisition_document_id);
        $this->assertSame($this->buyer->id, $first->customer_id);
        $this->assertSame($this->buyer->id, $second->customer_id);

        $payment = $service->recordPayment($this->user, $first->id, [
            'amount_toman' => '1000000',
            'settlement_subject_id' => $this->bankSettlementSubject(),
            'idempotency_key' => (string) Str::uuid(),
        ]);
        $this->assertSame($first->id, $payment->gold_deal_id);
        $this->assertSame('144813430', $first->fresh()->remainingAmountRial());
        $this->assertSame('154813430', $second->fresh()->remainingAmountRial());
        $this->assertSame(0, $second->payments()->count());
        $this->assertSame('154813430', (string) $first->fresh()->total_rial);

        $this->assertEquals(-154813430, Transaction::where('document_id', $first->document_id)
            ->where('subject_id', $this->buyer->subject_id)->sum('value'));
        $this->assertEquals(-254813430, Transaction::where('document_id', $first->document_id)
            ->where('value', '<', 0)->sum('value'));
    }

    public function test_zero_weight_receipt_is_rejected_as_validation_error_not_http_500(): void
    {
        $this->withoutMiddleware();
        $response = $this->actingAs($this->user)->post(route('gold.pieces.store'), [
            'sku' => 'ZERO-WEIGHT', 'name' => 'Invalid', 'category_id' => $this->category->id,
            'net_gold_weight_g' => '0', 'karat' => '18', 'making_fee_percent' => '0',
            'acquisition_cost_toman' => '1000000', 'supplier_customer_id' => $this->supplier->id,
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
