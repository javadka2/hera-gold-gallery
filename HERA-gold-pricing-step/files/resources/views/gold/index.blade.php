<x-gold-layout title="پیشخوان گالری | HERA">
    <div class="hera-page" dir="rtl">
        <div class="hera-page-header">
            <div>
                <span class="hera-eyebrow">مدیریت روزانه گالری</span>
                <h1 class="hera-page-title">انبار و پیشخوان طلا</h1>
                <p class="hera-page-subtitle">قطعات بر اساس دسته‌بندی، وزن، عیار و اجرت پیش‌فرض</p>
            </div>
            <div class="hera-actions">
                @can('gold.pieces.*')<a class="hera-btn hera-btn-primary" href="{{ route('gold.pieces.create') }}">＋ ثبت قطعه جدید</a>@endcan
                @can('gold.settings.*')<a class="hera-btn" href="{{ route('gold.settings.index') }}">تنظیمات قیمت و مالیات</a>@endcan
            </div>
        </div>
        <x-show-message-bags />

        <section class="hera-kpis" aria-label="شاخص‌های موجودی و فروش">
            <div class="hera-panel hera-kpi"><div class="hera-kpi-top"><span class="hera-kpi-label">قطعات قابل فروش</span><span class="hera-kpi-icon">◇</span></div><strong class="hera-kpi-value" dir="ltr">{{ number_format($stats['available']) }}</strong><small class="hera-kpi-note">قطعات موجود و رزروهای منقضی</small></div>
            <div class="hera-panel hera-kpi"><div class="hera-kpi-top"><span class="hera-kpi-label">وزن خالص قابل فروش</span><span class="hera-kpi-icon">≋</span></div><strong class="hera-kpi-value" dir="ltr">{{ number_format((float) $stats['available_weight_g'], 3) }} <span class="hera-kpi-unit">گرم</span></strong><small class="hera-kpi-note">جمع وزن واقعی قطعات موجود</small></div>
            <div class="hera-panel hera-kpi"><div class="hera-kpi-top"><span class="hera-kpi-label">قطعات رزروشده</span><span class="hera-kpi-icon">◷</span></div><strong class="hera-kpi-value" dir="ltr">{{ number_format($stats['reserved']) }}</strong><small class="hera-kpi-note">رزروهای فعال</small></div>
            @can('gold.sales.*')<div class="hera-panel hera-kpi"><div class="hera-kpi-top"><span class="hera-kpi-label">فروش قطعی امروز</span><span class="hera-kpi-icon">▤</span></div><strong class="hera-kpi-value" dir="ltr">{{ number_format($stats['sales_today']) }}</strong><small class="hera-kpi-note">تعداد فروش ثبت‌شده امروز</small></div>@endcan
        </section>

        <section class="hera-panel hera-panel-pad" id="pieces-list" aria-labelledby="pieces-heading">
            <div class="hera-panel-heading">
                <div><h2 id="pieces-heading">موجودی دسته‌بندی‌شده</h2><p>اجرت هر قطعه هنگام فروش به‌صورت خودکار پیشنهاد می‌شود.</p></div>
                <span class="hera-pill">{{ number_format($pieces->total()) }} قطعه</span>
            </div>
            <form method="get" action="{{ route('gold.pieces.index') }}" class="hera-search-form" role="search" aria-label="جست‌وجو و فیلتر انبار">
                <input type="search" name="q" class="hera-input" value="{{ $search }}" maxlength="80" placeholder="نام قطعه یا شناسه..." aria-label="جست‌وجوی قطعه">
                <select name="category_id" class="hera-select" aria-label="فیلتر دسته‌بندی">
                    <option value="">همه دسته‌بندی‌ها</option>
                    @foreach($categories as $category)<option value="{{ $category->id }}" @selected((string) $categoryId === (string) $category->id)>{{ $category->name }}</option>@endforeach
                </select>
                <select name="status" class="hera-select" aria-label="فیلتر وضعیت">
                    <option value="" @selected($status === '')>همه وضعیت‌ها</option>
                    <option value="available" @selected($status === 'available')>موجود</option>
                    <option value="reserved" @selected($status === 'reserved')>رزروشده</option>
                    <option value="sold" @selected($status === 'sold')>فروخته‌شده</option>
                </select>
                <button type="submit" class="hera-btn hera-btn-primary">اعمال فیلتر</button>
                @if($search !== '' || $status !== '' || $categoryId)<a href="{{ route('gold.pieces.index') }}#pieces-list" class="hera-btn">پاک‌کردن</a>@endif
            </form>

            @php $groupedPieces = $pieces->getCollection()->groupBy(fn ($item) => $item->category?->name ?? 'سایر'); @endphp
            <div class="hera-table-wrap mt-4">
                <table class="hera-table">
                    <thead><tr><th>نام قطعه / شناسه</th><th>وزن (گرم)</th><th>عیار</th><th>اجرت پیش‌فرض</th><th>وضعیت</th><th>عملیات</th></tr></thead>
                    <tbody>
                        @forelse($groupedPieces as $categoryName => $categoryPieces)
                            <tr class="hera-category-row"><th colspan="6"><span>{{ $categoryName }}</span><small>{{ number_format($categoryPieces->count()) }} قطعه در این صفحه</small></th></tr>
                            @foreach($categoryPieces as $piece)
                                @php
                                    $expiredReservation = $piece->status === 'reserved' && $piece->reserved_until?->isPast();
                                    $karat = \App\Domain\Gold\Exact::finenessToKarat((string) $piece->fineness_per_mille);
                                @endphp
                                <tr>
                                    <td><span class="hera-primary-cell">{{ $piece->name }}</span><div class="hera-muted" dir="ltr" style="text-align:right">{{ $piece->sku }}</div></td>
                                    <td dir="ltr">{{ number_format((float) $piece->net_gold_weight_g, 3) }}</td>
                                    <td dir="ltr">{{ rtrim(rtrim($karat, '0'), '.') }}</td>
                                    <td dir="ltr">{{ number_format((float) $piece->making_fee_percent, 2) }}٪</td>
                                    <td><span @class(['hera-pill', 'is-reserved' => $piece->status === 'reserved' && ! $expiredReservation, 'is-sold' => $piece->status === 'sold'])>{{ $expiredReservation ? 'رزرو منقضی؛ قابل فروش' : (['available' => 'موجود', 'reserved' => 'رزرو', 'sold' => 'فروخته‌شده'][$piece->status] ?? 'نامشخص') }}</span></td>
                                    <td><div class="hera-actions">
                                        @if(in_array($piece->status, ['available', 'reserved'], true))
                                            @can('gold.sales.*')<a class="hera-btn hera-btn-small hera-btn-primary" href="{{ route('gold.sales.create', $piece->id) }}">فروش</a>@endcan
                                        @endif
                                        @can('gold.pieces.*')
                                            @if($piece->status === 'available' || $expiredReservation)<a class="hera-btn hera-btn-small" href="{{ route('gold.pieces.reserve', $piece->id) }}">رزرو</a>
                                            @elseif($piece->status === 'reserved')<form method="post" action="{{ route('gold.pieces.release', $piece->id) }}">@csrf<button type="submit" class="hera-btn hera-btn-small">لغو رزرو</button></form>@endif
                                        @endcan
                                    </div></td>
                                </tr>
                            @endforeach
                        @empty
                            <tr><td colspan="6"><div class="hera-empty">هنوز قطعه‌ای در این فهرست ثبت نشده است.</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="hera-pagination">{{ $pieces->links() }}</div>
        </section>

        <div class="hera-page-grid">
            <section class="hera-panel hera-panel-pad" aria-labelledby="quick-heading">
                <div class="hera-panel-heading"><h2 id="quick-heading">دسترسی سریع</h2></div>
                <div class="hera-quick-grid">
                    @can('gold.pieces.*')<a class="hera-quick-item" href="{{ route('gold.pieces.create') }}"><span>＋</span>ثبت قطعه جدید</a>@endcan
                    @can('gold.sales.*')<a class="hera-quick-item" href="{{ route('gold.pieces.index', ['status' => 'available']) }}#pieces-list"><span>▤</span>انتخاب قطعه برای فروش</a>@endcan
                    @can('customers.index')<a class="hera-quick-item" href="{{ route('customers.index') }}"><span>♧</span>مشتریان</a>@endcan
                    @can('gold.followups.*')<a class="hera-quick-item" href="{{ route('gold.followups.index') }}"><span>☷</span>پیگیری‌ها</a>@endcan
                </div>
            </section>
            @can('gold.sales.*')
                <section class="hera-panel hera-panel-pad" id="recent-deals" aria-labelledby="recent-heading">
                    <div class="hera-panel-heading"><div><h2 id="recent-heading">آخرین فروش‌های ثبت‌شده</h2><p>مبالغ به تومان نمایش داده می‌شوند.</p></div></div>
                    @forelse($deals as $deal)
                        <div class="flex items-center justify-between gap-3 py-3" style="border-bottom:1px solid var(--hera-stroke)">
                            <div><a class="hera-link" href="{{ route('gold.sales.show', $deal->id) }}">معامله #{{ $deal->id }}</a><div class="hera-page-subtitle">{{ $deal->status === 'posted' ? 'قطعی' : $deal->status }}</div></div>
                            <div dir="ltr" style="font-variant-numeric:tabular-nums;font-size:12px">{{ number_format((int) \App\Domain\Gold\Exact::rialToToman((string) $deal->total_rial)) }} <span class="hera-kpi-unit">تومان</span></div>
                        </div>
                    @empty<div class="hera-empty">هنوز معامله‌ای ثبت نشده است.</div>@endforelse
                </section>
            @endcan
        </div>
    </div>
</x-gold-layout>
