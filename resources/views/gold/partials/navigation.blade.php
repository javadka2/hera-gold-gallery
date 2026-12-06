@canany(['gold.pieces.*', 'gold.pieces.index'])
    <a href="{{ route('gold.pieces.index') }}" @class(['hera-nav-item', 'is-active' => request()->routeIs('gold.pieces.index') && !request()->has('status')]) @if(request()->routeIs('gold.pieces.index') && !request()->has('status')) aria-current="page" @endif><span aria-hidden="true">▦</span> <span class="hera-nav-label">پیشخوان</span></a>
    <a href="{{ route('gold.pieces.index', ['status' => 'available']) }}#pieces-list" @class(['hera-nav-item', 'is-active' => request()->routeIs('gold.pieces.index') && request('status') === 'available'])><span aria-hidden="true">◇</span> <span class="hera-nav-label">موجودی و قطعات</span></a>
@endcanany
@canany(['gold.pieces.*', 'gold.pieces.create'])
    <a href="{{ route('gold.pieces.create') }}" @class(['hera-nav-item', 'is-active' => request()->routeIs('gold.pieces.create')])><span aria-hidden="true">＋</span> <span class="hera-nav-label">ثبت خرید قطعه</span></a>
@endcanany
@can('gold.sales.*')
    <a href="{{ route('gold.pieces.index', ['status' => 'available']) }}#pieces-list" @class(['hera-nav-item', 'is-active' => request()->routeIs('gold.sales.*')])><span aria-hidden="true">▤</span> <span class="hera-nav-label">فروش از موجودی</span> <small>نقد / چک / نسیه</small></a>
@endcan
<div class="hera-nav-separator"></div>
@can('gold.followups.*')
    <a href="{{ route('gold.followups.index') }}" @class(['hera-nav-item', 'is-active' => request()->routeIs('gold.followups.*')])><span aria-hidden="true">☷</span> <span class="hera-nav-label">پیگیری مشتریان</span></a>
@endcan
@can('gold.settings.*')
    <div class="hera-nav-separator"></div>
    <a href="{{ route('gold.settings.index') }}" @class(['hera-nav-item', 'is-active' => request()->routeIs('gold.settings.*')])><span aria-hidden="true">⚙</span> <span class="hera-nav-label">تنظیمات طلا</span></a>
@endcan
