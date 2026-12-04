<?php

namespace App\Http\Controllers\Gold;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Gold\GoldPiece;
use App\Services\Gold\GoldInventoryService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class GoldReservationController extends Controller
{
    public function __construct(private readonly GoldInventoryService $service) {}

    public function create(int $piece): View
    {
        $item = GoldPiece::where('company_id', getActiveLegacyCompany())->findOrFail($piece);
        $customers = Customer::withoutGlobalScopes()->where('company_id', getActiveLegacyCompany())
            ->where('fiscal_year_id', getActiveFiscalYear())->orderBy('name')->get(['id','name']);
        return view('gold.reserve', ['piece' => $item, 'customers' => $customers]);
    }

    public function store(Request $request, int $piece): RedirectResponse
    {
        $data = $request->validate(['customer_id' => 'required|integer', 'minutes' => 'required|integer|between:5,120']);
        $this->service->reserve($request->user(), $piece, (int) $data['customer_id'], (int) $data['minutes']);
        return redirect()->route('gold.pieces.index')->with('success', 'رزرو ثبت شد.');
    }

    public function destroy(Request $request, int $piece): RedirectResponse
    {
        $this->service->cancel($request->user(), $piece);
        return redirect()->route('gold.pieces.index')->with('success', 'رزرو لغو شد.');
    }
}
