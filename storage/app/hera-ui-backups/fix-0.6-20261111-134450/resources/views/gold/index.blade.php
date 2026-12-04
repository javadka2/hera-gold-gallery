<x-gold-layout title="پیشخوان گالری | HERA">
    <div class="hera-page" dir="rtl">
        <div class="hera-page-header">
            <div>
                <span class="hera-eyebrow">مدیریت روزانه گالری</span>
                <h1 class="hera-page-title">پیشخوان گالری</h1>
                <p class="hera-page-subtitle">موجودی، فروش نسیه و کارهای اصلی در یک نمای ساده</p>
            </div>
            <div class="hera-actions">
                @can('gold.pieces.*')<a class="hera-btn hera-btn-primary" href="{{ route('gold.pieces.create') }}">＋ ثبت خرید قطعه</a>@endcan
                @can('gold.settings.*')<a class="hera-btn" href="{{ route('gold.settings.index') }}">⚙ تنظیمات نرخ</a>@endcan
            </div>
        </div>
        <x-show-message-bags />
        <div class="hera-note" role="status"><strong>نسخه آزمایشی:</strong> فقط ثبت خرید نسیه و فروش نسیه مصنوعات بدون سنگ فعال است. تسویه نقدی، معاوضه، خرید مستعمل و ارسال مودیان هنوز فعال نیستند.</div>

        <section class="hera-kpis" aria-label="شاخص‌های واقعی موجودی و فروش">
            <div class="hera-panel hera-kpi"><div class="hera-kpi-top"><span class="hera-kpi-label">قطعات قابل فروش</span><span class="hera-kpi-icon" aria-hidden="true">◇</span></div><strong class="hera-kpi-value" dir="ltr">{{ number_format($stats['available']) }}</strong><small class="hera-kpi-note">تمام قطعات موجود، بدون وابستگی به صفحه جاری</small></div>
            <div class="hera-panel hera-kpi"><div class="hera-kpi-top"><span class="hera-kpi-label">وزن خالص قابل فروش</span><span class="hera-kpi-icon" aria-hidden="true">≋</span></div><strong class="hera-kpi-value" dir="ltr">{{ number_format((float) $stats['available_weight_g'], 3) }} <span class="hera-kpi-unit">گرم</span></strong><small class="hera-kpi-note">جمع وزن خالص قطعات با وضعیت موجود</small></div>
            <div class="hera-panel hera-kpi"><div class="hera-kpi-top"><span class="hera-kpi-label">قطعات رزروشده</span><span class="hera-kpi-icon" aria-hidden="true">◷</span></div><strong class="hera-kpi-value" dir="ltr">{{ number_format($stats['reserved']) }}</strong><small class="hera-kpi-note">رزروهای ثبت‌شده در وضعیت فعلی</small></div>
            @can('gold.sales.*')<div class="hera-panel hera-kpi"><div class="hera-kpi-top"><span class="hera-kpi-label">فروش قطعی امروز</span><span class="hera-kpi-icon" aria-hidden="true">▤</span></div><strong class="hera-kpi-value" dir="ltr">{{ number_format($stats['sales_today']) }}</strong><small class="hera-kpi-note">تعداد فروش ثبت‌شده در تاریخ امروز سیستم</small></div>@endcan
        </section>

        <div class="hera-page-grid">
            <section class="hera-panel hera-panel-pad" id="pieces-list" aria-labelledby="pieces-heading">
                <div class="hera-panel-heading"><div><h2 id="pieces-heading">موجودی قطعات</h2><p>جست‌وجو بر اساس شناسه یا نام کالا؛ فروش فقط از قطعه موجود</p></div><span class="hera-pill">{{ number_format($pieces->total()) }} نتیجه</span></div>
                <form method="get" action="{{ route('gold.pieces.index') }}" class="hera-search-form" role="search" aria-label="جست‌وجوی موجودی">
                    <input type="search" name="q" class="hera-input" value="{{ $search }}" maxlength="80" placeholder="نام کالا یا شناسه قطعه..." aria-label="نام کالا یا شناسه قطعه">
                    <select name="status" class="hera-select" aria-label="فیلتر وضعیت قطعه">
                        <option value="" @selected($status === '')>همه وضعیت‌ها</option>
                        <option value="available" @selected($status === 'available')>موجود</option>
                        <option value="reserved" @selected($status === 'reserved')>رزروشده</option>
                        <option value="sold" @selected($status === 'sold')>فروخته‌شده</option>
                    </select>
                    <button type="submit" class="hera-btn hera-btn-primary">جست‌وجو</button>
                    @if($search !== '' || $status !== '')<a href="{{ route('gold.pieces.index') }}#pieces-list" class="hera-btn">پاک‌کردن</a>@endif
                </form>
                <div class="hera-table-wrap mt-4">
                    <table class="hera-table">
                        <thead><tr><th scope="col">کالا / شناسه</th><th scope="col">وزن خالص</th><th scope="col">عیار</th><th scope="col">وضعیت</th><th scope="col">عملیات</th></tr></thead>
                        <tbody>
                            @forelse($pieces as $piece)
                                <tr>
                                    <td><span class="hera-primary-cell">{{ $piece->name }}</span><div class="hera-muted" dir="ltr" style="text-align:right">{{ $piece->sku }}</div><div class="hera-muted">{{ $piece->location }}</div></td>
                                    <td dir="ltr">{{ number_format((float) $piece->net_gold_weight_g, 3) }} g</td>
                                    <td dir="ltr">{{ $piece->fineness_per_mille }}</td>
                                    <td><span @class(['hera-pill','is-reserved'=>$piece->status==='reserved','is-sold'=>$piece->status==='sold'])>{{ ['available'=>'موجود','reserved'=>'رزرو','sold'=>'فروخته‌شده'][$piece->status] ?? 'غیرقابل فروش' }}</span></td>
                                    <td>
                                        <div class="hera-actions">
                                            @if(in_array($piece->status,['available','reserved'], true))
                                                @can('gold.sales.*')<a class="hera-btn hera-btn-small hera-btn-primary" href="{{ route('gold.sales.create',$piece->id) }}">فروش</a>@endcan
                                            @endif
                                            @can('gold.pieces.*')
                                                @if($piece->status==='available')<a class="hera-btn hera-btn-small" href="{{ route('gold.pieces.reserve',$piece->id) }}">رزرو</a>
                                                @elseif($piece->status==='reserved')<form method="post" action="{{ route('gold.pieces.release',$piece->id) }}">@csrf<button type="submit" class="hera-btn hera-btn-small">لغو رزرو</button></form>@endif
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5"><div class="hera-empty">@if($search!=='' || $status!=='')قطعه‌ای مطابق فیلتر پیدا نشد. @else هنوز قطعه‌ای ثبت نشده است. @endif</div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="hera-pagination">{{ $pieces->links() }}</div>
            </section>
            <div class="hera-page" style="gap:16px">
                <section class="hera-panel hera-panel-pad" aria-labelledby="quick-heading">
                    <div class="hera-panel-heading"><h2 id="quick-heading">دسترسی سریع</h2></div>
                    <div class="hera-quick-grid">
                        @can('gold.pieces.*')<a class="hera-quick-item" href="{{ route('gold.pieces.create') }}"><span aria-hidden="true">＋</span>ثبت قطعه</a>@endcan
                        @can('gold.sales.*')<a class="hera-quick-item" href="{{ route('gold.pieces.index',['status'=>'available']) }}#pieces-list"><span aria-hidden="true">▤</span>انتخاب برای فروش</a>@endcan
                        @can('customers.index')<a class="hera-quick-item" href="{{ route('customers.index') }}"><span aria-hidden="true">♧</span>مشتریان</a>@endcan
                        @can('gold.followups.*')<a class="hera-quick-item" href="{{ route('gold.followups.index') }}"><span aria-hidden="true">☷</span>پیگیری‌ها</a>@endcan
                    </div>
                </section>
                @can('gold.sales.*')
                    <section class="hera-panel hera-panel-pad" id="recent-deals" aria-labelledby="recent-heading">
                        <div class="hera-panel-heading"><div><h2 id="recent-heading">آخرین فروش‌های ثبت‌شده</h2><p>مبالغ به ریال است؛ تسویه در این نسخه ثبت نمی‌شود.</p></div></div>
                        @forelse($deals as $deal)
                            <div class="flex items-center justify-between gap-3 py-3" style="border-bottom:1px solid var(--hera-stroke)">
                                <div><a class="hera-link" href="{{ route('gold.sales.show',$deal->id) }}">معامله #{{ $deal->id }}</a><div class="hera-page-subtitle">{{ $deal->status === 'posted' ? 'قطعی' : $deal->status }}</div></div>
                                <div dir="ltr" style="font-variant-numeric:tabular-nums;font-size:12px">{{ preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', (string) $deal->total_rial) }} <span class="hera-kpi-unit">ریال</span></div>
                            </div>
                        @empty <div class="hera-empty">هنوز معامله‌ای ثبت نشده است.</div>
                        @endforelse
                    </section>
                @endcan
            </div>
        </div>
    </div>
</x-gold-layout>
