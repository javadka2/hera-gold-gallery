<?php

namespace App\Http\Controllers\Gold;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Gold\GoldCrmFollowup;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class GoldFollowupController extends Controller
{
    public function index(): View
    {
        $companyId = getActiveLegacyCompany();
        $customers = Customer::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('fiscal_year_id', getActiveFiscalYear())
            ->where('is_customer', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        $followups = GoldCrmFollowup::where('company_id', $companyId)
            ->whereIn('customer_id', $customers->pluck('id'))
            ->orderByDesc('recurs_annually')
            ->orderBy('event_month')
            ->orderBy('event_day')
            ->orderBy('due_date')
            ->limit(100)
            ->get();

        $months = GoldCrmFollowup::JALALI_MONTHS;

        return view('gold.followups', compact('followups', 'customers', 'months'));
    }

    public function store(Request $request): RedirectResponse
    {
        $isAnnual = $request->boolean('recurs_annually');
        $companyId = (int) getActiveLegacyCompany();
        $yearId = (int) getActiveFiscalYear();

        $data = $request->validate([
            'customer_id' => [
                'required',
                'integer',
                Rule::exists('customers', 'id')
                    ->where('company_id', $companyId)
                    ->where('fiscal_year_id', $yearId)
                    ->where('is_customer', true),
            ],
            'title' => 'required|string|max:150',
            'note' => 'nullable|string|max:2000',
            'recurs_annually' => 'nullable|boolean',
            'event_month' => [$isAnnual ? 'required' : 'nullable', 'integer', 'between:1,12'],
            'event_day' => [$isAnnual ? 'required' : 'nullable', 'integer', 'between:1,31'],
            'due_date' => [$isAnnual ? 'nullable' : 'required', 'nullable', 'date_format:Y-m-d'],
        ]);

        if ($isAnnual) {
            $month = (int) $data['event_month'];
            $day = (int) $data['event_day'];
            $maximumDay = $month <= 6 ? 31 : ($month <= 11 ? 30 : 29);
            if ($day > $maximumDay) {
                throw ValidationException::withMessages([
                    'event_day' => 'روز انتخاب‌شده برای ماه موردنظر معتبر نیست.',
                ]);
            }
            $data['due_date'] = null;
        } else {
            $data['event_month'] = null;
            $data['event_day'] = null;
        }

        $data['recurs_annually'] = $isAnnual;
        GoldCrmFollowup::create(array_merge($data, [
            'company_id' => $companyId,
            'assigned_to' => $request->user()->id,
            'status' => 'open',
        ]));

        return back()->with('success', 'پیگیری مشتری ثبت شد.');
    }

    public function complete(int $followup): RedirectResponse
    {
        $entry = GoldCrmFollowup::where('company_id', getActiveLegacyCompany())
            ->whereHas('customer', fn ($query) => $query->where('is_customer', true))
            ->findOrFail($followup);
        $entry->status = 'done';
        $entry->save();

        return back()->with('success', 'پیگیری انجام شد.');
    }
}
