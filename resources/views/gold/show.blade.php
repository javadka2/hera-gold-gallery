@php
    $toman = static fn ($value) => number_format((int) \App\Domain\Gold\Exact::rialToToman((string) $value));
    $remainingToman = \App\Domain\Gold\Exact::rialToToman((string) $remainingAmountRial);
    $paidToman = \App\Domain\Gold\Exact::rialToToman((string) $paidAmountRial);
@endphp
<x-gold-layout title="جزئیات فروش قطعی | HERA">
    <div class="hera-page hera-sale-receipt" dir="rtl">
        <div class="hera-page-header">
            <div><span class="hera-eyebrow">گالری / فروش / سند ثبت‌شده</span><h1 class="hera-page-title">فروش قطعی شماره {{ $deal->id }}</h1><p class="hera-page-subtitle">مشتری: {{ $buyerName ?? 'نامشخص' }} · شماره سند حسابداری: {{ $deal->document_id ?: 'نامشخص' }} · وضعیت: {{ $deal->status === 'posted' ? 'قطعی' : $deal->status }}</p></div>
            <div class="hera-form-actions">
                @can('documents.show')@if($deal->document_id)<a class="hera-btn" href="{{ route('documents.show', $deal->document_id) }}">مشاهده سند حسابداری #{{ $deal->document_id }}</a>@endif @endcan
                @can('customers.show')<a class="hera-btn" href="{{ route('customers.show', $deal->customer_id) }}">مانده حساب خریدار</a>@endcan
                <a class="hera-btn" href="{{ route('gold.pieces.index') }}">بازگشت به انبار</a>
            </div>
        </div>
        <x-show-message-bags />
        @if($errors->any())
            <div class="hera-errors" role="alert"><strong>بررسی اطلاعات لازم است:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        @if((string) $remainingAmountRial === '0')
            <div class="hera-note"><strong>تسویه کامل انجام شده است.</strong> فروش و دریافت‌های مرتبط با آن ثبت شده‌اند و مانده بدهی این معامله صفر است.</div>
        @else
            <div class="hera-note"><strong>فروش قطعی ثبت شده است.</strong> مانده بدهی مشتری {{ number_format((int) $remainingToman) }} تومان است و می‌توانید دریافت بعدی را از همین صفحه ثبت کنید.</div>
        @endif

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
                <div class="hera-sale-total"><span>مجموع معامله</span><strong dir="ltr">{{ $toman($deal->total_rial) }} <small>تومان</small></strong></div>
                <p class="hera-sale-receipt-meta">این صفحه رسید داخلی است و جایگزین صورتحساب رسمی یا سند پرداخت نیست.</p>
            </aside>
        </div>

        <section class="hera-panel hera-panel-pad mt-4">
            <div class="hera-panel-heading"><div><h2>وضعیت تسویه و سوابق دریافت</h2><p>مبالغ به تومان؛ چک‌های برگشتی به مشتری در مانده بدهی محاسبه نمی‌شوند.</p></div></div>
            <dl class="hera-sale-facts">
                <div><dt>مبلغ کل فروش</dt><dd dir="ltr">{{ number_format((int) $toman($deal->total_rial)) }} <small>تومان</small></dd></div>
                <div><dt>مجموع دریافت مؤثر</dt><dd dir="ltr">{{ number_format((int) $paidToman) }} <small>تومان</small></dd></div>
                <div><dt>مانده بدهی</dt><dd dir="ltr">{{ number_format((int) $remainingToman) }} <small>تومان</small></dd></div>
            </dl>
            @if($deal->payments->isNotEmpty())
                <div class="hera-divider"></div>
                @foreach($deal->payments->sortBy('id') as $payment)
                    <div class="hera-sale-piece-name">
                        <div>
                            <strong>{{ $payment->cheque ? 'چک دریافتی' : 'دریافت نقدی / بانکی' }}</strong>
                            <span>{{ $payment->date ? convertToJalali($payment->date, true) : '—' }}</span>
                        </div>
                        <strong dir="ltr">{{ number_format((int) $toman((string) (int) $payment->amount)) }} <small>تومان</small></strong>
                    </div>
                    <p class="hera-sale-receipt-meta">
                        @if($payment->cheque)
                            شناسه صیاد: <span dir="ltr">{{ $payment->cheque->sayad_number }}</span>
                            · وضعیت چک: {{ $payment->cheque->status->label() }}
                            · سررسید: {{ convertToJalali($payment->cheque->due_date, true) }}
                        @else
                            حساب دریافت: {{ $payment->settlementSubjectRelation?->name ?? 'حساب ثبت‌شده' }}
                        @endif
                        @if($payment->reference_number) · مرجع: <span dir="ltr">{{ $payment->reference_number }}</span>@endif
                    </p>
                    @if(! $loop->last)<div class="hera-divider"></div>@endif
                @endforeach
            @else
                <p class="hera-sale-receipt-meta">هنوز دریافتی برای این معامله ثبت نشده است.</p>
            @endif
        </section>

        @if((string) $remainingAmountRial !== '0')
            <div class="hera-sale-layout mt-4">
                <section class="hera-panel hera-panel-pad">
                    <div class="hera-panel-heading"><div><h2>ثبت دریافت نقدی / بانکی</h2><p>برای صندوق، کارت‌خوان یا واریز بانکی حساب مربوطه را انتخاب کنید.</p></div></div>
                    <form method="post" action="{{ route('gold.sales.payments.store', $deal->id) }}" class="space-y-3">
                        @csrf
                        <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                        <label class="hera-field">
                            <span>مبلغ دریافت (تومان)</span>
                            <input class="hera-input" type="text" name="amount_toman" inputmode="numeric" dir="ltr" value="{{ $remainingToman }}" required>
                        </label>
                        <label class="hera-field">
                            <span>حساب دریافت</span>
                            <select class="hera-select" name="settlement_subject_id" required @disabled($settlementSubjects->isEmpty())>
                                <option value="">انتخاب صندوق یا حساب بانکی</option>
                                @foreach($settlementSubjects as $subject)
                                    <option value="{{ $subject->id }}">{{ $subject->name }} — {{ $subject->formattedCode() }}</option>
                                @endforeach
                            </select>
                            @if($settlementSubjects->isEmpty())<small>برای ثبت دریافت نقدی، ابتدا حساب صندوق یا بانک را در حسابداری تعریف کنید.</small>@endif
                        </label>
                        <label class="hera-field">
                            <span>تاریخ دریافت</span>
                            <input class="hera-input" type="text" name="date" data-jdp autocomplete="off" readonly value="{{ convertToJalali(now(), true) }}">
                        </label>
                        <label class="hera-field">
                            <span>توضیحات</span>
                            <input class="hera-input" type="text" name="description" maxlength="1000">
                        </label>
                        <button class="hera-btn hera-btn-primary" type="submit" @disabled($settlementSubjects->isEmpty())>ثبت دریافت و سند حسابداری</button>
                    </form>
                </section>

                <section class="hera-panel hera-panel-pad">
                    <div class="hera-panel-heading"><div><h2>ثبت چک دریافتی</h2><p>چک به همین فروش و حساب خریدار متصل می‌شود.</p></div></div>
                    <form method="post" action="{{ route('gold.sales.payments.store-cheque', $deal->id) }}" class="space-y-3">
                        @csrf
                        <label class="hera-field">
                            <span>مبلغ چک (تومان)</span>
                            <input class="hera-input" type="text" name="amount_toman" inputmode="numeric" dir="ltr" value="{{ $remainingToman }}" required>
                        </label>
                        <label class="hera-field">
                            <span>شناسه ۱۶ رقمی صیاد</span>
                            <input class="hera-input" type="text" name="sayad_number" inputmode="numeric" minlength="16" maxlength="16" dir="ltr" required>
                        </label>
                        <label class="hera-field">
                            <span>تاریخ صدور</span>
                            <input class="hera-input" type="text" name="issue_date" data-jdp autocomplete="off" readonly value="{{ convertToJalali(now(), true) }}" required>
                        </label>
                        <label class="hera-field">
                            <span>تاریخ سررسید</span>
                            <input class="hera-input" type="text" name="due_date" data-jdp autocomplete="off" readonly required>
                        </label>
                        <label class="hera-field">
                            <span>شماره چک</span>
                            <input class="hera-input" type="text" name="cheque_number" dir="ltr" maxlength="50">
                        </label>
                        <label class="hera-field">
                            <span>سریال چک</span>
                            <input class="hera-input" type="text" name="serial" dir="ltr" maxlength="50">
                        </label>
                        <label class="hera-field">
                            <span>توضیحات</span>
                            <input class="hera-input" type="text" name="description" maxlength="1000">
                        </label>
                        <button class="hera-btn hera-btn-primary" type="submit">ثبت چک و اتصال به فروش</button>
                    </form>
                </section>
            </div>
        @endif
    </div>
</x-gold-layout>
