<?php

namespace App\\Http\\Controllers\\Gold;

use App\\Domain\\Gold\\Exact;
use App\\Enums\\SubjectType;
use App\\Http\\Controllers\\Controller;
use App\\Models\\Gold\\GoldAccountSetting;
use App\\Models\\Gold\\GoldRateSnapshot;
use App\\Models\\Gold\\GoldTaxPolicy;
use App\\Models\\Subject;
use App\\Services\\Gold\\GoldAccountingService;
use App\\Support\\Gold\\GoldDecimalInput;
use Illuminate\\Http\\RedirectResponse;
use Illuminate\\Http\\Request;
use Illuminate\\View\\View;

class GoldSettingsController extends Controller
{
    public function index(): View
    {
        $companyId = getActiveLegacyCompany();
        $yearId = getActiveFiscalYear();

        $subjectQuery = Subject::withoutGlobalScopes()->where('fiscal_year_id', $yearId);
        $creditorOrBoth = [SubjectType::CREDITOR->value, SubjectType::BOTH->value];
        $debtorOrBoth = [SubjectType::DEBTOR->value, SubjectType::BOTH->value];

        return view('gold.settings', [
            'salesSubjects' => (clone $subjectQuery)->whereIn('type', $creditorOrBoth)->orderBy('code')->get(),
            'inventorySubjects' => (clone $subjectQuery)->whereIn('type', $debtorOrBoth)->orderBy('code')->get(),
            'cogsSubjects' => (clone $subjectQuery)->whereIn('type', $debtorOrBoth)->orderBy('code')->get(),
            'vatSubjects' => (clone $subjectQuery)->whereIn('type', $creditorOrBoth)->orderBy('code')->get(),
            'accounts' => GoldAccountSetting::where('company_id', $companyId)->where('fiscal_year_id', $yearId)->first(),
            'rate' => GoldRateSnapshot::where('company_id', $companyId)->latest('id')->first(),
            'policy' => GoldTaxPolicy::where('company_id', $companyId)->latest('effective_from')->first(),
        ]);
    }

    public function rate(Request $request): RedirectResponse
    {
        $request->merge([
            'rate_per_gram_750_toman' => GoldDecimalInput::normalize($request->input('rate_per_gram_750_toman')),
        ]);
        $data = $request->validate([
            'rate_per_gram_750_toman' => ['required','regex:/^[1-9]\\d*$/D'],
            'source_reference' => 'nullable|string|max:500',
        ]);
        GoldRateSnapshot::create([
            'company_id' => getActiveLegacyCompany(),
            // 750 is only the internal fineness basis of the 18-karat rate.
            'base_fineness' => '750.00',
            'rate_per_gram_750_rial' => Exact::tomanToRial($data['rate_per_gram_750_toman'], false),
            'source_reference' => trim((string) ($data['source_reference'] ?? '')) ?: 'ورود دستی توسط کاربر',
            'entered_by' => $request->user()->id,
        ]);
        return back()->with('success', 'نرخ جدید ثبت شد؛ نرخ‌های قبلی تغییر نمی‌کنند.');
    }

    public function tax(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'effective_from' => 'required|date_format:Y-m-d',
            'vat_percent' => ['required','numeric','between:0,100','regex:/^(?:0|[1-9]\\d*)(?:\\.\\d{1,2})?$/D'],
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
        $accounting->assertAccountMapping($data, $yearId);
        GoldAccountSetting::updateOrCreate(['company_id' => $companyId, 'fiscal_year_id' => $yearId], $data);
        return back()->with('success', 'حساب‌های مالی گالری ثبت شد.');
    }
}
