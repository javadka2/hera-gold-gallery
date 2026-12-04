<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->isLocale('fa') ? 'rtl' : 'ltr' }}" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('code') · HERA</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=hera1">
    <link rel="stylesheet" href="{{ asset('css/hera-errors.css') }}?v=4">
    <script>try { document.documentElement.dataset.theme = localStorage.getItem('theme') === 'dark' ? 'dark' : 'light'; } catch (e) {}</script>
</head>
<body>
    <main class="hera-error-card">
        <img src="{{ asset('images/logo.png') }}" alt="HERA | کمالی" class="hera-error-logo">
        <p class="hera-error-brand">HERA | کمالی</p>
        <div class="hera-error-code" dir="ltr">@yield('code')</div>
        <h1>@yield('title')</h1>
        <p class="hera-error-message">@yield('message')</p>
        <a class="hera-error-home" href="{{ url('/') }}">{{ app()->isLocale('fa') ? 'بازگشت به صفحه اصلی' : 'Return to home' }}</a>
    </main>
</body>
</html>
