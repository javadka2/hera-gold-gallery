@props([
    'title' => config('app.name'),
    'workspace' => 'accounting',
    'drawerId' => 'workspace-drawer',
])

@php
    $user = auth()->user();
    $workspaceLabel = match ($workspace) {
        'management' => app()->isLocale('fa') ? 'پنل مدیریت' : __('Management'),
        'gold' => app()->isLocale('fa') ? 'گالری طلا' : 'Gold gallery',
        default => app()->isLocale('fa') ? 'فضای حسابداری' : 'Accounting workspace',
    };
    $brandUrl = match ($workspace) {
        'management' => $user?->can('access-super-admin-panel') ? route('management.dashboard') : route('home'),
        'gold' => route('gold.pieces.index'),
        default => route('home'),
    };
    $userName = $user?->name ?? (app()->isLocale('fa') ? 'کاربر' : 'User');
@endphp

<header class="hera-topbar" data-hera-topbar>
    <div class="hera-topbar-leading">
        <a href="{{ $brandUrl }}" class="hera-topbar-logo" aria-label="HERA | کمالی">
            <img src="{{ asset('images/logo.png') }}" alt="HERA | کمالی">
        </a>

        <label for="{{ $drawerId }}" class="hera-topbar-mobile-menu hera-mobile-control" aria-label="{{ __('Menu') }}" aria-controls="{{ $workspace === 'management' ? 'management-sidebar' : ($workspace === 'gold' ? 'hera-sidebar' : 'workspace-mobile-menu') }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                <path d="M4 6.5h16M4 12h16M4 17.5h16" />
            </svg>
        </label>

        <x-hera-sidebar-controls />

        <div class="hera-topbar-heading">
            <span>{{ $workspaceLabel }}</span>
            <h1 title="{{ $title }}">{{ $title }}</h1>
        </div>
    </div>


    <div class="hera-topbar-actions">
        <label class="hera-topbar-icon-button hera-theme-toggle swap swap-rotate" aria-label="{{ __('Dark mode') }}" title="{{ app()->isLocale('fa') ? 'تغییر حالت روشن و تاریک' : 'Toggle light and dark mode' }}">
            <input type="checkbox" value="dark" class="theme-controller">
            <svg class="swap-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true">
                <circle cx="12" cy="12" r="4" />
                <path d="M12 2v2.2M12 19.8V22M4.93 4.93l1.56 1.56m11.02 11.02 1.56 1.56M2 12h2.2m15.6 0H22M4.93 19.07l1.56-1.56M17.51 6.49l1.56-1.56" />
            </svg>
            <svg class="swap-on" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M20.2 15.1A8.6 8.6 0 0 1 8.9 3.8 8.8 8.8 0 1 0 20.2 15.1Z" />
            </svg>
        </label>

        <details class="hera-topbar-dropdown hera-topbar-language">
            <summary aria-label="{{ app()->isLocale('fa') ? 'تغییر زبان' : 'Change language' }}">
                <span>{{ app()->isLocale('fa') ? 'FA' : 'EN' }}</span>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m7 10 5 5 5-5" /></svg>
            </summary>
            <div class="hera-topbar-dropdown-panel hera-topbar-language-panel">
                <form method="POST" action="{{ route('locale') }}">
                    @csrf
                    <input type="hidden" name="locale" value="fa">
                    <button type="submit" lang="fa" @if (app()->isLocale('fa')) aria-current="true" @endif>فارسی</button>
                </form>
                <form method="POST" action="{{ route('locale') }}">
                    @csrf
                    <input type="hidden" name="locale" value="en">
                    <button type="submit" lang="en" @if (app()->isLocale('en')) aria-current="true" @endif>English</button>
                </form>
            </div>
        </details>

        <details class="hera-topbar-dropdown hera-topbar-user">
            <summary aria-label="{{ $userName }}">
                <span class="hera-topbar-avatar">{{ mb_strtoupper(mb_substr($userName, 0, 1)) }}</span>
                <span class="hera-topbar-user-name">{{ $userName }}</span>
                <svg class="hera-topbar-user-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m7 10 5 5 5-5" /></svg>
            </summary>
            <div class="hera-topbar-dropdown-panel hera-topbar-user-panel">
                <a href="{{ route('logout') }}">{{ __('Logout') }}</a>
            </div>
        </details>
    </div>

    <x-impersonation-banner within-sticky-header />
</header>
