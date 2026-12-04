<x-gold-layout title="پیگیری مشتریان گالری">
    <main dir="rtl" class="mx-auto mt-6 max-w-4xl p-4 space-y-4">
        <h1 class="text-2xl font-bold">پیگیری مشتریان</h1>
        <x-show-message-bags />
        @if ($errors->any()) <div class="alert alert-error"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <form method="post" action="{{ route('gold.followups.store') }}" class="grid gap-3 rounded-xl border border-base-300 p-4 md:grid-cols-2">@csrf
            <select name="customer_id" class="select select-bordered" required><option value="">مشتری</option>@foreach($customers as $customer)<option value="{{ $customer->id }}">{{ $customer->name }}</option>@endforeach</select>
            <input name="title" class="input input-bordered" placeholder="عنوان پیگیری" required>
            <input type="date" name="due_date" class="input input-bordered" required>
            <input name="note" class="input input-bordered" placeholder="یادداشت اختیاری">
            <button class="btn btn-primary" type="submit">ثبت پیگیری</button>
        </form>
        <div class="overflow-x-auto rounded-xl border border-base-300 p-3"><table class="table table-zebra">
            <thead><tr><th>مشتری</th><th>موضوع</th><th>تاریخ</th><th>وضعیت</th><th>عملیات</th></tr></thead>
            @foreach($followups as $f)
                <tr><td>{{ $customers->firstWhere('id', $f->customer_id)?->name ?? 'مشتری از سال دیگر' }}</td><td>{{ $f->title }}</td><td>{{ $f->due_date->format('Y-m-d') }}</td><td>{{ $f->status === 'open' ? 'باز' : 'انجام‌شده' }}</td>
                <td>@if($f->status === 'open')<form method="post" action="{{ route('gold.followups.complete', $f->id) }}">@csrf<button type="submit" class="btn btn-xs">انجام شد</button></form>@endif</td></tr>
            @endforeach
        </table></div>
    </main>
</x-gold-layout>
