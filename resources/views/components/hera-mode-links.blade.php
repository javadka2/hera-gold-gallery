@props(['workspace' => 'accounting'])

<div class="hera-mode-links" aria-label="{{ app()->isLocale('fa') ? 'جابجایی محیط کاری' : 'Switch workspace' }}">
    @if (getActiveFiscalYear())
        @canany(['gold.pieces.*', 'gold.pieces.index'])
            <a href="{{ route('gold.pieces.index') }}" @if($workspace === 'gold') aria-current="page" @endif title="{{ app()->isLocale('fa') ? 'گالری طلا' : 'Gold gallery' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="m3 9 4-5h10l4 5-9 12L3 9Z M3 9h18M7 4l5 17 5-17" stroke-width="1.6" stroke-linejoin="round"/></svg><span>{{ app()->isLocale('fa') ? 'گالری طلا' : 'Gold gallery' }}</span></a>
        @endcanany
        @canany(['home.*', 'home'])
            <a href="{{ route('home') }}" @if($workspace === 'accounting') aria-current="page" @endif title="{{ app()->isLocale('fa') ? 'حسابداری' : 'Accounting' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><rect x="5" y="3" width="14" height="18" rx="2" stroke-width="1.6"/><path d="M8 7h8M8 11h2m4 0h2m-8 4h2m4 0h2" stroke-width="1.6" stroke-linecap="round"/></svg><span>{{ app()->isLocale('fa') ? 'حسابداری' : 'Accounting' }}</span></a>
        @endcanany
    @endif
    @can('access-super-admin-panel')
        <a href="{{ route('management.dashboard') }}" @if($workspace === 'management') aria-current="page" @endif title="{{ app()->isLocale('fa') ? 'مدیریت سامانه' : 'Administration' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="M12 3 4 7v5c0 5 4 8 8 9 4-1 8-4 8-9V7l-8-4Z M9 12l2 2 4-4" stroke-width="1.6" stroke-linejoin="round"/></svg><span>{{ app()->isLocale('fa') ? 'مدیریت سامانه' : 'Administration' }}</span></a>
    @endcan
</div>
