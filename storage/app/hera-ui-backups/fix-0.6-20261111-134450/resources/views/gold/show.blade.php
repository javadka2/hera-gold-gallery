@php
    $rial = static fn ($value) => preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', (string) $value);
    $labels = [
        'rate_per_gram_750_rial' => 'نرخ هر گرم طلای ۷۵۰',
        'metal_base_rial' => 'ارزش اصل فلز',
        'making_fee_rial' => 'اجرت ساخت',
        'seller_profit_rial' => 'سود فروشنده',
        'commission_rial' => 'حق‌العمل',
        'taxable_base_rial' => 'مبنای مالیات',
        'vat_rial' => 'مالیات',
        'total_rial' => 'مبلغ فروش نسیه',
    ];
@endphp
<x-gold-layout title="جزئیات فروش قطعی | HERA">
    <div class="hera-page hera-sale-receipt" dir="rtl">
        <div class="hera-page-header">
            <div>
                <span class="hera-eyebrow">گالری / فروش / سند ثبت‌شده</span>
                <h1 class="hera-page-title">فروش نسیه شماره {{ $deal->id }}</h1>
                <p class="hera-page-subtitle">مشتری: {{ $buyerName ?? 'نامشخص' }} · شماره سند حسابداری: {{ $deal->document_id ?: 'نامشخص' }} · وضعیت: {{ $deal->status === 'posted' ? 'قطعی' : $deal->status }}</p>
            </div>
            <a class="hera-btn" href="{{ route('gold.pieces.index') }}">بازگشت به پیشخوان</a>
        </div>
        <div class="hera-note" role="status">
            <strong>سند ثبت شده است.</strong> قطعه از موجودی قابل فروش خارج شده و بدهی ریالی مشتری ثبت شده است.
            دریافت وجه و ارسال به سامانه مودیان در این نسخه انجام نشده‌اند.
        </div>
        <div class="hera-sale-layout">
            <section class="hera-panel hera-panel-pad">
                <div class="hera-panel-heading"><div><h2>قطعات معامله</h2><p>اطلاعات ثبت‌شده در زمان قطعی‌شدن فروش</p></div></div>
                @foreach($deal->lines as $line)
                    <div class="hera-sale-piece-name">
                        <strong>{{ $line->piece_snapshot['name'] ?? 'قطعه طلا' }}</strong>
                        <span dir="ltr">{{ $line->piece_snapshot['sku'] ?? '—' }}</span>
                    </div>
                    <dl class="hera-sale-facts">
                        <div><dt>وزن خالص</dt><dd dir="ltr">{{ number_format((float) ($line->piece_snapshot['net_gold_weight_g'] ?? 0), 3) }} <small>گرم</small></dd></div>
                        <div><dt>عیار</dt><dd dir="ltr">{{ $line->piece_snapshot['fineness_per_mille'] ?? '—' }}</dd></div>
                        <div><dt>وضعیت</dt><dd>فروخته‌شده</dd></div>
                    </dl>
                    @if(! $loop->last)<div class="hera-divider"></div>@endif
                @endforeach
            </section>
            <aside class="hera-panel hera-panel-pad">
                <div class="hera-panel-heading"><div><h2>خلاصه محاسبات</h2><p>مقادیر ذخیره‌شده در زمان معامله</p></div></div>
                @foreach($deal->lines as $line)
                    <dl class="hera-sale-breakdown">
                        @foreach($labels as $key => $caption)
                            @if(isset($line->pricing_snapshot[$key]))
                                <div><dt>{{ $caption }}</dt><dd dir="ltr">{{ $rial($line->pricing_snapshot[$key]) }} <small>ریال</small></dd></div>
                            @endif
                        @endforeach
                        @if(isset($line->pricing_snapshot['tax_percent']))
                            <div><dt>درصد مالیات</dt><dd dir="ltr">{{ $line->pricing_snapshot['tax_percent'] }}٪</dd></div>
                        @endif
                    </dl>
                @endforeach
                <div class="hera-sale-total"><span>مجموع معامله نسیه</span><strong dir="ltr">{{ $rial($deal->total_rial) }} <small>ریال</small></strong></div>
                <p class="hera-sale-receipt-meta">این صفحه رسید داخلی آزمایشی است و جایگزین صورتحساب رسمی یا سند پرداخت نیست.</p>
            </aside>
        </div>
    </div>
</x-gold-layout>
