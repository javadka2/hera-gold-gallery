<x-gold-layout title="ثبت قطعه طلا | HERA">
    <div class="hera-page" dir="rtl">
        <div class="hera-page-header">
            <div>
                <span class="hera-eyebrow">انبار طلا / ثبت قطعه</span>
                <h1 class="hera-page-title">ثبت قطعه جدید</h1>
                <p class="hera-page-subtitle">مشخصات قطعه و اجرت پیش‌فرض آن را ثبت کنید تا هنگام فروش خودکار در فرم قرار بگیرد.</p>
            </div>
            <a class="hera-btn" href="{{ route('gold.pieces.index') }}">← بازگشت به انبار</a>
        </div>

        <div class="hera-note">
            وزن را بر حسب گرم وارد کنید؛ مثلاً ۰٫۷۵ گرم یعنی ۷۵۰ سوت. عیار با عددی مثل ۱۸ ثبت می‌شود.
        </div>

        @if($errors->any())
            <div class="hera-errors" role="alert">
                <strong>بررسی اطلاعات لازم است:</strong>
                <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <form method="post" action="{{ route('gold.pieces.store') }}" class="hera-panel hera-panel-pad" autocomplete="off">
            @csrf
            <section aria-labelledby="piece-title">
                <h2 class="hera-section-title" id="piece-title">۱. مشخصات قطعه</h2>
                <p class="hera-section-intro">این اطلاعات در انبار ذخیره می‌شوند و هنگام انتخاب قطعه در فرم فروش به‌صورت خودکار پر خواهند شد.</p>
                <div class="hera-fields">
                    <label class="hera-field">
                        <span>دسته‌بندی <b class="hera-required">*</b></span>
                        <select class="hera-select" name="category_id">
                            <option value="">انتخاب دسته‌بندی</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" @selected(old('category_id', $categories->first()?->id) == $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="hera-field">
                        <span>افزودن دسته‌بندی جدید (اختیاری)</span>
                        <input class="hera-input" name="new_category_name" maxlength="80" value="{{ old('new_category_name') }}" placeholder="مثلاً پابند">
                        <small>اگر این کادر را پر کنید، دسته جدید ساخته و برای همین قطعه انتخاب می‌شود.</small>
                    </label>
                    <label class="hera-field">
                        <span>نام قطعه <b class="hera-required">*</b></span>
                        <input class="hera-input" name="name" maxlength="150" value="{{ old('name') }}" placeholder="مثلاً انگشتر طلای کلاسیک" required>
                    </label>
                    <label class="hera-field">
                        <span>شناسه قطعه <b class="hera-required">*</b></span>
                        <input class="hera-input" name="sku" maxlength="80" value="{{ old('sku') }}" placeholder="HERA-001" required>
                        <small>شناسه یکتا برای پیدا کردن قطعه در انبار.</small>
                    </label>
                    <label class="hera-field">
                        <span>وزن خالص طلا (گرم) <b class="hera-required">*</b></span>
                        <input class="hera-input" dir="ltr" inputmode="decimal" name="net_gold_weight_g" value="{{ old('net_gold_weight_g') }}" placeholder="0.750" required>
                    </label>
                    <label class="hera-field">
                        <span>عیار <b class="hera-required">*</b></span>
                        <input class="hera-input" dir="ltr" inputmode="decimal" name="karat" value="{{ old('karat', '18') }}" placeholder="18" required>
                        <small>مثلاً ۱۸ برای طلای ۱۸ عیار.</small>
                    </label>
                    <label class="hera-field">
                        <span>اجرت ساخت (%) <b class="hera-required">*</b></span>
                        <input class="hera-input" dir="ltr" inputmode="decimal" name="making_fee_percent" value="{{ old('making_fee_percent', '0') }}" placeholder="15" required>
                        <small>اجرت پیش‌فرض این قطعه؛ هنگام فروش قابل تغییر است.</small>
                    </label>
                </div>
            </section>

            <div class="hera-divider"></div>

            <section aria-labelledby="purchase-title">
                <h2 class="hera-section-title" id="purchase-title">۲. اطلاعات خرید و تأمین‌کننده</h2>
                <p class="hera-section-intro">ثبت قطعه در این مرحله مانند روال فعلی، خرید نسیه را ثبت و سند حسابداری ایجاد می‌کند.</p>
                <div class="hera-fields">
                    <label class="hera-field">
                        <span>تأمین‌کننده <b class="hera-required">*</b></span>
                        <select class="hera-select" name="supplier_customer_id" required>
                            <option value="">انتخاب تأمین‌کننده</option>
                            @foreach($suppliers as $customer)
                                <option value="{{ $customer->id }}" @selected(old('supplier_customer_id') == $customer->id)>{{ $customer->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="hera-field">
                        <span>بهای خرید واقعی (تومان) <b class="hera-required">*</b></span>
                        <input class="hera-input" name="acquisition_cost_toman" inputmode="numeric" dir="ltr" value="{{ old('acquisition_cost_toman') }}" placeholder="50000000" required>
                        <small>مبلغ را به تومان وارد کنید؛ برای ثبت سند حسابداری خودکار به ریال تبدیل می‌شود.</small>
                    </label>
                </div>
                @if($suppliers->isEmpty())
                    <div class="hera-note mt-4" role="alert">
                        هنوز تأمین‌کننده‌ای ثبت نشده است.
                        @can('suppliers.create') <a class="hera-link" href="{{ route('suppliers.create') }}">ثبت تأمین‌کننده جدید</a> @endcan
                    </div>
                @else
                    @can('suppliers.create')
                        <p class="hera-section-intro mt-3">تأمین‌کننده در فهرست نیست؟ <a href="{{ route('suppliers.create') }}" class="hera-link">حساب جدید ایجاد کنید</a> و سپس به این صفحه برگردید.</p>
                    @endcan
                @endif
            </section>

            <div class="hera-divider"></div>

            <section aria-labelledby="confirmation-title">
                <h2 class="hera-section-title" id="confirmation-title">۳. ثبت قطعه در انبار</h2>
                <p class="hera-section-intro">پس از ثبت، قطعه در دسته انتخاب‌شده نمایش داده می‌شود و اجرت پیش‌فرض آن در فرم فروش قرار می‌گیرد.</p>
                <div class="hera-form-actions">
                    <button class="hera-btn hera-btn-primary" type="submit" @disabled($suppliers->isEmpty())>ثبت قطعه و سند خرید</button>
                    <a class="hera-btn" href="{{ route('gold.pieces.index') }}">انصراف</a>
                </div>
            </section>
        </form>
    </div>
</x-gold-layout>
