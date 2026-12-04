<?php

namespace App\Http\Controllers\Gold;

use App\Domain\Gold\Exact;
use App\Http\Controllers\Controller;
use App\Models\Gold\GoldAccountSetting;
use App\Models\Gold\GoldRateSnapshot;
use App\Models\Gold\GoldTaxPolicy;
use App\Models\Subject;
use App\Services\Gold\GoldAccountingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GoldSettingsController extends Controller
{
    public function index(): View
    {
        $companyId = getActiveLegacyCompany();
        $yearId = getActiveFiscalYear();
        return view('gold.settings', [
            'subjects' => Subject::withoutGlobalScopes()->where('fiscal_year_id', $yearId)->orderBy('code')->get(),
            'accounts' => GoldAccountSetting::where('company_id', $companyId)->where('fiscal_year_id', $yearId)->first(),
            'rate' => GoldRateSnapshot::where('company_id', $companyId)->latest('id')->first(),
            'policy' => GoldTaxPolicy::where('company_id', $companyId)->latest('effective_from')->first(),
        ]);
    }

    public function rate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'rate_per_gram_750_rial' => ['required','regex:/^[1-9]\d*$/D'],
            'source_reference' => 'required|string|max:500',
        ]);
        GoldRateSnapshot::create([
            'company_id' => getActiveLegacyCompany(),
            'base_fineness' => '750.00',
            'rate_per_gram_750_rial' => Exact::rial($data['rate_per_gram_750_rial'], false),
            'source_reference' => $data['source_reference'],
            'entered_by' => $request->user()->id,
        ]);
        return back()->with('success', 'نرخ جدید ثبت شد؛ نرخ‌های قبلی تغییر نمی‌کنند.');
    }

    public function tax(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'effective_from' => 'required|date_format:Y-m-d',
            'vat_percent' => ['required','numeric','between:0,100','regex:/^(?:0|[1-9]\d*)(?:\.\d{1,2})?$/D'],
            'source_reference' => 'required|string|max:500',
        ]);
        $percent = Exact::percent($data['vat_percent']);
        // Historical policies are append-only. An equal date must be rejected, not overwritten.
        GoldTaxPolicy::create([
            'company_id' => getActiveLegacyCompany(),
            'effective_from' => $data['effective_from'],
            'vat_percent' => $percent,
            'source_reference' => $data['source_reference'],
            'approved_by' => $request->user()->id,
        ]);
        return back()->with('success', 'قانون مالیاتی نسخه‌دار ثبت شد.');
    }

    public function accounts(Request $request, GoldAccountingService $accounting): RedirectResponse
    {
        $data = $request->validate([
            'sales_subject_id' => 'required|integer',
            'inventory_subject_id' => 'required|integer',
            'cogs_subject_id' => 'required|integer',
            'vat_subject_id' => 'required|integer',
        ]);
        $companyId = getActiveLegacyCompany();
        $yearId = getActiveFiscalYear();
        foreach ($data as $id) {
            $accounting->assertSubject((int) $id, $yearId);
        }
        if (count(array_unique($data)) !== 4) {
            return back()->withErrors(['accounts' => 'چهار حساب باید متفاوت باشند.']);
        }
        GoldAccountSetting::updateOrCreate(['company_id' => $companyId, 'fiscal_year_id' => $yearId], $data);
        return back()->with('success', 'حساب‌های مالی گالری ثبت شد.');
    }
}
