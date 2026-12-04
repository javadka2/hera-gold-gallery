<?php

namespace App\Http\Controllers;

use App\Http\Requests\ImportCustomerRequest;
use App\Http\Requests\StoreCustomerRequest;
use App\Models\Cheque;
use App\Models\Customer;
use App\Models\Gold\GoldDeal;
use App\Models\Gold\GoldCrmFollowup;
use App\Models\CustomerGroup;
use App\Models\Invoice;
use App\Models\Transaction;
use App\Services\CustomerImportService;
use App\Services\CustomerService;
use App\Services\ReportExportService;
use App\Services\SubjectService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomerController extends Controller
{
    public function __construct(private readonly CustomerService $service) {}

    public function index(Request $request)
    {
        $query = Customer::customers()->with('subject', 'group')
            ->withCount('comments')
            ->select('customers.*')
            ->selectSub(
                Transaction::query()
                    ->selectRaw('COALESCE(SUM(value), 0)')
                    ->whereColumn('transactions.subject_id', 'customers.subject_id'),
                'balance'
            )
            ->orderBy('id', 'desc');

        if (request()->has('name') && request('name')) {
            $query->where('name', 'like', '%'.request('name').'%');
        }

        if (request()->has('subject_code') && request('subject_code')) {
            $subjectCode = request('subject_code');
            if (str_contains($subjectCode, '/')) {
                $subjectCode = str_replace('/', '', $subjectCode);
            }

            $query->whereHas('subject', function ($subject) use ($subjectCode) {
                $subject->where('code', 'like', '%'.$subjectCode.'%');
            });
        }

        if (request()->has('phone') && request('phone')) {
            $phone = request('phone');
            $query->where(function ($q) use ($phone) {
                $q->where('phone', 'like', '%'.$phone.'%')
                    ->orWhere('mobile', 'like', '%'.$phone.'%');
            });
        }

        $groupId = $request->query('group_id');

        if ($groupId && $groupId !== 'all') {
            $query->where('group_id', $groupId);
        }

        $balanceFilter = $request->query('balance', 'all');
        if (! in_array($balanceFilter, ['all', 'debt', 'credit'], true)) {
            $balanceFilter = 'all';
        }
        if ($balanceFilter !== 'all') {
            $query->whereIn('subject_id', $this->balanceSubjectIds($balanceFilter));
            $query->reorder('balance', $balanceFilter === 'debt' ? 'asc' : 'desc');
        }

        $balanceSum = (float) Transaction::query()
            ->whereIn('subject_id', (clone $query)->reorder()->whereNotNull('subject_id')->select('subject_id'))
            ->sum('value');

        $customers = $query->paginate(30)->appends($request->query());

        $groups = CustomerGroup::select('id', 'name')->orderBy('name')->get();

        return view('customers.index', compact('customers', 'groups', 'groupId', 'balanceFilter', 'balanceSum'));
    }

    private function balanceSubjectIds(string $balanceFilter)
    {
        $customerSubjectIds = Customer::customers()->whereNotNull('subject_id')->pluck('subject_id');
        $comparison = $balanceFilter === 'credit' ? 'SUM(value) > 0' : 'SUM(value) < 0';

        return Transaction::query()
            ->whereIn('subject_id', $customerSubjectIds)
            ->groupBy('subject_id')
            ->havingRaw($comparison)
            ->pluck('subject_id');
    }

    public function create()
    {
        $groups = CustomerGroup::select('id', 'name')->get();

        return view('customers.create', compact('groups'));
    }

    public function store(StoreCustomerRequest $request)
    {
        $validatedData = $request->validated();

        $customer = $this->service->create($validatedData);

        $message = $customer->subject && $customer->subject->name !== $customer->name
            ? __('Customer created successfully and customer ":customer" was linked to subject ":subject" successfully.', [
                'customer' => $customer->name,
                'subject' => $customer->subject->name,
            ])
            : __('Customer created successfully.');

        return redirect()->route('customers.index')->with('success', $message);
    }

    public function edit(Customer $customer)
    {
        abort_unless($customer->is_customer, 404);
        $groups = CustomerGroup::select('id', 'name')->get();

        return view('customers.edit', compact('customer', 'groups'));
    }

    public function update(StoreCustomerRequest $request, Customer $customer)
    {
        abort_unless($customer->is_customer, 404);
        $validatedData = $request->validated();

        $this->service->update($customer, $validatedData);

        return redirect()->route('customers.index')->with('success', __('Customer updated successfully.'));
    }

    public function destroy(Customer $customer)
    {
        abort_unless($customer->is_customer, 404);
        try {
            if ($customer->subject?->transactions()->exists()) {
                throw new \Exception(__('Cannot delete customer with transaction.'));
            }
            $this->service->delete($customer);

            return redirect()->route('customers.index')->with('success', __('Customer deleted successfully.'));
        } catch (\Exception $e) {
            return redirect()->route('customers.index')->with('error', $e->getMessage());
        }
    }

    public function show(Customer $customer)
    {
        abort_unless($customer->is_customer, 404);
        $customer->load(['group', 'subject', 'comments.commentBy']);
        $subjectBalance = $customer->subject
            ? SubjectService::sumSubject($customer->subject->id)
            : 0;

        // Gold deals are not legacy invoices: show their count separately so
        // a successful gold sale does not misleadingly look like zero activity.
        $goldSaleCount = auth()->user()->can('gold.sales.*')
            ? GoldDeal::query()->where('company_id', getActiveLegacyCompany())
                ->where('fiscal_year_id', getActiveFiscalYear())
                ->where('customer_id', $customer->id)
                ->where('type', 'sale')->where('status', 'posted')->count()
            : null;

        $orders = Invoice::query()
            ->where('customer_id', $customer->id)
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'orders_page')
            ->withQueryString();

        $cheques = Cheque::query()
            ->with(['customer', 'endorsedTo', 'bankAccount.bank'])
            ->where(function ($query) use ($customer) {
                $query->where('customer_id', $customer->id)
                    ->orWhere('endorsed_to_id', $customer->id);
            })
            ->orderBy('due_date')
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'cheques_page')
            ->withQueryString();

        $followups = GoldCrmFollowup::where('company_id', getActiveLegacyCompany())
            ->where('customer_id', $customer->id)
            ->orderByDesc('recurs_annually')
            ->orderBy('event_month')
            ->orderBy('event_day')
            ->orderBy('due_date')
            ->get();

        return view('customers.show', compact('customer', 'orders', 'cheques', 'subjectBalance', 'goldSaleCount', 'followups'));
    }

    public function export(ReportExportService $reportExportService): StreamedResponse
    {
        return $reportExportService->downloadResponse('customers_csv', []);
    }

    public function importForm(): View
    {
        return view('customers.import');
    }

    public function import(ImportCustomerRequest $request, CustomerImportService $importService): RedirectResponse
    {
        try {
            $result = $importService->import($request->file('file'), getActiveLegacyCompany());
        } catch (ValidationException $e) {
            return redirect()->route('customers.import')->with('error', $e->getMessage());
        }

        return redirect()->route('customers.index')->with('success', __('Import complete: :imported customers imported, :updated updated, :groups groups created.', [
            'imported' => $result['imported'],
            'updated' => $result['updated'],
            'groups' => $result['groups_created'],
        ]));
    }
}
