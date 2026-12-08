<x-gold-layout title="ثبت فروش طلا | HERA">
    @php $piece->loadMissing('category'); @endphp
    <div class="hera-page hera-sale-page" dir="rtl">
        <div class="hera-page-header">
            <div><span class="hera-eyebrow">انبار طلا / فروش</span><h1 class="hera-page-title">فروش قطعه طلا</h1><p class="hera-page-subtitle">قطعه را از موجودی انتخاب کنید؛ مشخصات و اجرت آن خودکار وارد می‌شود و برای همین فاکتور قابل ویرایش است.</p></div>
            <a class="hera-btn" href="{{ route('gold.pieces.index') }}">بازگشت به انبار</a>
        </div>
        <x-show-message-bags />
        @if($errors->any())<div class="hera-errors" role="alert"><strong>بررسی اطلاعات لازم است:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        @if(! $rate)
            <div class="hera-sale-inline-warning" role="alert">قیمت هر گرم طلای ۱۸ عیار هنوز ثبت نشده است. @can('gold.settings.*')<a class="hera-link" href="{{ route('gold.settings.index') }}">ثبت قیمت روز در تنظیمات</a>@endcan</div>
        @elseif(! $policy)
            <div class="hera-sale-inline-warning" role="alert">قانون مالیاتی مؤثر برای امروز ثبت نشده است. @can('gold.settings.*')<a class="hera-link" href="{{ route('gold.settings.index') }}">ثبت قانون مالیاتی</a>@endcan</div>
        @endif

        <div class="hera-sale-layout">
            <div class="hera-sale-main">
                <section class="hera-panel hera-panel-pad">
                    <div class="hera-panel-heading"><div><h2>انتخاب قطعه از انبار</h2><p>فقط قطعات موجود و رزروشده در فهرست قرار می‌گیرند.</p></div><span class="hera-pill">{{ $piece->category?->name ?? 'بدون دسته‌بندی' }}</span></div>
                    <label class="hera-field"><span>قطعه موردنظر</span>
                        <select id="hera-sale-piece-select" class="hera-select">
                            @foreach($availablePieces as $availablePiece)
                                <option value="{{ $availablePiece->id }}" data-url="{{ route('gold.sales.create', $availablePiece->id) }}" @selected($availablePiece->id === $piece->id)>{{ $availablePiece->category?->name ?? 'سایر' }} — {{ $availablePiece->name }} ({{ $availablePiece->sku }}){{ $availablePiece->status === 'reserved' ? ' — رزروشده' : '' }}</option>
                            @endforeach
                        </select>
                    </label>
                    <div class="hera-sale-piece-name mt-3"><strong>{{ $piece->name }}</strong><span dir="ltr">{{ $piece->sku }}</span></div>
                </section>

                <section class="hera-panel hera-panel-pad">
                    <div class="hera-panel-heading"><div><h2>مشخصات فاکتور و مشتری</h2><p>مقادیر از قطعه انتخاب‌شده پر شده‌اند؛ تغییر آن‌ها فقط محاسبه همین فروش را تغییر می‌دهد و مشخصات اصلی انبار را بازنویسی نمی‌کند.</p></div><span class="hera-pill">قابل ویرایش</span></div>
                    <form id="hera-sale-quote-form" method="post" action="{{ route('gold.sales.quote', $piece->id) }}" autocomplete="off">
                        @csrf
                        <div class="hera-fields">
                            <div class="hera-field hera-field-full">
                                <label for="hera-sale-customer">مشتری <b class="hera-required">*</b></label>
                                @if($customers->isNotEmpty())<input id="hera-sale-customer-filter" class="hera-input hera-sale-customer-search" type="search" placeholder="جست‌وجوی نام مشتری..." aria-label="جست‌وجوی مشتری" autocomplete="off">@endif
                                <select id="hera-sale-customer" class="hera-select" name="customer_id" required>
                                    <option value="">انتخاب مشتری</option>
                                    @foreach($customers as $customer)<option value="{{ $customer->id }}" @selected((string) old('customer_id', $input['customer_id'] ?? '') === (string) $customer->id)>{{ $customer->name }}</option>@endforeach
                                </select>
                                <small>مشتری باید در سال مالی فعال حساب مالی داشته باشد.</small>
                                @can('customers.create')<a class="hera-link hera-sale-add-customer" href="{{ route('customers.create') }}">＋ ثبت مشتری جدید</a>@endcan
                            </div>
                            <label class="hera-field"><span>وزن فاکتور (گرم) <b class="hera-required">*</b></span><input class="hera-input" type="text" name="weight_g" data-hera-decimal inputmode="decimal" dir="ltr" value="{{ old('weight_g', $input['weight_g']) }}" required></label>
                            <label class="hera-field"><span>عیار <b class="hera-required">*</b></span><input class="hera-input" type="text" name="karat" data-hera-decimal inputmode="decimal" dir="ltr" value="{{ old('karat', $input['karat']) }}" required></label>
                            <label class="hera-field"><span>اجرت ساخت (%) <b class="hera-required">*</b></span><input class="hera-input" type="text" name="making_fee_percent" data-hera-decimal inputmode="decimal" dir="ltr" value="{{ old('making_fee_percent', $input['making_fee_percent']) }}" required></label>
                            <label class="hera-field"><span>سود فروشنده (%) <b class="hera-required">*</b></span><input class="hera-input" type="text" name="seller_profit_percent" data-hera-decimal inputmode="decimal" dir="ltr" value="{{ old('seller_profit_percent', $input['seller_profit_percent']) }}" required></label>
                            <label class="hera-field"><span>مالیات (%) <b class="hera-required">*</b></span><input class="hera-input" type="text" name="tax_percent" data-hera-decimal inputmode="decimal" dir="ltr" value="{{ old('tax_percent', $input['tax_percent']) }}" required><small>مقدار اولیه از قانون مالیاتی ثبت‌شده پر می‌شود؛ برای همین محاسبه قابل تغییر است.</small></label>
                        </div>
                        <div class="hera-sale-rate-card"><div><span>قیمت ثبت‌شده هر گرم طلای ۱۸ عیار</span><strong dir="ltr">{{ $rateToman ? number_format((int) $rateToman) : 'ثبت نشده' }} <small>تومان</small></strong></div><a class="hera-link" href="{{ route('gold.settings.index') }}">ورود دستی / تغییر قیمت</a></div>
                        <div class="hera-sale-form-end"><p>قیمت خام، اجرت، سود و مالیات با فرمول ربات محاسبه می‌شوند. نرخ روز از تنظیمات دستی گالری خوانده می‌شود.</p><button type="submit" class="hera-btn hera-btn-primary" @disabled($customers->isEmpty() || ! $rate || ! $policy)>محاسبه قیمت فروش</button></div>
                        @if($customers->isEmpty())<div class="hera-sale-inline-warning" role="alert">ابتدا مشتری و حساب مالی او را ثبت کنید.</div>@endif
                    </form>
                </section>
            </div>

            <aside class="hera-panel hera-panel-pad hera-sale-quote" id="sale-quote-result">
                <div class="hera-panel-heading"><div><h2>{{ $quote ? 'پیش‌فاکتور محاسبه‌شده' : 'خلاصه قیمت فروش' }}</h2><p>{{ $quote ? 'مبالغ به تومان نمایش داده شده‌اند.' : 'پس از تکمیل اطلاعات، پیش‌فاکتور اینجا نمایش داده می‌شود.' }}</p></div><span @class(['hera-pill', 'hera-sale-draft' => ! $quote])>{{ $quote ? 'پیش‌نمایش' : 'در انتظار محاسبه' }}</span></div>
                @if($quote)
                    <div class="hera-sale-quote-customer"><span>خریدار</span><strong>{{ $customers->firstWhere('id', (int) $input['customer_id'])?->name ?? 'مشتری انتخاب‌شده' }}</strong></div>
                    <dl class="hera-sale-breakdown">
                        <div><dt>وزن فاکتور</dt><dd dir="ltr">{{ $quote['net_weight_g'] }} <small>گرم</small></dd></div>
                        <div><dt>عیار</dt><dd dir="ltr">{{ $quote['karat'] }}</dd></div>
                        <div><dt>قیمت هر گرم طلای ۱۸ عیار</dt><dd dir="ltr">{{ number_format((int) \App\Domain\Gold\Exact::rialToToman($quote['rate_per_gram_750_rial'])) }} <small>تومان</small></dd></div>
                        <div><dt>ارزش طلای خام</dt><dd dir="ltr">{{ number_format((int) \App\Domain\Gold\Exact::rialToToman($quote['metal_base_rial'])) }} <small>تومان</small></dd></div>
                        <div><dt>اجرت ({{ $quote['making_fee_percent'] }}٪)</dt><dd dir="ltr">{{ number_format((int) \App\Domain\Gold\Exact::rialToToman($quote['making_fee_rial'])) }} <small>تومان</small></dd></div>
                        <div><dt>سود ({{ $quote['seller_profit_percent'] }}٪)</dt><dd dir="ltr">{{ number_format((int) \App\Domain\Gold\Exact::rialToToman($quote['seller_profit_rial'])) }} <small>تومان</small></dd></div>
                        <div><dt>مبنای مالیات</dt><dd dir="ltr">{{ number_format((int) \App\Domain\Gold\Exact::rialToToman($quote['taxable_base_rial'])) }} <small>تومان</small></dd></div>
                        <div><dt>مالیات ({{ $quote['tax_percent'] }}٪)</dt><dd dir="ltr">{{ number_format((int) \App\Domain\Gold\Exact::rialToToman($quote['vat_rial'])) }} <small>تومان</small></dd></div>
                        @if((int) $quote['rounding_adjustment_rial'] !== 0)<div><dt>تعدیل گرد کردن</dt><dd dir="ltr">{{ number_format((int) \App\Domain\Gold\Exact::rialToToman($quote['rounding_adjustment_rial'])) }} <small>تومان</small></dd></div>@endif
                    </dl>
                    <div class="hera-sale-total"><span>قیمت نهایی فروش</span><strong dir="ltr">{{ number_format((int) \App\Domain\Gold\Exact::rialToToman($quote['total_rial'])) }} <small>تومان</small></strong></div>
                    <p class="hera-sale-quote-explainer">روش تسویه را انتخاب کنید. هر مبلغی که در زمان فروش دریافت نشود، به‌عنوان مانده بدهی مشتری ثبت خواهد شد.</p>
                    <form method="post" action="{{ route('gold.sales.store', $piece->id) }}" id="hera-sale-post-form" class="hera-sale-post-form">
                        @csrf
                        <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                        <input type="hidden" name="rate_snapshot_id" value="{{ $quote['rate_snapshot_id'] }}">
                        <input type="hidden" name="tax_policy_id" value="{{ $quote['tax_policy_id'] }}">
                        <input type="hidden" name="expected_total_rial" value="{{ $quote['total_rial'] }}">
                        @foreach($input as $key => $value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach
                        @php $quoteTotalToman = \App\Domain\Gold\Exact::rialToToman($quote['total_rial']); @endphp
                        <section class="hera-panel hera-panel-pad mt-4" aria-labelledby="hera-sale-payment-heading">
                            <div class="hera-panel-heading"><div><h2 id="hera-sale-payment-heading">روش تسویه فروش</h2><p>می‌توانید کل مبلغ را دریافت کنید یا بخشی از آن را به‌صورت بدهی مشتری باقی بگذارید.</p></div></div>
                            <label class="hera-field">
                                <span>روش پرداخت</span>
                                <select id="hera-sale-payment-method" class="hera-select" name="payment_method">
                                    <option value="credit" @selected(old('payment_method', 'credit') === 'credit')>نسیه کامل</option>
                                    <option value="cash" @disabled($settlementSubjects->isEmpty()) @selected(old('payment_method') === 'cash')>نقدی / کارت‌خوان / واریز بانکی</option>
                                    <option value="cheque" @selected(old('payment_method') === 'cheque')>چک دریافتی</option>
                                    <option value="mixed" @disabled($settlementSubjects->isEmpty()) @selected(old('payment_method') === 'mixed')>ترکیبی: دریافت نقدی + چک + مانده نسیه</option>
                                </select>
                            </label>

                            <div class="hera-fields mt-3" data-payment-fields="cash,mixed" hidden>
                                <label class="hera-field">
                                    <span>مبلغ دریافتی نقدی / بانکی (تومان)</span>
                                    <input class="hera-input" type="text" name="cash_amount_toman" data-payment-required="true" data-total-toman="{{ $quoteTotalToman }}" inputmode="numeric" dir="ltr" value="{{ old('cash_amount_toman') }}">
                                </label>
                                <label class="hera-field">
                                    <span>حساب دریافت</span>
                                    <select class="hera-select" name="settlement_subject_id" data-payment-required="true">
                                        <option value="">انتخاب صندوق یا حساب بانکی</option>
                                        @foreach($settlementSubjects as $subject)
                                            <option value="{{ $subject->id }}" @selected((string) old('settlement_subject_id') === (string) $subject->id)>{{ $subject->name }} — {{ $subject->formattedCode() }}</option>
                                        @endforeach
                                    </select>
                                    <small>برای کارت‌خوان، حساب بانکی متصل به دستگاه را انتخاب کنید.</small>
                                </label>
                            </div>

                            <div class="hera-fields mt-3" data-payment-fields="cheque,mixed" hidden>
                                <label class="hera-field">
                                    <span>مبلغ چک دریافتی (تومان)</span>
                                    <input class="hera-input" type="text" name="cheque_amount_toman" data-payment-required="true" data-total-toman="{{ $quoteTotalToman }}" inputmode="numeric" dir="ltr" value="{{ old('cheque_amount_toman') }}">
                                </label>
                                <label class="hera-field">
                                    <span>شناسه ۱۶ رقمی صیاد</span>
                                    <input class="hera-input" type="text" name="sayad_number" data-payment-required="true" inputmode="numeric" minlength="16" maxlength="16" dir="ltr" value="{{ old('sayad_number') }}">
                                </label>
                                <label class="hera-field">
                                    <span>تاریخ صدور چک</span>
                                    <input class="hera-input" type="text" name="issue_date" data-jdp autocomplete="off" readonly data-payment-required="true" value="{{ old('issue_date', convertToJalali(now(), true)) }}">
                                </label>
                                <label class="hera-field">
                                    <span>تاریخ سررسید چک</span>
                                    <input class="hera-input" type="text" name="due_date" data-jdp autocomplete="off" readonly data-payment-required="true" value="{{ old('due_date') }}">
                                </label>
                                <label class="hera-field">
                                    <span>شماره چک</span>
                                    <input class="hera-input" type="text" name="cheque_number" dir="ltr" value="{{ old('cheque_number') }}">
                                </label>
                                <label class="hera-field">
                                    <span>سریال چک</span>
                                    <input class="hera-input" type="text" name="serial" dir="ltr" value="{{ old('serial') }}">
                                </label>
                                <label class="hera-field hera-field-full">
                                    <span>توضیحات چک</span>
                                    <input class="hera-input" type="text" name="payment_description" value="{{ old('payment_description') }}">
                                </label>
                            </div>
                            @if($settlementSubjects->isEmpty())<p class="hera-sale-inline-warning mt-3">برای دریافت نقدی یا بانکی، ابتدا حساب صندوق یا بانک را در حسابداری تعریف کنید. فروش نسیه و چکی همچنان در دسترس است.</p>@endif
                            <p class="hera-sale-quote-explainer mt-3">در روش ترکیبی، هر دو مبلغ نقدی و چکی ثبت می‌شوند و باقیمانده خودکار به حساب بدهی مشتری منتقل می‌شود.</p>
                        </section>
                        <label class="hera-sale-confirm-label"><input type="checkbox" name="credit_confirmation" value="1" required><span>تأیید می‌کنم فروش قطعی است؛ قطعه از موجودی خارج و سند فروش و دریافت‌های انتخاب‌شده ثبت می‌شوند.</span></label>
                        <div id="hera-sale-stale" class="hera-sale-inline-warning" role="status" hidden>اطلاعات تغییر کرده‌اند؛ برای محاسبه دوباره، دکمه محاسبه قیمت فروش را بزنید.</div>
                        <button id="hera-sale-confirm" class="hera-btn hera-btn-primary hera-sale-submit" type="submit">تأیید و ثبت فروش</button>
                    </form>
                @else
                    <div class="hera-sale-empty-quote"><span aria-hidden="true">◇</span><strong>هنوز پیش‌فاکتوری محاسبه نشده است</strong><p>قطعه، مشتری و درصدهای محاسبه را بررسی و سپس محاسبه قیمت فروش را انتخاب کنید.</p></div>
                @endif
            </aside>
        </div>
    </div>
    @push('scripts')
        <script>
            (() => {
                const pieceSelect = document.getElementById('hera-sale-piece-select');
                if (pieceSelect) pieceSelect.addEventListener('change', () => {
                    const option = pieceSelect.selectedOptions[0];
                    if (option && option.dataset.url) window.location.href = option.dataset.url;
                });

                const quoteForm = document.getElementById('hera-sale-quote-form');
                if (!quoteForm) return;
                const digitMap = '۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩';
                const asciiDigits = value => String(value).replace(/[۰-۹٠-٩]/g, char => String(digitMap.indexOf(char) % 10)).replace(/٫/g, '.').trim();
                const normalizeDecimal = value => asciiDigits(value).replace(/[٬,،]/g, '');
                quoteForm.querySelectorAll('[data-hera-decimal]').forEach(field => {
                    field.addEventListener('input', () => { const next = asciiDigits(field.value); if (field.value !== next) field.value = next; });
                    field.addEventListener('blur', () => { field.value = normalizeDecimal(field.value); });
                });

                const customerSelect = document.getElementById('hera-sale-customer');
                const customerSearch = document.getElementById('hera-sale-customer-filter');
                if (customerSelect && customerSearch) {
                    const originalOptions = Array.from(customerSelect.options).slice(1).map(option => option.cloneNode(true));
                    const emptyOption = customerSelect.options[0].cloneNode(true);
                    customerSearch.addEventListener('input', () => {
                        const query = customerSearch.value.trim().toLocaleLowerCase('fa');
                        const current = customerSelect.value;
                        const visible = originalOptions.filter(option => option.text.toLocaleLowerCase('fa').includes(query) || option.value === current);
                        customerSelect.replaceChildren(emptyOption.cloneNode(true), ...visible.map(option => option.cloneNode(true)));
                        customerSelect.value = current;
                    });
                }

                const postForm = document.getElementById('hera-sale-post-form');
                if (!postForm) return;
                const fields = ['customer_id', 'weight_g', 'karat', 'making_fee_percent', 'seller_profit_percent', 'tax_percent'];
                const snapshot = Object.fromEntries(fields.map(name => [name, name === 'customer_id' ? String(quoteForm.elements.namedItem(name).value) : normalizeDecimal(String(quoteForm.elements.namedItem(name).value))]));
                const paymentMethod = document.getElementById('hera-sale-payment-method');
                const updatePaymentPanels = () => {
                    const method = paymentMethod ? paymentMethod.value : 'credit';
                    if (method === 'cash' || method === 'cheque') {
                        const amountField = postForm.elements.namedItem(method === 'cash' ? 'cash_amount_toman' : 'cheque_amount_toman');
                        if (amountField && !amountField.value) amountField.value = amountField.dataset.totalToman || '';
                    }
                    postForm.querySelectorAll('[data-payment-fields]').forEach(panel => {
                        const visible = panel.dataset.paymentFields.split(',').includes(method);
                        panel.hidden = !visible;
                        panel.querySelectorAll('input, select, textarea').forEach(field => {
                            field.disabled = !visible;
                            field.required = visible && field.dataset.paymentRequired === 'true';
                        });
                    });
                };
                if (paymentMethod) {
                    paymentMethod.addEventListener('change', updatePaymentPanels);
                    updatePaymentPanels();
                }
                const confirmButton = document.getElementById('hera-sale-confirm');
                const staleNotice = document.getElementById('hera-sale-stale');
                const updateConfirmation = () => {
                    const stale = fields.some(name => {
                        const current = String(quoteForm.elements.namedItem(name).value);
                        return (name === 'customer_id' ? current : normalizeDecimal(current)) !== snapshot[name];
                    });
                    confirmButton.disabled = stale;
                    staleNotice.hidden = !stale;
                };
                quoteForm.addEventListener('input', updateConfirmation);
                quoteForm.addEventListener('change', updateConfirmation);
                postForm.addEventListener('submit', event => {
                    updateConfirmation();
                    if (confirmButton.disabled) { event.preventDefault(); return; }
                    confirmButton.disabled = true;
                    confirmButton.textContent = 'در حال ثبت فروش...';
                });
            })();
        </script>
    @endpush
</x-gold-layout>
