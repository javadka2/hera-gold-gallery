<x-gold-layout title="رزرو قطعه طلا">
    <main dir="rtl" class="mx-auto mt-6 max-w-xl space-y-4 p-4">
        <h1 class="text-2xl font-bold">رزرو قطعه {{ $piece->sku }}</h1>
        <p>{{ $piece->name }} — {{ $piece->net_gold_weight_g }} گرم</p>
        @if ($errors->any()) <div class="alert alert-error"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <form method="post" action="{{ route('gold.pieces.reserve-store', $piece->id) }}" class="space-y-3 rounded-xl border border-base-300 p-4">
            @csrf
            <label class="form-control"><span class="label-text">مشتری رزروکننده</span><select name="customer_id" class="select select-bordered w-full" required><option value="">انتخاب</option>@foreach($customers as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></label>
            <label class="form-control"><span class="label-text">زمان رزرو به دقیقه (۵ تا ۱۲۰)</span><input class="input input-bordered w-full" type="number" name="minutes" min="5" max="120" value="30" required></label>
            <button type="submit" class="btn btn-primary">ثبت رزرو</button>
            <a href="{{ route('gold.pieces.index') }}" class="btn btn-ghost">بازگشت</a>
        </form>
    </main>
</x-gold-layout>
