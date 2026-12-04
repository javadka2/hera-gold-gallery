@props(['title' => 'HERA | گالری طلا'])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->isLocale('fa') ? 'rtl' : 'ltr' }}" data-theme="light">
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
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=hera1">
    <link rel="stylesheet" href="{{ asset('css/hera-tokens.css') }}?v=3">
    <link rel="stylesheet" href="{{ asset('css/hera-workspace.css') }}?v=7">
    <script src="{{ asset('js/hera-workspace.js') }}?v=4" defer></script>
    <script>try { document.documentElement.dataset.heraSidebar = localStorage.getItem('hera.sidebar') || 'expanded'; } catch (e) {}</script>
</head>
<body class="hera-shell">
    <div class="hera-frame">
        <input type="checkbox" id="hera-nav-toggle" class="hera-nav-toggle" aria-label="نمایش منوی گالری">
        <label for="hera-nav-toggle" class="hera-overlay" aria-label="بستن منوی گالری"></label>
        <aside id="hera-sidebar" class="hera-sidebar hera-shared-sidebar" aria-label="منوی اصلی گالری">
            <div class="hera-brand">
                <img class="hera-brand-mark" src="{{ asset('images/logo.png') }}" alt="HERA | کمالی">
                <div>
                    <strong>HERA <span>کمالی</span></strong>
                    <small>مدیریت گالری طلا</small>
                </div>
                <label for="hera-nav-toggle" class="hera-sidebar-close" aria-label="بستن منو">×</label>
            </div>
            <x-hera-mode-links workspace="gold" />
            <div class="hera-nav-heading">محیط گالری</div>
            <nav class="hera-nav">
                @include('gold.partials.navigation')
            </nav>
            <div class="hera-sidebar-bottom">
                <span class="hera-test-dot" aria-hidden="true"></span>
                <div><strong>نسخه آزمایشی 0.6</strong><small>فقط برای تست با داده ساختگی</small></div>
            </div>
        </aside>
        <div class="hera-workspace">
            <x-header :title="$title" workspace="gold" drawer-id="hera-nav-toggle" />
            <main id="main-content" class="hera-content">
                {{ $slot }}
            </main>
            <footer class="hera-footer">طلافروشی HERA(کمالی)</footer>
        </div>
    </div>
    @stack('scripts')
    @stack('footer')
</body>
</html>
