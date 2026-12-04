@can('gold.pieces.*')
    <a href="{{ route('gold.pieces.index') }}" @class(['hera-nav-item', 'is-active' => request()->routeIs('gold.pieces.index') && !request()->has('status')]) @if(request()->routeIs('gold.pieces.index') && !request()->has('status')) aria-current="page" @endif><span aria-hidden="true">▦</span> <span class="hera-nav-label">پیشخوان</span></a>
    <a href="{{ route('gold.pieces.index', ['status' => 'available']) }}#pieces-list" @class(['hera-nav-item', 'is-active' => request()->routeIs('gold.pieces.index') && request('status') === 'available'])><span aria-hidden="true">◇</span> <span class="hera-nav-label">موجودی و قطعات</span></a>
    <a href="{{ route('gold.pieces.create') }}" @class(['hera-nav-item', 'is-active' => request()->routeIs('gold.pieces.create')])><span aria-hidden="true">＋</span> <span class="hera-nav-label">ثبت خرید قطعه</span></a>
@endcan
@can('gold.sales.*')
    <a href="{{ route('gold.pieces.index', ['status' => 'available']) }}#pieces-list" @class(['hera-nav-item', 'is-active' => request()->routeIs('gold.sales.*')])><span aria-hidden="true">▤</span> <span class="hera-nav-label">فروش از موجودی</span> <small>نسیه</small></a>
@endcan
<div class="hera-nav-separator"></div>
@can('customers.index')
    <a class="hera-nav-item" href="{{ route('customers.index') }}"><span aria-hidden="true">♧</span> <span class="hera-nav-label">مشتریان و حساب‌ها</span></a>
@endcan
@can('gold.followups.*')
    <a href="{{ route('gold.followups.index') }}" @class(['hera-nav-item', 'is-active' => request()->routeIs('gold.followups.*')])><span aria-hidden="true">☷</span> <span class="hera-nav-label">پیگیری مشتریان</span></a>
@endcan
@can('reports.trial-balance')
    <a class="hera-nav-item" href="{{ route('reports.trial-balance') }}"><span aria-hidden="true">▥</span> <span class="hera-nav-label">گزارش مالی</span> <small>پیشرفته</small></a>
@endcan
@can('gold.settings.*')
    <div class="hera-nav-separator"></div>
    <a href="{{ route('gold.settings.index') }}" @class(['hera-nav-item', 'is-active' => request()->routeIs('gold.settings.*')])><span aria-hidden="true">⚙</span> <span class="hera-nav-label">تنظیمات طلا</span></a>
@endcan
@can('home.*')
    <a class="hera-nav-item" href="{{ route('home') }}"><span aria-hidden="true">↗</span> <span class="hera-nav-label">حسابداری عمومی</span></a>
@endcan
