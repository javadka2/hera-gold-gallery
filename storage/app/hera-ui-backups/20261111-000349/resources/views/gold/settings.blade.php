<x-app-layout title="تنظیمات طلای گالری">
    <main dir="rtl" class="mx-auto mt-6 max-w-4xl p-4 space-y-5">
        <h1 class="text-2xl font-bold">تنظیمات تخصصی گالری</h1>
        <div class="alert alert-warning text-sm">تمام مقادیر آزمایشی را با حسابدار گالری تأیید کنید. ثبت نرخ و قانون مالیات یک ثبت نسخه‌دار است و روی اسناد قبلی اثر نمی‌گذارد.</div>
        <x-show-message-bags />
        @if ($errors->any()) <div class="alert alert-error"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <section class="rounded-xl border border-base-300 p-4 space-y-3">
            <h2 class="text-lg font-bold">نرخ روز طلا — آخرین نرخ: {{ $rate?->rate_per_gram_750_rial ?? 'تنظیم نشده' }} ریال</h2>
            <form method="post" action="{{ route('gold.settings.rate') }}" class="grid gap-3 md:grid-cols-3">@csrf
                <input class="input input-bordered" name="rate_per_gram_750_rial" placeholder="نرخ هر گرم ۷۵۰ به ریال" required>
                <input class="input input-bordered" name="source_reference" placeholder="منبع و زمان نرخ" required>
                <button class="btn btn-primary" type="submit">ثبت نرخ جدید</button>
            </form>
        </section>
        <section class="rounded-xl border border-base-300 p-4 space-y-3">
            <h2 class="text-lg font-bold">قانون مالیاتی — آخرین نرخ: {{ $policy?->vat_percent ?? 'تنظیم نشده' }}٪</h2>
            <form method="post" action="{{ route('gold.settings.tax') }}" class="grid gap-3 md:grid-cols-4">@csrf
                <input type="date" class="input input-bordered" name="effective_from" value="{{ date('Y-m-d') }}" required>
                <input class="input input-bordered" name="vat_percent" placeholder="درصد مالیات" required>
                <input class="input input-bordered" name="source_reference" placeholder="شماره قانون/بخشنامه رسمی" required>
                <button class="btn btn-primary" type="submit">ثبت نسخه قانون</button>
            </form>
        </section>
        <section class="rounded-xl border border-base-300 p-4 space-y-3">
            <h2 class="text-lg font-bold">نگاشت چهار حساب دفتر کل در سال مالی فعلی</h2>
            <form method="post" action="{{ route('gold.settings.accounts') }}" class="grid gap-3 md:grid-cols-2">@csrf
                @foreach(['sales_subject_id'=>'حساب درآمد فروش','inventory_subject_id'=>'حساب موجودی کالا','cogs_subject_id'=>'حساب بهای تمام‌شده','vat_subject_id'=>'حساب مالیات پرداختنی'] as $key => $caption)
                    <label class="form-control"><span class="label-text">{{ $caption }}</span><select class="select select-bordered" name="{{ $key }}" required><option value="">انتخاب حساب</option>
                    @foreach($subjects as $subject)<option value="{{ $subject->id }}" @selected($accounts?->$key == $subject->id)>{{ $subject->code }} — {{ $subject->name }}</option>@endforeach
                    </select></label>
                @endforeach
                <button class="btn btn-primary md:col-span-2" type="submit">ذخیره حساب‌های گالری</button>
            </form>
        </section>
        <a href="{{ route('gold.pieces.index') }}" class="btn btn-outline">بازگشت</a>
    </main>
</x-app-layout>
