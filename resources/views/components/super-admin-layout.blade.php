@props(['title' => __('Super-Admin Panel')])

@php
    $user = auth()->user();
    $isRtl = app()->getLocale() === 'fa';
    $hasCurrentWorkspace = $user
        ->fiscalYears()
        ->whereKey(getActiveFiscalYear())
        ->where('year', toEnglish(jdate('Y')))
        ->exists();
    $navigation = [
        [
            __('Dashboard'),
            route('management.dashboard'),
            request()->routeIs('management.dashboard'),
            'M4 13h6V4H4v9Zm0 7h6v-4H4v4Zm10 0h6v-9h-6v9Zm0-16v4h6V4h-6Z',
        ],
        [
            __('Fiscal years'),
            route('companies.index'),
            request()->routeIs('companies.*'),
            'M3 21h18M6 21V7l6-4 6 4v14M9 10h1m4 0h1M9 14h1m4 0h1',
        ],
        [
            __('Users'),
            route('users.index'),
            request()->routeIs('users.*'),
            'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm13 10v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75',
        ],
        [
            __('Roles'),
            route('roles.index'),
            request()->routeIs('roles.*'),
            'M12 3 4 7v5c0 5 3.4 8 8 9 4.6-1 8-4 8-9V7l-8-4Zm-3 9 2 2 4-4',
        ],
        [
            __('Permissions'),
            route('permissions.index'),
            request()->routeIs('permissions.*'),
            'M15 7a4 4 0 1 0-7.9 1H3v4h3v3h3v-3h2.1A4 4 0 0 0 15 7Z',
        ],
        [
            __('Activity log'),
            route('management.activity-logs.index'),
            request()->routeIs('management.activity-logs.*'),
            'M4 19V9m5 10V5m5 14v-7m5 7V3',
        ],
        [
            __('Settings'),
            route('management.settings'),
            request()->routeIs('management.settings'),
            'M12 15.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7ZM19 12h2M3 12h2m7-9v2m0 14v2m6.36-2.64-1.42-1.42M7.05 7.05 5.64 5.64m12.72 0-1.42 1.42M7.05 16.95l-1.41 1.41',
        ],
    ];
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf_token" content="{{ csrf_token() }}">
    <script>
        try {
            document.documentElement.setAttribute('data-theme', localStorage.getItem('theme') === 'dark' ? 'dark' : 'light')
        } catch (e) {}
    </script>
    <title>{{ $title }} | {{ __(config('app.name')) }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=hera1">
    <link rel="stylesheet" href="{{ asset('css/hera-tokens.css') }}?v=3">
    <link rel="stylesheet" href="{{ asset('css/hera-workspace.css') }}?v=7">
    <script src="{{ asset('js/hera-workspace.js') }}?v=4" defer></script>
    <script>try { document.documentElement.dataset.heraSidebar = localStorage.getItem('hera.sidebar') || 'expanded'; } catch (e) {}</script>
</head>

<body
    class="admin-shell min-h-screen overflow-x-hidden bg-[#f5f7f6] text-[#172033] antialiased dark:bg-slate-950 dark:text-slate-100"
    dir="{{ app()->getLocale() === 'fa' ? 'rtl' : 'ltr' }}">
    <div class="drawer hera-dashboard-drawer">
        <input id="management-drawer" type="checkbox" class="drawer-toggle">
        <div class="drawer-content min-h-screen">
            <x-header :title="$title" workspace="management" drawer-id="management-drawer" />
            <main class="relative w-full min-w-0 px-6 pb-7 pt-6 sm:px-6 sm:pt-10 lg:px-8 xl:px-10 xl:pb-10">
                {{ $slot }}</main>
            <footer
                class="flex w-full flex-wrap justify-between gap-2 border-t border-slate-200 px-4 py-5 text-[10px] text-slate-400 sm:px-6 xl:px-8 dark:border-slate-800">
                <span>{{ __(config('app.name')) }} · {{ __('Version') }}
                    {{ localizeNumber(config('app.version')) }}</span><span>{{ __('Super-Admin Panel') }}</span>
            </footer>
        </div>
        <div class="drawer-side z-50">
            <label for="management-drawer" aria-label="{{ __('Close') }}" class="drawer-overlay"></label>
            <aside id="management-sidebar" class="hera-shared-sidebar relative flex min-h-full w-[min(18rem,calc(100vw-1rem))] flex-col overflow-y-auto shadow-2xl" aria-label="{{ __('Super-Admin navigation') }}">
                <div class="relative flex h-20 items-center gap-3 border-b border-white/10 mr-1">
                    <a href="{{ route('management.dashboard') }}" class="flex min-w-0 flex-1 items-center gap-3 mt-2">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-white shadow-lg shadow-emerald-950/30">
                            <img src="/images/logo.png" alt="HERA | کمالی" class="object-contain" style="width: 40px; height: 36px;">
                        </span>
                        <span class="hera-brand-copy min-w-0">
                            <strong class="block truncate text-xl font-extrabold text-white">{{ __(config('app.name')) }}</strong>
                            <span class="mt-0.5 block text-[11px] text-slate-400">{{ __('Super-Admin Panel') }}</span>
                        </span>
                    </a>
                    <label for="management-drawer" class="grid h-9 w-9 place-items-center rounded-lg text-slate-400 hover:bg-white/10 hera-mobile-control" aria-controls="management-sidebar" aria-label="{{ __('Close') }}">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" d="m6 6 12 12M18 6 6 18" />
                        </svg>
                    </label>
                </div>
                <x-hera-mode-links workspace="management" />
                <nav class="scrollbar relative flex-1 px-4" aria-label="{{ __('Super-Admin navigation') }}">
                    <ul class="space-y-1.5 mt-2">
                        @foreach ($navigation as [$label, $url, $active, $icon])
                            <li><a href="{{ $url }}" @class([
                                'relative mb-1 flex min-h-12 items-center gap-3 rounded-xl px-3 text-sm font-medium transition before:absolute before:-start-4 before:h-7 before:w-1 before:rounded-e-full',
                                'bg-white/10 text-white before:bg-[#16a394]' => $active,
                                'text-slate-400 before:bg-transparent hover:bg-white/5 hover:text-white' => !$active,
                            ]) title="{{ $label }}" @if ($active) aria-current="page" @endif>
                                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}" />
                                    </svg><span>{{ $label }}</span>
                                </a></li>
                        @endforeach
                    </ul>
                </nav>
                <div class="hera-management-bottom relative m-4 rounded-2xl border border-white/10 bg-white/5 p-4">
                    <div class="mb-3 flex items-center justify-between text-xs">
                        <span class="text-slate-400">{{ __('Service health') }}</span>
                        <span class="flex items-center gap-1.5 text-emerald-300"><i class="h-2 w-2 rounded-full bg-emerald-400"></i>{{ __('Stable') }}</span>
                    </div>
                    <a href="{{ $hasCurrentWorkspace ? route('home') : route('management.dashboard') }}" class="flex items-center gap-3 border-t border-white/10 pt-3 transition">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-white/10 text-sm font-bold text-white">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                        <span class="min-w-0 flex-1"><strong class="block truncate text-xs text-white">{{ $user->name }}</strong><span class="mt-1 block text-[10px] text-slate-500">{{ __('Go to workspace') }}</span></span>
                        <svg class="h-4 w-4 text-slate-500 rtl:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" d="m9 18 6-6-6-6" />
                        </svg>
                    </a>
                </div>
            </aside>
        </div>
    </div>
    @stack('scripts')
    @stack('footer')
</body>

</html>
