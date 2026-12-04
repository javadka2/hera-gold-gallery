<?php

namespace App\Http\Controllers\Gold;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Gold\GoldDeal;
use App\Models\Gold\GoldPiece;
use App\Services\Gold\GoldRetailService;
use App\Support\Gold\GoldRialInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GoldRetailController extends Controller
{
    public function __construct(private readonly GoldRetailService $service) {}

    public function index(Request $request): View
    {
        $companyId = getActiveLegacyCompany();
        $search = trim((string) $request->query('q', ''));
        $search = mb_substr($search, 0, 80);
        $status = (string) $request->query('status', '');
        if (! in_array($status, ['available', 'reserved', 'sold'], true)) {
            $status = '';
        }
        $base = GoldPiece::query()->where('company_id', $companyId);
        $filtered = clone $base;
        if ($search !== '') {
            $filtered->where(function ($q) use ($search) {
                $q->where('sku', 'like', '%'.$search.'%')
                    ->orWhere('name', 'like', '%'.$search.'%');
            });
        }
        if ($status !== '') {
            $filtered->where('status', $status);
        }
        $pieces = $filtered->orderByDesc('id')->paginate(12)->withQueryString();
        // These are company-wide counts, independent of the list filters and page size.
        $stats = [
            'available' => (clone $base)->where('status', 'available')->count(),
            'reserved' => (clone $base)->where('status', 'reserved')->count(),
            'available_weight_g' => (clone $base)->where('status', 'available')->sum('net_gold_weight_g'),
            'sales_today' => auth()->user()->can('gold.sales.*')
                ? GoldDeal::where('company_id', $companyId)->where('type', 'sale')
                    ->where('status', 'posted')->whereDate('posted_at', now()->toDateString())->count()
                : null,
        ];
        $deals = auth()->user()->can('gold.sales.*')
            ? GoldDeal::where('company_id', $companyId)->orderByDesc('id')->limit(6)->get()
            : collect();

        return view('gold.index', compact('pieces', 'deals', 'stats', 'search', 'status'));
    }

    public function create(): View
    {
        return view('gold.receive', ['customers' => $this->customers()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'sku' => 'required|string|max:80',
            'name' => 'required|string|max:150',
            'location' => 'nullable|string|max:120',
            'gross_weight_g' => ['required','regex:/^(?:0|[1-9]\d*)(?:\.\d{1,6})?$/D'],
            'net_gold_weight_g' => ['required','regex:/^(?:0|[1-9]\d*)(?:\.\d{1,6})?$/D'],
            'stone_weight_g' => ['nullable','regex:/^(?:0|[1-9]\d*)(?:\.\d{1,6})?$/D'],
            'fineness_per_mille' => ['required', 'numeric', 'gt:0', 'lte:1000','regex:/^(?:0|[1-9]\d*)(?:\.\d{1,2})?$/D'],
            'acquisition_cost_rial' => ['required','regex:/^[1-9]\d*$/D'],
            'supplier_customer_id' => 'required|integer',
        ]);
        $piece = $this->service->receivePiece($request->user(), $data);

        return redirect()->route('gold.pieces.index')->with('success', 'قطعه '.$piece->sku.' همراه سند خرید نسیه ثبت شد.');
    }

    public function saleForm(int $piece): View
    {
        $item = $this->findPiece($piece);
        abort_unless(in_array($item->status, ['available', 'reserved'], true), 409, 'قطعه قابل فروش نیست.');

        return view('gold.sale', ['piece' => $item, 'customers' => $this->customers(),
            'quote' => null, 'input' => null]);
    }

    public function quote(Request $request, int $piece): View|RedirectResponse
    {
        try {
            $input = $this->validateSale($request, false);
            $item = $this->findPiece($piece);
            $quote = $this->service->quote($request->user(), $piece, $input);
        } catch (\Illuminate\Validation\ValidationException $exception) {
            // /quote only accepts POST. Redirecting "back" after an invalid POST
            // can produce a GET /quote 405 error instead of a usable form.
            return $this->saleValidationRedirect($piece, $request, $exception);
        }

        return view('gold.sale', ['piece' => $item, 'customers' => $this->customers(),
            'quote' => $quote, 'input' => $input]);
    }

    public function sell(Request $request, int $piece): RedirectResponse
    {
        try {
            $input = $this->validateSale($request, true);
            $this->findPiece($piece);
            $deal = $this->service->sell($request->user(), $piece, $input);
        } catch (\Illuminate\Validation\ValidationException $exception) {
            // A rejected sale must return to the safe GET form, with no stale
            // quote, rather than redirect to the POST-only /quote endpoint.
            return $this->saleValidationRedirect($piece, $request, $exception);
        }

        return redirect()->route('gold.sales.show', $deal->id)->with('success', 'معامله و سند حسابداری ثبت شدند.');
    }

    private function saleValidationRedirect(int $piece, Request $request, \Illuminate\Validation\ValidationException $exception): RedirectResponse
    {
        // Financial preview data is intentionally not flashed. Re-quotation is
        // required after any validation or posting failure.
        return redirect()->route('gold.sales.create', $piece)
            ->withErrors($exception->errors())
            ->withInput($request->only([
                'customer_id', 'making_fee_rial', 'seller_profit_rial', 'commission_rial',
            ]));
    }

    public function show(int $deal): View
    {
        $item = GoldDeal::with('lines')->where('company_id', getActiveLegacyCompany())->findOrFail($deal);
        $buyerName = Customer::withoutGlobalScopes()
            ->where('company_id', getActiveLegacyCompany())
            ->where('fiscal_year_id', $item->fiscal_year_id)
            ->whereKey($item->customer_id)
            ->value('name');

        return view('gold.show', ['deal' => $item, 'buyerName' => $buyerName]);
    }

    private function validateSale(Request $request, bool $posting): array
    {
        // Normalize only supported numeral formats; malformed grouping stays invalid.
        // Pricing and final journal posting remain exclusively server-side.
        $moneyFields = ['making_fee_rial', 'seller_profit_rial', 'commission_rial'];
        if ($posting) {
            $moneyFields[] = 'expected_total_rial';
        }
        $normalized = [];
        foreach ($moneyFields as $field) {
            if ($request->exists($field)) {
                $normalized[$field] = GoldRialInput::normalize($request->input($field));
            }
        }
        $request->merge($normalized);

        $rules = [
            'customer_id' => 'required|integer',
            'making_fee_rial' => ['required', 'regex:/^(?:0|[1-9]\d*)$/D'],
            'seller_profit_rial' => ['required', 'regex:/^(?:0|[1-9]\d*)$/D'],
            'commission_rial' => ['required', 'regex:/^(?:0|[1-9]\d*)$/D'],
        ];
        if ($posting) {
            $rules['idempotency_key'] = 'required|uuid';
            $rules['rate_snapshot_id'] = 'required|integer';
            $rules['tax_policy_id'] = 'required|integer';
            $rules['expected_total_rial'] = ['required', 'regex:/^(?:0|[1-9]\d*)$/D'];
            // An HTML required checkbox is not a server-side authorization check.
            $rules['credit_confirmation'] = ['required', 'accepted'];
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
            ->where('fiscal_year_id', getActiveFiscalYear())->orderBy('name')->get(['id','name']);
    }
}
