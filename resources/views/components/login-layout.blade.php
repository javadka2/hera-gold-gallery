<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale() ?: 'en') }}" dir="{{ app()->isLocale('fa') ? 'rtl' : 'ltr' }}" data-theme="light" data-force-light="true">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#121212">
    <title>HERA | کمالی</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=hera1">
    <link rel="stylesheet" href="{{ asset('css/hera-tokens.css') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/hera-auth.css') }}?v=2">
</head>
<body class="hera-auth">
    <main class="hera-auth-shell">
        {{ $slot }}
    </main>
</body>
</html>
