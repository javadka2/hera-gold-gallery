@php
    $toman = static fn ($value) => number_format((int) \App\Domain\Gold\Exact::rialToToman((string) $value));
@endphp
<x-gold-layout title="جزئیات فروش قطعی | HERA">
    <div class="hera-page hera-sale-receipt" dir="rtl">
        <div class="hera-page-header">
            <div><span class="hera-eyebrow">گالری / فروش / سند ثبت‌شده</span><h1 class="hera-page-title">فروش نسیه شماره {{ $deal->id }}</h1><p class="hera-page-subtitle">مشتری: {{ $buyerName ?? 'نامشخص' }} · شماره سند حسابداری: {{ $deal->document_id ?: 'نامشخص' }} · وضعیت: {{ $deal->status === 'posted' ? 'قطعی' : $deal->status }}</p></div>
            <div class="hera-form-actions">
                @can('documents.show')@if($deal->document_id)<a class="hera-btn" href="{{ route('documents.show', $deal->document_id) }}">مشاهده سند حسابداری #{{ $deal->document_id }}</a>@endif @endcan
                @can('customers.show')<a class="hera-btn" href="{{ route('customers.show', $deal->customer_id) }}">مانده حساب خریدار</a>@endcan
                <a class="hera-btn" href="{{ route('gold.pieces.index') }}">بازگشت به انبار</a>
            </div>
        </div>
        <div class="hera-note"><strong>سند ثبت شده است.</strong> قطعه از موجودی قابل فروش خارج و بدهی ریالی مشتری ثبت شده است. دریافت وجه در این مرحله انجام نشده است.</div>

        <div class="hera-sale-layout">
            <section class="hera-panel hera-panel-pad">
                <div class="hera-panel-heading"><div><h2>قطعه فروخته‌شده</h2><p>اطلاعات قیمت‌گذاری ثبت‌شده در زمان فروش</p></div></div>
                @foreach($deal->lines as $line)
                    @php $price = $line->pricing_snapshot ?? []; $piece = $line->piece_snapshot ?? []; $displayKarat = $price['karat'] ?? (isset($piece['fineness_per_mille']) ? \App\Domain\Gold\Exact::finenessToKarat((string) $piece['fineness_per_mille']) : '—'); @endphp
                    <div class="hera-sale-piece-name"><strong>{{ $piece['name'] ?? 'قطعه طلا' }}</strong><span dir="ltr">{{ $piece['sku'] ?? '—' }}</span></div>
                    <dl class="hera-sale-facts">
                        <div><dt>دسته‌بندی</dt><dd>{{ $piece['category_name'] ?? 'سایر' }}</dd></div>
                        <div><dt>وزن فاکتور</dt><dd dir="ltr">{{ $price['net_weight_g'] ?? $piece['net_gold_weight_g'] ?? '—' }} <small>گرم</small></dd></div>
                        <div><dt>عیار فاکتور</dt><dd dir="ltr">{{ $displayKarat }}</dd></div>
                        <div><dt>اجرت</dt><dd dir="ltr">{{ $price['making_fee_percent'] ?? '—' }}٪</dd></div>
                        <div><dt>سود</dt><dd dir="ltr">{{ $price['seller_profit_percent'] ?? '—' }}٪</dd></div>
                        <div><dt>وضعیت موجودی</dt><dd>فروخته‌شده</dd></div>
                    </dl>
                    <p class="hera-sale-receipt-meta">وزن و عیار ثبت‌شده در انبار برای سوابق قطعه حفظ شده‌اند؛ مقادیر بالا مبنای همین فاکتور هستند.</p>
                    @if(! $loop->last)<div class="hera-divider"></div>@endif
                @endforeach
            </section>

            <aside class="hera-panel hera-panel-pad">
                <div class="hera-panel-heading"><div><h2>خلاصه محاسبات</h2><p>تمام مبالغ به تومان</p></div></div>
                @foreach($deal->lines as $line)
                    @php $price = $line->pricing_snapshot ?? []; @endphp
                    <dl class="hera-sale-breakdown">
                        <div><dt>قیمت هر گرم طلای ۱۸ عیار</dt><dd dir="ltr">{{ $toman($price['rate_per_gram_750_rial'] ?? 0) }} <small>تومان</small></dd></div>
                        <div><dt>ارزش طلای خام</dt><dd dir="ltr">{{ $toman($price['metal_base_rial'] ?? 0) }} <small>تومان</small></dd></div>
                        <div><dt>اجرت ساخت ({{ $price['making_fee_percent'] ?? '—' }}٪)</dt><dd dir="ltr">{{ $toman($price['making_fee_rial'] ?? 0) }} <small>تومان</small></dd></div>
                        <div><dt>سود فروشنده ({{ $price['seller_profit_percent'] ?? '—' }}٪)</dt><dd dir="ltr">{{ $toman($price['seller_profit_rial'] ?? 0) }} <small>تومان</small></dd></div>
                        <div><dt>مبنای مالیات</dt><dd dir="ltr">{{ $toman($price['taxable_base_rial'] ?? 0) }} <small>تومان</small></dd></div>
                        <div><dt>مالیات ({{ $price['tax_percent'] ?? '—' }}٪)</dt><dd dir="ltr">{{ $toman($price['vat_rial'] ?? 0) }} <small>تومان</small></dd></div>
                        @if((int) ($price['rounding_adjustment_rial'] ?? 0) !== 0)<div><dt>تعدیل گرد کردن</dt><dd dir="ltr">{{ $toman($price['rounding_adjustment_rial']) }} <small>تومان</small></dd></div>@endif
                    </dl>
                @endforeach
                <div class="hera-sale-total"><span>مجموع معامله نسیه</span><strong dir="ltr">{{ $toman($deal->total_rial) }} <small>تومان</small></strong></div>
                <p class="hera-sale-receipt-meta">این صفحه رسید داخلی است و جایگزین صورتحساب رسمی یا سند پرداخت نیست.</p>
            </aside>
        </div>
    </div>
</x-gold-layout>
