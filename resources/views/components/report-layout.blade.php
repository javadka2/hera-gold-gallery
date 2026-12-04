<!DOCTYPE html>
<html data-theme="light" data-force-light lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? __('Report') }} | HERA</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <link rel="stylesheet" href="{{ asset('css/hera-tokens.css') }}?v=3">
    <link rel="stylesheet" href="{{ asset('css/hera-paper.css') }}?v=4">
    @stack('styles')
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=hera1">
</head>

<body class="printable hera-paper" dir="{{ app()->getLocale() == 'fa' ? 'rtl' : 'ltr' }}">

    <div class="hera-paper-toolbar">
        <span>{{ $title ?? __('Report') }}</span>
        <button type="button" onclick="window.print()">{{ app()->isLocale('fa') ? 'چاپ / ذخیره PDF' : 'Print / Save PDF' }}</button>
    </div>
    <main class="mx-auto">
        <div class="hera-paper-brand">
            <img src="{{ asset('images/logo.png') }}" alt="HERA | کمالی">
            <span>HERA | کمالی</span>
        </div>
        {{ $slot }}
    </main>

    @stack('scripts')
</body>

</html>
