<?php

namespace App\Http\Controllers\Gold;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Gold\GoldDeal;
use App\Models\Gold\GoldPiece;
use App\Services\Gold\GoldRetailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GoldRetailController extends Controller
{
    public function __construct(private readonly GoldRetailService $service) {}

    public function index(): View
    {
        $companyId = getActiveLegacyCompany();
        $pieces = GoldPiece::where('company_id', $companyId)->orderByDesc('id')->paginate(30);
        $deals = auth()->user()->can('gold.sales.*')
            ? GoldDeal::where('company_id', $companyId)->orderByDesc('id')->limit(10)->get()
            : collect();

        return view('gold.index', compact('pieces', 'deals'));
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

    public function quote(Request $request, int $piece): View
    {
        $input = $this->validateSale($request, false);
        $item = $this->findPiece($piece);
        $quote = $this->service->quote($request->user(), $piece, $input);

        return view('gold.sale', ['piece' => $item, 'customers' => $this->customers(),
            'quote' => $quote, 'input' => $input]);
    }

    public function sell(Request $request, int $piece): RedirectResponse
    {
        $input = $this->validateSale($request, true);
        $this->findPiece($piece);
        $deal = $this->service->sell($request->user(), $piece, $input);

        return redirect()->route('gold.sales.show', $deal->id)->with('success', 'معامله و سند حسابداری ثبت شدند.');
    }

    public function show(int $deal): View
    {
        $item = GoldDeal::with('lines')->where('company_id', getActiveLegacyCompany())->findOrFail($deal);

        return view('gold.show', ['deal' => $item]);
    }

    private function validateSale(Request $request, bool $posting): array
    {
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
