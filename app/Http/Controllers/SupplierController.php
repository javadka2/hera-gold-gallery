<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCustomerRequest;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Services\CustomerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function __construct(private readonly CustomerService $service) {}

    public function index(Request $request): View
    {
        $suppliers = Customer::suppliers()
            ->with(['group', 'subject'])
            ->when($request->filled('name'), fn ($query) => $query->where('name', 'like', '%'.$request->input('name').'%'))
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        return view('suppliers.index', compact('suppliers'));
    }

    public function create(): View
    {
        $groups = CustomerGroup::select('id', 'name')->orderBy('name')->get();
        $customer = null;

        return view('suppliers.create', compact('groups', 'customer'));
    }

    public function store(StoreCustomerRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_customer'] = false;
        $data['is_supplier'] = true;
        $this->service->create($data);

        return redirect()->route('suppliers.index')->with('success', 'تأمین‌کننده با موفقیت ثبت شد.');
    }

    public function edit(Customer $supplier): View
    {
        abort_unless($supplier->is_supplier, 404);
        $groups = CustomerGroup::select('id', 'name')->orderBy('name')->get();
        $customer = $supplier;

        return view('suppliers.edit', compact('supplier', 'customer', 'groups'));
    }

    public function update(StoreCustomerRequest $request, Customer $supplier): RedirectResponse
    {
        abort_unless($supplier->is_supplier, 404);
        $data = $request->validated();
        $data['is_supplier'] = true;
        $this->service->update($supplier, $data);

        return redirect()->route('suppliers.index')->with('success', 'اطلاعات تأمین‌کننده به‌روزرسانی شد.');
    }
}
