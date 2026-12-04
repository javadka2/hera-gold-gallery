@props(['title' => 'HERA | گالری طلا'])
<!DOCTYPE html>
<html lang="fa" dir="rtl" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }}</title>
    <script>
        try { document.documentElement.setAttribute('data-theme', localStorage.getItem('theme') === 'dark' ? 'dark' : 'light'); }
        catch (e) { /* Browser storage may be disabled. */ }
    </script>
    @vite(['resources/css/app.css', 'resources/css/gold-retail.css', 'resources/js/app.js'])
</head>
<body class="hera-shell">
    <div class="hera-frame">
        <input type="checkbox" id="hera-nav-toggle" class="hera-nav-toggle" aria-label="نمایش منوی گالری">
        <label for="hera-nav-toggle" class="hera-overlay" aria-label="بستن منوی گالری"></label>
        <aside class="hera-sidebar" aria-label="منوی اصلی گالری">
            <div class="hera-brand">
                <span class="hera-brand-mark" aria-hidden="true">H</span>
                <div>
                    <strong>HERA <span>GOLD</span></strong>
                    <small>مدیریت گالری طلا</small>
                </div>
                <label for="hera-nav-toggle" class="hera-sidebar-close" aria-label="بستن منو">×</label>
            </div>
            <div class="hera-nav-heading">محیط گالری</div>
            <nav class="hera-nav">
                @include('gold.partials.navigation')
            </nav>
            <div class="hera-sidebar-bottom">
                <span class="hera-test-dot" aria-hidden="true"></span>
                <div><strong>نسخه آزمایشی 0.1</strong><small>فقط برای تست با داده ساختگی</small></div>
            </div>
        </aside>
        <div class="hera-workspace">
            <header class="hera-topbar">
                <div class="hera-topbar-leading">
                    <label for="hera-nav-toggle" class="hera-menu-toggle" aria-label="بازکردن منوی گالری">☰</label>
                    <div class="hera-topbar-title"><strong>فضای کاری گالری</strong><small>{{ config('active-company-name', 'گالری آزمایشی') }} @if(config('active-company-fiscal-year')) · {{ config('active-company-fiscal-year') }} @endif</small></div>
                </div>
                <div class="hera-topbar-actions">
                    <details class="hera-company-switcher">
                        <summary aria-label="شرکت و سال مالی فعال">{{ config('active-company-name', 'شرکت آزمایشی') }} · {{ config('active-company-fiscal-year', 'سال مالی') }}</summary>
                        <div class="hera-company-list">
                            @foreach(auth()->user()->accessibleCompanies()->orderByDesc('fiscal_year')->get() as $company)
                                <a href="{{ route('change-company', ['company' => $company]) }}">{{ $company->name }} · {{ $company->fiscal_year }}</a>
                            @endforeach
                        </div>
                    </details>
                    <label class="hera-theme-switch" aria-label="تغییر حالت روشن و تیره"><input type="checkbox" value="dark" class="theme-controller"><span aria-hidden="true">◐</span></label>
                    @can('gold.settings.*')<a href="{{ route('gold.settings.index') }}" class="hera-topbar-link">تنظیمات</a>@endcan
                    <span class="hera-user">{{ auth()->user()->name ?? 'کاربر' }}</span>
                    <a href="{{ route('logout') }}" class="hera-topbar-link">خروج</a>
                </div>
            </header>
            <x-impersonation-banner />
            <main id="main-content" class="hera-content">
                {{ $slot }}
            </main>
            <footer class="hera-footer">HERA · محیط آزمایشی خرده‌فروشی طلا · برای معاملات واقعی استفاده نشود</footer>
        </div>
    </div>
    @stack('scripts')
    @stack('footer')
</body>
</html>
