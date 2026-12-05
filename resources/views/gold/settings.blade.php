@php
    $rateToman = $rate ? \App\Domain\Gold\Exact::rialToToman((string) $rate->rate_per_gram_750_rial) : null;
@endphp
<x-gold-layout title="تنظیمات طلای گالری">
    <main dir="rtl" class="mx-auto mt-6 max-w-4xl p-4 space-y-5">
        <h1 class="text-2xl font-bold">تنظیمات تخصصی گالری</h1>
        <x-show-message-bags />
        @if ($errors->any())<div class="alert alert-error"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

        <section class="rounded-xl border border-base-300 p-4 space-y-3">
            <h2 class="text-lg font-bold">قیمت روز هر گرم طلای ۱۸ عیار</h2>
            <p class="text-sm opacity-70">قیمت را به تومان وارد کنید. سیستم برای ثبت‌های حسابداری آن را به ریال تبدیل می‌کند.</p>
            <p class="text-sm">آخرین قیمت ثبت‌شده: <strong>{{ $rateToman ? number_format((int) $rateToman) . ' تومان' : 'ثبت نشده' }}</strong></p>
            <form method="post" action="{{ route('gold.settings.rate') }}" class="grid gap-3 md:grid-cols-3">@csrf
                <input class="input input-bordered" name="rate_per_gram_750_toman" inputmode="numeric" dir="ltr" placeholder="مثلاً ۱۲۵۰۰۰۰۰ تومان" required>
                <input class="input input-bordered" name="source_reference" placeholder="توضیح نرخ (اختیاری)">
                <button class="btn btn-primary" type="submit">ثبت قیمت جدید</button>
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
            @if (!empty($invalidAccountMappings))
                <div class="alert alert-warning">
                    حساب‌های ذخیره‌شده برای {{ implode('، ', $invalidAccountMappings) }} در گروه مجاز این بخش نیستند.
                    هیچ حسابی حذف نشده است؛ لطفاً حساب صحیح را از فهرست مربوط انتخاب و ذخیره کنید.
                </div>
            @endif
            <form method="post" action="{{ route('gold.settings.accounts') }}" class="grid gap-3 md:grid-cols-2">@csrf
                @foreach([
                    'sales_subject_id' => ['caption' => 'حساب درآمد فروش', 'subjects' => $salesSubjects],
                    'inventory_subject_id' => ['caption' => 'حساب موجودی کالا', 'subjects' => $inventorySubjects],
                    'cogs_subject_id' => ['caption' => 'حساب بهای تمام‌شده', 'subjects' => $cogsSubjects],
                    'vat_subject_id' => ['caption' => 'حساب مالیات پرداختنی', 'subjects' => $vatSubjects],
                ] as $key => $field)
                    <label class="form-control">
                        <span class="label-text">{{ $field['caption'] }}</span>
                        <select class="select select-bordered" name="{{ $key }}" required>
                            <option value="">انتخاب حساب</option>
                            @foreach($field['subjects'] as $subject)
                                <option value="{{ $subject->id }}" @selected($accounts?->$key == $subject->id)>{{ $subject->code }} — {{ $subject->name }}</option>
                            @endforeach
                        </select>
                    </label>
                @endforeach
                <button class="btn btn-primary md:col-span-2" type="submit">ذخیره حساب‌های گالری</button>
            </form>
        </section>
        <a href="{{ route('gold.pieces.index') }}" class="btn btn-outline">بازگشت</a>
    </main>
</x-gold-layout>
