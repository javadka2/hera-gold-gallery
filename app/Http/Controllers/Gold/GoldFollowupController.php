<?php

namespace App\Http\Controllers\Gold;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Gold\GoldCrmFollowup;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class GoldFollowupController extends Controller
{
    public function index(): View
    {
        $companyId = getActiveLegacyCompany();
        $followups = GoldCrmFollowup::where('company_id', $companyId)->orderBy('due_date')->limit(100)->get();
        $customers = Customer::withoutGlobalScopes()->where('company_id', $companyId)
            ->where('fiscal_year_id', getActiveFiscalYear())->orderBy('name')->get(['id','name']);
        return view('gold.followups', compact('followups','customers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_id' => 'required|integer', 'title' => 'required|string|max:150',
            'note' => 'nullable|string|max:2000', 'due_date' => 'required|date_format:Y-m-d',
        ]);
        $customerExists = Customer::withoutGlobalScopes()->where('company_id', getActiveLegacyCompany())
            ->where('fiscal_year_id', getActiveFiscalYear())->whereKey($data['customer_id'])->exists();
        abort_unless($customerExists, 422, 'مشتری متعلق به این شرکت و سال مالی نیست.');
        GoldCrmFollowup::create(array_merge($data, [
            'company_id' => getActiveLegacyCompany(), 'assigned_to' => $request->user()->id,
            'status' => 'open',
        ]));
        return back()->with('success', 'پیگیری مشتری ثبت شد.');
    }

    public function complete(int $followup): RedirectResponse
    {
        $entry = GoldCrmFollowup::where('company_id', getActiveLegacyCompany())->findOrFail($followup);
        $entry->status = 'done';
        $entry->save();
        return back()->with('success', 'پیگیری انجام شد.');
    }
}
