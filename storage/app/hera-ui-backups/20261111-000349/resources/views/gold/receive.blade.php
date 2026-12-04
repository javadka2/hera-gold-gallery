<x-app-layout title="ورود کالای طلا">
    <main dir="rtl" class="mx-auto mt-6 max-w-2xl space-y-5 p-4">
        <h1 class="text-2xl font-bold">خرید نسیه قطعه از تأمین‌کننده</h1>
        <div class="alert alert-warning text-sm">این عملیات به بهای خرید قطعه، موجودی را بدهکار و حساب تأمین‌کننده را بستانکار می‌کند. برای موجودی اول دوره یا خرید نقدی از آن استفاده نکنید.</div>
        @if ($errors->any()) <div class="alert alert-error"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <form method="post" action="{{ route('gold.pieces.store') }}" class="space-y-3 rounded-xl border border-base-300 p-5">
            @csrf
            <label class="form-control"><span class="label-text">شناسه قطعه (یکتا)</span><input class="input input-bordered w-full" name="sku" value="{{ old('sku') }}" required></label>
            <label class="form-control"><span class="label-text">نام کالا</span><input class="input input-bordered w-full" name="name" value="{{ old('name') }}" required></label>
            <label class="form-control"><span class="label-text">تأمین‌کننده (حساب ثبت‌شده)</span><select class="select select-bordered w-full" name="supplier_customer_id" required><option value="">انتخاب کنید</option>@foreach($customers as $customer)<option value="{{ $customer->id }}" @selected(old('supplier_customer_id')==$customer->id)>{{ $customer->name }}</option>@endforeach</select></label>
            <div class="grid grid-cols-2 gap-3">
                <label class="form-control"><span class="label-text">وزن ناخالص (گرم)</span><input class="input input-bordered" dir="ltr" name="gross_weight_g" value="{{ old('gross_weight_g') }}" placeholder="1.235" required></label>
                <label class="form-control"><span class="label-text">وزن خالص (گرم)</span><input class="input input-bordered" dir="ltr" name="net_gold_weight_g" value="{{ old('net_gold_weight_g') }}" required></label>
                <label class="form-control"><span class="label-text">عیار (در هزار)</span><input class="input input-bordered" dir="ltr" name="fineness_per_mille" value="{{ old('fineness_per_mille', '750') }}" required></label>
                <label class="form-control"><span class="label-text">بهای خرید واقعی (ریال)</span><input class="input input-bordered" dir="ltr" name="acquisition_cost_rial" value="{{ old('acquisition_cost_rial') }}" required></label>
                <label class="form-control col-span-2"><span class="label-text">محل نگهداری</span><input class="input input-bordered" name="location" value="{{ old('location', 'ویترین') }}"></label>
            </div>
            <p class="text-xs opacity-70">فعلاً قطعات سنگ‌دار پشتیبانی نمی‌شوند. همه ارقام عدد انگلیسی و مبالغ ریال هستند.</p>
            <button class="btn btn-primary" type="submit">ثبت قطعه و سند حسابداری</button>
            <a class="btn btn-ghost" href="{{ route('gold.pieces.index') }}">بازگشت</a>
        </form>
    </main>
</x-app-layout>
