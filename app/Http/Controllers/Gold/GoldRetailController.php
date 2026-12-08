<?php

namespace App\Http\Controllers\Gold;

use App\Domain\Gold\Exact;
use App\Enums\ChequeType;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Gold\GoldDeal;
use App\Models\Gold\GoldPiece;
use App\Models\Gold\GoldPieceCategory;
use App\Models\Gold\GoldRateSnapshot;
use App\Models\Gold\GoldTaxPolicy;
use App\Services\ChequeService;
use App\Services\Gold\GoldRetailService;
use App\Services\PaymentService;
use App\Support\Gold\GoldDecimalInput;
use App\Support\Gold\GoldRialInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Validation\Rule;

class GoldRetailController extends Controller
{
    public function __construct(
        private readonly GoldRetailService $service,
        private readonly PaymentService $paymentService,
        private readonly ChequeService $chequeService,
    ) {}

    public function index(Request $request): View
    {
        $companyId = (int) getActiveLegacyCompany();
        GoldPieceCategory::ensureDefaultsForCompany($companyId);
        $categories = GoldPieceCategory::where('company_id', $companyId)
            ->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();

        $search = mb_substr(trim((string) $request->query('q', '')), 0, 80);
        $status = (string) $request->query('status', '');
        if (! in_array($status, ['available', 'reserved', 'sold'], true)) {
            $status = '';
        }
        $categoryId = $request->integer('category_id') ?: null;
        if ($categoryId && ! $categories->contains('id', $categoryId)) {
            $categoryId = null;
        }

        $base = GoldPiece::query()->where('company_id', $companyId);
        $filtered = (clone $base)->with('category');
        if ($search !== '') {
            $filtered->where(function ($query) use ($search) {
                $query->where('sku', 'like', '%'.$search.'%')
                    ->orWhere('name', 'like', '%'.$search.'%');
            });
        }
        if ($categoryId) {
            $filtered->where('category_id', $categoryId);
        }

        $availableFilter = static fn ($query) => $query->where('status', 'available')
            ->orWhere(fn ($expired) => $expired->where('status', 'reserved')
                ->whereNotNull('reserved_until')->where('reserved_until', '<', now()));
        $reservedFilter = static fn ($query) => $query->where('status', 'reserved')
            ->where(fn ($active) => $active->whereNull('reserved_until')->orWhere('reserved_until', '>=', now()));

        if ($status === 'available') {
            $filtered->where($availableFilter);
        } elseif ($status === 'reserved') {
            $filtered->where($reservedFilter);
        } elseif ($status !== '') {
            $filtered->where('status', $status);
        }

        $pieces = $filtered->orderBy('category_id')->orderByDesc('id')->paginate(50)->withQueryString();
        $stats = [
            'available' => (clone $base)->where($availableFilter)->count(),
            'reserved' => (clone $base)->where($reservedFilter)->count(),
            'available_weight_g' => (clone $base)->where($availableFilter)->sum('net_gold_weight_g'),
            'sales_today' => auth()->user()->can('gold.sales.*')
                ? GoldDeal::where('company_id', $companyId)->where('type', 'sale')
                    ->where('status', 'posted')->whereDate('posted_at', now()->toDateString())->count()
                : null,
        ];
        $deals = auth()->user()->can('gold.sales.*')
            ? GoldDeal::where('company_id', $companyId)->orderByDesc('id')->limit(6)->get()
            : collect();

        return view('gold.index', compact('pieces', 'deals', 'stats', 'search', 'status', 'categories', 'categoryId'));
    }

    public function create(): View
    {
        $companyId = (int) getActiveLegacyCompany();
        GoldPieceCategory::ensureDefaultsForCompany($companyId);

        return view('gold.receive', [
            'suppliers' => $this->suppliers(),
            'categories' => GoldPieceCategory::where('company_id', $companyId)
                ->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $decimalFields = ['net_gold_weight_g', 'karat', 'making_fee_percent'];
        $normalized = [];
        foreach ($decimalFields as $field) {
            if ($request->exists($field)) {
                $normalized[$field] = GoldDecimalInput::normalize($request->input($field));
            }
        }
        if ($request->exists('acquisition_cost_toman')) {
            $normalized['acquisition_cost_toman'] = GoldRialInput::normalize($request->input('acquisition_cost_toman'));
        }
        $request->merge($normalized);

        $data = $request->validate([
            'sku' => 'required|string|max:80',
            'name' => 'required|string|max:150',
            'category_id' => 'nullable|required_without:new_category_name|integer|exists:gold_piece_categories,id',
            'new_category_name' => 'nullable|required_without:category_id|string|max:80',
            'net_gold_weight_g' => ['required', 'numeric', 'gt:0', 'regex:/^(?:0|[1-9]\d*)(?:\.\d{1,6})?$/D'],
            'karat' => ['required', 'numeric', 'gt:0', 'lte:24', 'regex:/^(?:0|[1-9]\d*)(?:\.\d{1,2})?$/D'],
            'making_fee_percent' => ['required', 'numeric', 'between:0,100', 'regex:/^(?:0|[1-9]\d*)(?:\.\d{1,2})?$/D'],
            'acquisition_cost_toman' => ['required', 'regex:/^[1-9]\d{0,10}$/D'],
            'supplier_customer_id' => 'required|integer',
        ], [], ['acquisition_cost_toman' => 'بهای خرید واقعی (تومان)']);

        // The form uses whole tomans; existing inventory and journals remain in rials.
        $data['acquisition_cost_rial'] = Exact::tomanToRial((string) $data['acquisition_cost_toman'], false);
        unset($data['acquisition_cost_toman']);

        $companyId = (int) getActiveLegacyCompany();
        if (filled($data['new_category_name'] ?? null)) {
            $categoryName = trim($data['new_category_name']);
            $category = GoldPieceCategory::firstOrCreate(
                ['company_id' => $companyId, 'name' => $categoryName],
                [
                    'sort_order' => ((int) GoldPieceCategory::where('company_id', $companyId)->max('sort_order')) + 10,
                    'is_active' => true,
                ],
            );
            if (! $category->is_active) {
                $category->is_active = true;
                $category->save();
            }
        } else {
            $category = GoldPieceCategory::where('company_id', $companyId)
                ->where('is_active', true)->find((int) $data['category_id']);
            if (! $category) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'category_id' => 'دسته‌بندی انتخاب‌شده برای این گالری معتبر نیست.',
                ]);
            }
        }

        $data['category_id'] = $category->id;
        unset($data['new_category_name']);
        $piece = $this->service->receivePiece($request->user(), $data);

        return redirect()->route('gold.pieces.index')
            ->with('success', 'قطعه '.$piece->sku.' همراه سند خرید نسیه در دسته '.$category->name.' ثبت شد.');
    }

    public function saleForm(int $piece): View
    {
        $item = $this->findPiece($piece);
        abort_unless(in_array($item->status, ['available', 'reserved'], true), 409, 'قطعه قابل فروش نیست.');

        return view('gold.sale', $this->saleViewData($item, null, null));
    }

    public function quote(Request $request, int $piece): View|RedirectResponse
    {
        try {
            $input = $this->validateSale($request, false);
            $item = $this->findPiece($piece);
            $quote = $this->service->quote($request->user(), $piece, $input);
        } catch (\Illuminate\Validation\ValidationException $exception) {
            return $this->saleValidationRedirect($piece, $request, $exception);
        }

        return view('gold.sale', $this->saleViewData($item, $input, $quote));
    }

    public function sell(Request $request, int $piece): RedirectResponse
    {
        try {
            $input = $this->validateSale($request, true);
            $this->findPiece($piece);
            $deal = $this->service->sell($request->user(), $piece, $input);
        } catch (\Illuminate\Validation\ValidationException $exception) {
            return $this->saleValidationRedirect($piece, $request, $exception);
        }

        return redirect()->route('gold.sales.show', $deal->id)->with('success', 'معامله و سند حسابداری ثبت شدند.');
    }

    private function saleViewData(GoldPiece $piece, ?array $input, ?array $quote): array
    {
        $companyId = (int) getActiveLegacyCompany();
        $piece->loadMissing('category');
        $rate = GoldRateSnapshot::where('company_id', $companyId)->latest('id')->first();
        $policy = GoldTaxPolicy::where('company_id', $companyId)
            ->whereDate('effective_from', '<=', now()->toDateString())
            ->orderByDesc('effective_from')->first();
        $defaults = [
            'customer_id' => $piece->reserved_for_customer_id ? (string) $piece->reserved_for_customer_id : '',
            'weight_g' => (string) $piece->net_gold_weight_g,
            'karat' => Exact::finenessToKarat((string) $piece->fineness_per_mille),
            'making_fee_percent' => (string) ($piece->making_fee_percent ?? '0.00'),
            'seller_profit_percent' => '7.00',
            'tax_percent' => (string) ($policy?->vat_percent ?? '10.00'),
        ];
        $availablePieces = GoldPiece::with('category')->where('company_id', $companyId)
            ->whereIn('status', ['available', 'reserved'])
            ->orderBy('category_id')->orderBy('name')->orderBy('sku')->get();

        return [
            'piece' => $piece,
            'customers' => $this->customers(),
            'availablePieces' => $availablePieces,
            'rate' => $rate,
            'policy' => $policy,
            'rateToman' => $rate ? Exact::rialToToman((string) $rate->rate_per_gram_750_rial) : null,
            'quote' => $quote,
            'input' => array_merge($defaults, $input ?? []),
            'settlementSubjects' => $this->paymentService->goldRetailSettlementSubjects(),
        ];
    }

    private function saleValidationRedirect(int $piece, Request $request, \Illuminate\Validation\ValidationException $exception): RedirectResponse
    {
        return redirect()->route('gold.sales.create', $piece)
            ->withErrors($exception->errors())
            ->withInput($request->only([
                'customer_id', 'weight_g', 'karat', 'making_fee_percent', 'seller_profit_percent', 'tax_percent',
                'payment_method', 'cash_amount_toman', 'settlement_subject_id', 'cheque_amount_toman',
                'sayad_number', 'issue_date', 'due_date', 'cheque_number', 'serial', 'payment_description',
            ]));
    }

    public function show(int $deal): View
    {
        $item = GoldDeal::with([
            'lines',
            'payments.cheque',
            'payments.settlementSubjectRelation',
            'payments.document',
            'payments.creator',
        ])->where('company_id', getActiveLegacyCompany())
            ->where('fiscal_year_id', getActiveFiscalYear())->findOrFail($deal);
        $buyerName = Customer::withoutGlobalScopes()
            ->where('company_id', getActiveLegacyCompany())
            ->where('fiscal_year_id', $item->fiscal_year_id)
            ->whereKey($item->customer_id)->value('name');

        return view('gold.show', [
            'deal' => $item,
            'buyerName' => $buyerName,
            'paidAmountRial' => $item->paidAmountRial(),
            'remainingAmountRial' => $item->remainingAmountRial(),
            'settlementSubjects' => $this->paymentService->goldRetailSettlementSubjects(),
        ]);
    }

    public function storePayment(Request $request, int $deal): RedirectResponse
    {
        $request->merge([
            'amount_toman' => GoldRialInput::normalize($request->input('amount_toman')),
        ]);
        if ($request->filled('date')) {
            $request->merge(['date' => jalaliInputToGregorian($request->input('date'), 'date')]);
        }

        $data = $request->validate([
            'idempotency_key' => ['required', 'uuid'],
            'amount_toman' => ['required', 'regex:/^[1-9]\\d*$/D'],
            'settlement_subject_id' => ['required', 'integer'],
            'date' => ['nullable', 'date'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->service->recordPayment($request->user(), $deal, $data);

        return redirect()->route('gold.sales.show', $deal)->with('success', 'دریافت وجه و سند حسابداری ثبت شد.');
    }

    public function storeChequePayment(Request $request, int $deal): RedirectResponse
    {
        $request->merge([
            'amount_toman' => GoldRialInput::normalize($request->input('amount_toman')),
            'sayad_number' => preg_replace('/\\D/', '', toEnglish((string) $request->input('sayad_number'))),
            'cheque_number' => trim(toEnglish((string) $request->input('cheque_number'))),
            'serial' => trim(toEnglish((string) $request->input('serial'))),
        ]);
        foreach (['issue_date', 'due_date'] as $field) {
            if ($request->filled($field)) {
                $request->merge([$field => jalaliInputToGregorian($request->input($field), $field)]);
            }
        }

        $data = $request->validate([
            'amount_toman' => ['required', 'regex:/^[1-9]\\d*$/D'],
            'sayad_number' => ['required', 'regex:/^\\d{16}$/', Rule::unique('cheques', 'sayad_number')->where(fn ($query) => $query->where('company_id', getActiveLegacyCompany()))],
            'issue_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:issue_date'],
            'cheque_number' => ['nullable', 'string', 'max:50'],
            'serial' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $goldDeal = GoldDeal::where('company_id', getActiveLegacyCompany())
            ->where('fiscal_year_id', getActiveFiscalYear())->findOrFail($deal);

        $this->chequeService->register($request->user(), [
            'gold_deal_id' => $goldDeal->id,
            'amount' => Exact::tomanToRial($data['amount_toman'], false),
            'sayad_number' => $data['sayad_number'],
            'issue_date' => $data['issue_date'],
            'due_date' => $data['due_date'],
            'cheque_number' => $data['cheque_number'] ?? null,
            'serial' => $data['serial'] ?? null,
            'description' => $data['description'] ?? null,
            'direction' => ChequeType::RECEIVABLE->value,
            'purpose' => ChequeType::SETTLEMENT->value,
            'customer_id' => $goldDeal->customer_id,
        ]);

        return redirect()->route('gold.sales.show', $deal)->with('success', 'چک دریافتی به فروش طلا متصل و ثبت شد.');
    }

    private function validateSale(Request $request, bool $posting): array
    {
        $decimalFields = ['weight_g', 'karat', 'making_fee_percent', 'seller_profit_percent', 'tax_percent'];
        $normalized = [];
        foreach ($decimalFields as $field) {
            if ($request->exists($field)) {
                $normalized[$field] = GoldDecimalInput::normalize($request->input($field));
            }
        }
        if ($posting && $request->exists('expected_total_rial')) {
            $normalized['expected_total_rial'] = GoldRialInput::normalize($request->input('expected_total_rial'));
        }
        if ($posting) {
            $normalized['payment_method'] = (string) $request->input('payment_method', 'credit');
            foreach (['cash_amount_toman', 'cheque_amount_toman'] as $field) {
                if ($request->exists($field)) {
                    $normalized[$field] = GoldRialInput::normalize($request->input($field));
                }
            }
            if ($request->exists('sayad_number')) {
                $normalized['sayad_number'] = preg_replace('/\\D/', '', toEnglish((string) $request->input('sayad_number')));
            }
            foreach (['issue_date', 'due_date'] as $field) {
                if ($request->filled($field)) {
                    $normalized[$field] = jalaliInputToGregorian($request->input($field), $field);
                }
            }
            foreach (['cheque_number', 'serial'] as $field) {
                if ($request->exists($field)) {
                    $normalized[$field] = trim(toEnglish((string) $request->input($field)));
                }
            }
        }
        $request->merge($normalized);

        $rules = [
            'customer_id' => 'required|integer',
            'weight_g' => ['required', 'numeric', 'gt:0', 'regex:/^(?:0|[1-9]\d*)(?:\.\d{1,6})?$/D'],
            'karat' => ['required', 'numeric', 'gt:0', 'lte:24', 'regex:/^(?:0|[1-9]\d*)(?:\.\d{1,2})?$/D'],
            'making_fee_percent' => ['required', 'numeric', 'between:0,100', 'regex:/^(?:0|[1-9]\d*)(?:\.\d{1,2})?$/D'],
            'seller_profit_percent' => ['required', 'numeric', 'between:0,100', 'regex:/^(?:0|[1-9]\d*)(?:\.\d{1,2})?$/D'],
            'tax_percent' => ['required', 'numeric', 'between:0,100', 'regex:/^(?:0|[1-9]\d*)(?:\.\d{1,2})?$/D'],
        ];
        if ($posting) {
            $rules['idempotency_key'] = 'required|uuid';
            $rules['rate_snapshot_id'] = 'required|integer';
            $rules['tax_policy_id'] = 'required|integer';
            $rules['expected_total_rial'] = ['required', 'regex:/^(?:0|[1-9]\d*)$/D'];
            $rules['credit_confirmation'] = ['required', 'accepted'];
            $rules['payment_method'] = ['required', Rule::in(['credit', 'cash', 'cheque', 'mixed'])];
            $rules['cash_amount_toman'] = ['required_if:payment_method,cash,mixed', 'nullable', 'regex:/^[1-9]\\d*$/D'];
            $rules['settlement_subject_id'] = ['required_if:payment_method,cash,mixed', 'nullable', 'integer'];
            $rules['cheque_amount_toman'] = ['required_if:payment_method,cheque,mixed', 'nullable', 'regex:/^[1-9]\\d*$/D'];
            $rules['sayad_number'] = ['required_if:payment_method,cheque,mixed', 'nullable', 'regex:/^\\d{16}$/'];
            $rules['issue_date'] = ['required_if:payment_method,cheque,mixed', 'nullable', 'date'];
            $rules['due_date'] = ['required_if:payment_method,cheque,mixed', 'nullable', 'date', 'after_or_equal:issue_date'];
            $rules['cheque_number'] = ['nullable', 'string', 'max:50'];
            $rules['serial'] = ['nullable', 'string', 'max:50'];
            $rules['payment_description'] = ['nullable', 'string', 'max:1000'];
        }

        return $request->validate($rules);
    }

    private function findPiece(int $piece): GoldPiece
    {
        return GoldPiece::where('company_id', getActiveLegacyCompany())->findOrFail($piece);
    }

    private function customers()
    {
        return Customer::withoutGlobalScopes()->where('company_id', getActiveLegacyCompany())
            ->where('fiscal_year_id', getActiveFiscalYear())->where('is_customer', true)->orderBy('name')->get(['id', 'name']);
    }

    private function suppliers()
    {
        return Customer::withoutGlobalScopes()->where('company_id', getActiveLegacyCompany())
            ->where('fiscal_year_id', getActiveFiscalYear())->where('is_supplier', true)->orderBy('name')->get(['id', 'name']);
    }
}
