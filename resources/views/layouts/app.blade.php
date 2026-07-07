@php
$appThemeHex = $siteOwner?->theme_color ?? '#b45309';
if (!preg_match('/^#[0-9a-fA-F]{6}$/', $appThemeHex)) $appThemeHex = '#b45309';
[$appR,$appG,$appB] = array_map(fn($x)=>hexdec($x), str_split(ltrim($appThemeHex,'#'),2));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', $siteName)</title>
    @if($siteOwner?->cafe_logo)
    <link rel="icon" type="image/png" href="{{ Storage::url($siteOwner->cafe_logo) }}">
    @else
    <link rel="icon" href="data:,">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
    :root {
        --app-theme: {{ $appThemeHex }};
        --app-r: {{ $appR }};
        --app-g: {{ $appG }};
        --app-b: {{ $appB }};
    }
    .app-theme-bg { background-color: var(--app-theme); }
    .app-theme-text { color: var(--app-theme); }
    .app-theme-btn { background-color: var(--app-theme); color: #fff; }
    .app-theme-btn:hover { filter: brightness(.88); }
    .app-theme-border { border-color: var(--app-theme); }
    </style>
    @stack('styles')
</head>
<body class="min-h-screen bg-stone-50 text-stone-900 antialiased">
    @yield('content')
    <script>window.BASE_URL = '{{ config('app.url') }}';</script>
    @stack('scripts')
</body>
</html>
