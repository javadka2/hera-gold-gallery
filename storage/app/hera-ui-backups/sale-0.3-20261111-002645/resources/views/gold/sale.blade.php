<x-gold-layout title="پیش‌فاکتور فروش طلا">
    <main dir="rtl" class="mx-auto mt-6 max-w-2xl space-y-5 p-4">
        <h1 class="text-2xl font-bold">فروش قطعه {{ $piece->sku }}</h1>
        <p>{{ $piece->name }} — وزن خالص: {{ $piece->net_gold_weight_g }} گرم — عیار: {{ $piece->fineness_per_mille }}</p>
        <div class="alert alert-warning text-sm">فروش در این نسخه فقط نسیه است. ثبت نهایی، مشتری را بدهکار می‌کند؛ دریافت کارت/نقد ثبت نمی‌شود. اجرت، سود و حق‌العمل باید مبالغ توافق‌شده و جداگانه به ریال باشند.</div>
        @if ($errors->any()) <div class="alert alert-error"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <form method="post" action="{{ route('gold.sales.quote', $piece->id) }}" class="space-y-3 rounded-xl border border-base-300 p-5">
            @csrf
            <label class="form-control"><span class="label-text">مشتری</span><select name="customer_id" class="select select-bordered w-full" required><option value="">انتخاب کنید</option>@foreach($customers as $customer)<option value="{{ $customer->id }}" @selected(($input['customer_id'] ?? old('customer_id'))==$customer->id)>{{ $customer->name }}</option>@endforeach</select></label>
            @foreach (['making_fee_rial' => 'اجرت ساخت (ریال)', 'seller_profit_rial' => 'سود فروشنده (ریال)', 'commission_rial' => 'حق‌العمل (ریال)'] as $key => $caption)
                <label class="form-control"><span class="label-text">{{ $caption }}</span><input name="{{ $key }}" class="input input-bordered w-full" dir="ltr" value="{{ $input[$key] ?? old($key, '0') }}" required></label>
            @endforeach
            <button class="btn btn-outline" type="submit">محاسبه پیش‌فاکتور (بدون ثبت)</button>
        </form>
        @if ($quote)
        <section class="rounded-xl border border-primary p-5 space-y-3">
            <h2 class="text-xl font-bold">نتیجه محاسبه</h2>
            <table class="table"><tbody>
                @foreach(['rate_per_gram_750_rial'=>'نرخ هر گرم ۷۵۰','metal_base_rial'=>'ارزش اصل فلز (معاف)','making_fee_rial'=>'اجرت','seller_profit_rial'=>'سود','commission_rial'=>'حق‌العمل','taxable_base_rial'=>'مبنای مالیات','tax_percent'=>'نرخ مالیات (درصد)','vat_rial'=>'مالیات','total_rial'=>'مجموع قابل پرداخت'] as $key=>$caption)
                    <tr><th>{{ $caption }}</th><td dir="ltr">{{ $quote[$key] }}</td></tr>
                @endforeach
            </tbody></table>
            <form method="post" action="{{ route('gold.sales.store', $piece->id) }}">
                @csrf
                <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                <input type="hidden" name="rate_snapshot_id" value="{{ $quote['rate_snapshot_id'] }}">
                <input type="hidden" name="tax_policy_id" value="{{ $quote['tax_policy_id'] }}">
                <input type="hidden" name="expected_total_rial" value="{{ $quote['total_rial'] }}">
                @foreach ($input as $key => $value) <input type="hidden" name="{{ $key }}" value="{{ $value }}"> @endforeach
                <p class="mb-3 text-sm opacity-75">هنگام تأیید، نرخ و قانون مالیاتی مجدداً از سرور بررسی می‌شود. اگر در فاصله تغییر کرده، ابتدا پیش‌فاکتور جدید بگیرید.</p>
                <button class="btn btn-primary" type="submit">تأیید فروش نسیه و ثبت سند قطعی</button>
            </form>
        </section>
        @endif
    </main>
</x-gold-layout>
