<x-app-layout title="تأمین‌کنندگان">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <h1 class="text-xl font-bold">تأمین‌کنندگان</h1>
        <a href="{{ route('suppliers.create') }}" class="btn btn-primary">ثبت تأمین‌کننده جدید</a>
    </div>
    <x-show-message-bags />
    <form method="get" class="mb-4 flex gap-2">
        <input name="name" value="{{ request('name') }}" class="input input-bordered w-full max-w-sm" placeholder="جست‌وجوی نام تأمین‌کننده">
        <button class="btn btn-outline" type="submit">جست‌وجو</button>
    </form>
    <div class="card bg-base-100 shadow">
        <div class="card-body overflow-x-auto p-0">
            <table class="table">
                <thead><tr><th>نام تأمین‌کننده</th><th>گروه حساب</th><th>موبایل</th><th>کد حساب</th><th>عملیات</th></tr></thead>
                <tbody>
                    @forelse($suppliers as $supplier)
                        <tr>
                            <td class="font-semibold">{{ $supplier->name }}</td>
                            <td>{{ $supplier->group?->name ?? '—' }}</td>
                            <td dir="ltr">{{ $supplier->mobile ?: ($supplier->phone ?: '—') }}</td>
                            <td>{{ $supplier->subject?->formattedCode() ?? '—' }}</td>
                            <td><a href="{{ route('suppliers.edit', $supplier) }}" class="btn btn-sm btn-outline">ویرایش</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 text-center text-base-content/60">هنوز تأمین‌کننده‌ای ثبت نشده است.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-4">{{ $suppliers->links() }}</div>
        </div>
    </div>
</x-app-layout>
