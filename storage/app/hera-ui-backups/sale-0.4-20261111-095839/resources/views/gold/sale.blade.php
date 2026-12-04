@php
    $selectedCustomerId = $input['customer_id'] ?? old('customer_id', '');
    $rial = static fn ($value) => preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', (string) $value);
    $amountFields = [
        'making_fee_rial' => ['title' => 'اجرت ساخت', 'help' => 'مبلغ اجرت توافق‌شده، به ریال'],
        'seller_profit_rial' => ['title' => 'سود فروشنده', 'help' => 'مبلغ سود توافق‌شده، به ریال'],
        'commission_rial' => ['title' => 'حق‌العمل', 'help' => 'اگر حق‌العمل ندارید، صفر وارد کنید'],
    ];
    $quoteCustomer = $quote ? $customers->firstWhere('id', (int) $selectedCustomerId) : null;
@endphp
<x-gold-layout title="پیش‌فاکتور فروش قطعه | HERA">
    <div class="hera-page hera-sale-page" dir="rtl">
        <div class="hera-page-header">
            <div>
                <span class="hera-eyebrow">گالری / موجودی / فروش</span>
                <h1 class="hera-page-title">فروش قطعه طلا</h1>
                <p class="hera-page-subtitle">مشخصات قطعه را کنترل کنید، پیش‌فاکتور بگیرید و در صورت تأیید، سند فروش نسیه را ثبت کنید.</p>
            </div>
            <a class="hera-btn" href="{{ route('gold.pieces.index', ['status' => 'available']) }}#pieces-list">بازگشت به موجودی و انتخاب قطعه دیگر</a>
        </div>

        <div class="hera-sale-steps" aria-label="مراحل فروش">
            <span class="is-complete"><b>۱</b> انتخاب قطعه</span>
            <span @class(['is-complete' => (bool) $quote])><b>۲</b> محاسبه پیش‌فاکتور</span>
            <span @class(['is-current' => (bool) $quote])><b>۳</b> تأیید فروش نسیه</span>
        </div>

        <div class="hera-note" role="status">
            <strong>نسخه آزمایشی:</strong> این مسیر فقط فروش <strong>نسیه مصنوعات بدون سنگ</strong> را ثبت می‌کند.
            هیچ وجه نقد، کارت‌خوان، چک یا تسویه وزنی دریافت یا ثبت نمی‌شود. مشتری پس از ثبت قطعی بدهکار خواهد شد.
        </div>

        @if($piece->status === 'reserved')
            <div class="hera-sale-reservation" role="status">این قطعه رزرو شده است. فقط مشتری صاحب رزروِ معتبر می‌تواند آن را بخرد؛ در غیر این صورت سرور ثبت را رد می‌کند.</div>
        @endif

        @if($errors->any())
            <div class="hera-errors" role="alert">
                <strong>اطلاعات بررسی شود. هیچ فروش جدیدی در این درخواست ثبت نشده است.</strong>
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                @can('gold.settings.*')
                    <p class="mt-2">اگر پیام مربوط به نرخ یا مالیات است، <a class="hera-link" href="{{ route('gold.settings.index') }}">تنظیمات نرخ و مالیات</a> را بررسی کنید.</p>
                @endcan
            </div>
        @endif

        <div class="hera-sale-layout">
            <div class="hera-sale-main">
                <section class="hera-panel hera-panel-pad" aria-labelledby="sale-piece-heading">
                    <div class="hera-panel-heading">
                        <div>
                            <h2 id="sale-piece-heading">قطعه انتخاب‌شده</h2>
                            <p>مشخصات زیر از موجودی ثبت‌شده خوانده شده و در این فرم قابل تغییر نیست.</p>
                        </div>
                        <span @class(['hera-pill', 'is-reserved' => $piece->status === 'reserved'])>{{ $piece->status === 'reserved' ? 'رزروشده' : 'موجود' }}</span>
                    </div>
                    <div class="hera-sale-piece-name">
                        <strong>{{ $piece->name }}</strong>
                        <span dir="ltr">{{ $piece->sku }}</span>
                    </div>
                    <dl class="hera-sale-facts">
                        <div><dt>وزن خالص طلا</dt><dd dir="ltr">{{ number_format((float) $piece->net_gold_weight_g, 3) }} <small>گرم</small></dd></div>
                        <div><dt>عیار</dt><dd dir="ltr">{{ $piece->fineness_per_mille }} <small>در هزار</small></dd></div>
                        <div><dt>محل نگهداری</dt><dd>{{ $piece->location ?: 'ثبت نشده' }}</dd></div>
                    </dl>
                </section>

                <section class="hera-panel hera-panel-pad" aria-labelledby="sale-input-heading">
                    <div class="hera-panel-heading">
                        <div>
                            <h2 id="sale-input-heading">مشخصات فروش و مشتری</h2>
                            <p>این بخش فقط برای محاسبه است. دکمه محاسبه هیچ سند حسابداری ثبت نمی‌کند.</p>
                        </div>
                        <span class="hera-pill">مرحله ۲</span>
                    </div>
                    <form id="hera-sale-quote-form" method="post" action="{{ route('gold.sales.quote', $piece->id) }}" autocomplete="off">
                        @csrf
                        <div class="hera-fields">
                            <div class="hera-field hera-field-full">
                                <label for="hera-sale-customer">مشتری <b class="hera-required">*</b></label>
                                @if($customers->isNotEmpty())
                                    <input id="hera-sale-customer-filter" class="hera-input hera-sale-customer-search" type="search" placeholder="برای پیدا کردن مشتری، نام او را جست‌وجو کنید..." aria-label="جست‌وجوی مشتری در فهرست" autocomplete="off">
                                @endif
                                <select id="hera-sale-customer" class="hera-select" name="customer_id" required aria-describedby="hera-sale-customer-help">
                                    <option value="">انتخاب مشتری</option>
                                    @foreach($customers as $customer)
                                        <option value="{{ $customer->id }}" @selected((string) $selectedCustomerId === (string) $customer->id)>{{ $customer->name }}</option>
                                    @endforeach
                                </select>
                                <small id="hera-sale-customer-help">فقط مشتری دارای حساب مالی در سال مالی فعال قابل استفاده است. <span id="hera-sale-customer-count"></span></small>
                                @can('customers.create')
                                    <a class="hera-link hera-sale-add-customer" href="{{ route('customers.create') }}">＋ ثبت مشتری جدید</a>
                                @endcan
                            </div>

                            @foreach ($amountFields as $key => $field)
                                <div class="hera-field">
                                    <label for="{{ $key }}">{{ $field['title'] }} (ریال) <b class="hera-required">*</b></label>
                                    <input id="{{ $key }}" class="hera-input" type="text" name="{{ $key }}" data-hera-rial inputmode="numeric" dir="ltr" value="{{ $input[$key] ?? old($key, '0') }}" placeholder="0" required aria-describedby="{{ $key }}-help">
                                    <small id="{{ $key }}-help">{{ $field['help'] }}. ارقام فارسی و جداکننده هزارگان استاندارد پذیرفته می‌شوند.</small>
                                </div>
                            @endforeach
                        </div>
                        <div class="hera-sale-form-end">
                            <p>ارزش اصل فلز بر اساس نرخ ثبت‌شده در تنظیمات و وزن/عیار قطعه محاسبه می‌شود؛ آن را دستی وارد نمی‌کنید.</p>
                            <button type="submit" class="hera-btn hera-btn-primary" @disabled($customers->isEmpty())>محاسبه پیش‌فاکتور <span aria-hidden="true">←</span></button>
                        </div>
                        @if($customers->isEmpty())
                            <div class="hera-sale-inline-warning" role="alert">هیچ مشتری ثبت نشده است. ابتدا مشتری و حساب مالی او را ایجاد کنید.</div>
                        @endif
                    </form>
                </section>
            </div>

            <aside class="hera-panel hera-panel-pad hera-sale-quote" aria-labelledby="sale-quote-heading" id="sale-quote-result">
                <div class="hera-panel-heading">
                    <div>
                        <h2 id="sale-quote-heading">{{ $quote ? 'پیش‌فاکتور محاسبه‌شده' : 'خلاصه قیمت فروش' }}</h2>
                        <p>{{ $quote ? 'محاسبه معتبر در لحظه دریافت این پیش‌فاکتور' : 'پس از انتخاب مشتری و واردکردن اجرت، پیش‌فاکتور اینجا ظاهر می‌شود.' }}</p>
                    </div>
                    <span @class(['hera-pill', 'hera-sale-draft' => ! $quote])>{{ $quote ? 'بدون ثبت مالی' : 'در انتظار محاسبه' }}</span>
                </div>

                @if($quote)
                    <div class="hera-sale-quote-customer"><span>خریدار</span><strong>{{ $quoteCustomer?->name ?? 'مشتری انتخاب‌شده' }}</strong></div>
                    <dl class="hera-sale-breakdown">
                        <div><dt>نرخ هر گرم طلای ۷۵۰</dt><dd dir="ltr">{{ $rial($quote['rate_per_gram_750_rial']) }} <small>ریال</small></dd></div>
                        <div><dt>ارزش اصل فلز (معاف)</dt><dd dir="ltr">{{ $rial($quote['metal_base_rial']) }} <small>ریال</small></dd></div>
                        <div><dt>اجرت ساخت</dt><dd dir="ltr">{{ $rial($quote['making_fee_rial']) }} <small>ریال</small></dd></div>
                        <div><dt>سود فروشنده</dt><dd dir="ltr">{{ $rial($quote['seller_profit_rial']) }} <small>ریال</small></dd></div>
                        <div><dt>حق‌العمل</dt><dd dir="ltr">{{ $rial($quote['commission_rial']) }} <small>ریال</small></dd></div>
                        <div><dt>مبنای مالیات</dt><dd dir="ltr">{{ $rial($quote['taxable_base_rial']) }} <small>ریال</small></dd></div>
                        <div><dt>مالیات ({{ $quote['tax_percent'] }}٪)</dt><dd dir="ltr">{{ $rial($quote['vat_rial']) }} <small>ریال</small></dd></div>
                    </dl>
                    <div class="hera-sale-total"><span>مبلغ کل فروش نسیه</span><strong dir="ltr">{{ $rial($quote['total_rial']) }} <small>ریال</small></strong></div>
                    <p class="hera-sale-quote-explainer">این مبلغ پس از ثبت، بدهی ریالی مشتری خواهد شد؛ «پرداخت‌شده» محسوب نمی‌شود.</p>

                    <form method="post" action="{{ route('gold.sales.store', $piece->id) }}" id="hera-sale-post-form" class="hera-sale-post-form">
                        @csrf
                        <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                        <input type="hidden" name="rate_snapshot_id" value="{{ $quote['rate_snapshot_id'] }}">
                        <input type="hidden" name="tax_policy_id" value="{{ $quote['tax_policy_id'] }}">
                        <input type="hidden" name="expected_total_rial" value="{{ $quote['total_rial'] }}">
                        @foreach ($input as $key => $value)
                            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                        @endforeach
                        <label class="hera-sale-confirm-label">
                            <input type="checkbox" name="credit_confirmation" required>
                            <span>می‌دانم این فروش <strong>نسیه و قطعی</strong> است؛ موجودی قطعه کسر می‌شود، سند حسابداری ثبت می‌شود و هنوز وجهی دریافت نشده است.</span>
                        </label>
                        <div id="hera-sale-stale" class="hera-sale-inline-warning" role="status" hidden>مقادیر بالا تغییر کرده‌اند. برای ثبت این مقادیر، دوباره «محاسبه پیش‌فاکتور» را بزنید.</div>
                        <p class="hera-sale-quote-explainer">هنگام تأیید، سرور نرخ، قانون مالیات و مبلغ را دوباره کنترل می‌کند. در صورت تغییر، ثبت متوقف می‌شود.</p>
                        <button id="hera-sale-confirm" class="hera-btn hera-btn-primary hera-sale-submit" type="submit">تأیید و ثبت سند فروش نسیه</button>
                    </form>
                @else
                    <div class="hera-sale-empty-quote">
                        <span aria-hidden="true">▤</span>
                        <strong>هنوز پیش‌فاکتوری محاسبه نشده است</strong>
                        <p>انتخاب مشتری، اجرت و سود را تکمیل کنید و دکمه محاسبه را بزنید.</p>
                        @can('gold.settings.*')<a class="hera-link" href="{{ route('gold.settings.index') }}">مشاهده نرخ و مالیات ثبت‌شده</a>@endcan
                    </div>
                @endif
            </aside>
        </div>
    </div>

    @push('scripts')
        <script>
            (() => {
                const quoteForm = document.getElementById('hera-sale-quote-form');
                if (!quoteForm) return;
                const moneyFields = ['making_fee_rial', 'seller_profit_rial', 'commission_rial'];
                const digitGroups = '۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩';
                function asciiDigits(value) {
                    return value.replace(/[۰-۹٠-٩]/g, char => String(digitGroups.indexOf(char) % 10));
                }
                function normalizedMoney(value) {
                    const ascii = asciiDigits(value.trim());
                    return /^[0-9]{1,3}(?:[,٬][0-9]{3})+$/.test(ascii) ? ascii.replace(/[,٬]/g, '') : ascii;
                }
                moneyFields.forEach(name => {
                    const field = quoteForm.elements.namedItem(name);
                    if (!field) return;
                    field.addEventListener('input', () => {
                        const replacement = asciiDigits(field.value);
                        if (field.value !== replacement) field.value = replacement;
                    });
                    field.addEventListener('blur', () => { field.value = normalizedMoney(field.value); });
                });
                const customerSelect = document.getElementById('hera-sale-customer');
                const customerSearch = document.getElementById('hera-sale-customer-filter');
                const customerCount = document.getElementById('hera-sale-customer-count');
                if (customerSelect && customerSearch) {
                    const originalOptions = Array.from(customerSelect.options).slice(1).map(option => option.cloneNode(true));
                    const emptyOption = customerSelect.options[0].cloneNode(true);
                    const filter = () => {
                        const query = asciiDigits(customerSearch.value.trim()).toLocaleLowerCase('fa');
                        const current = customerSelect.value;
                        const visible = originalOptions.filter(option => option.text.toLocaleLowerCase('fa').includes(query) || option.value === current);
                        customerSelect.replaceChildren(emptyOption.cloneNode(true), ...visible.map(option => option.cloneNode(true)));
                        customerSelect.value = current;
                        if (customerCount) customerCount.textContent = query ? `${visible.length} مشتری در فهرست` : '';
                    };
                    customerSearch.addEventListener('input', filter);
                }
                const postForm = document.getElementById('hera-sale-post-form');
                if (!postForm) return;
                const fields = ['customer_id', ...moneyFields];
                const snapshot = Object.fromEntries(fields.map(name => [name, normalizedMoney(String(quoteForm.elements.namedItem(name).value))]));
                const confirmButton = document.getElementById('hera-sale-confirm');
                const staleNotice = document.getElementById('hera-sale-stale');
                const updateConfirmation = () => {
                    const stale = fields.some(name => normalizedMoney(String(quoteForm.elements.namedItem(name).value)) !== snapshot[name]);
                    confirmButton.disabled = stale;
                    staleNotice.hidden = !stale;
                };
                quoteForm.addEventListener('input', updateConfirmation);
                quoteForm.addEventListener('change', updateConfirmation);
                postForm.addEventListener('submit', event => {
                    updateConfirmation();
                    if (confirmButton.disabled) { event.preventDefault(); return; }
                    confirmButton.disabled = true;
                    confirmButton.textContent = 'در حال ثبت سند...';
                });
            })();
        </script>
    @endpush
</x-gold-layout>
