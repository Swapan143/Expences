<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <x-theme.boot />
    <x-pwa.meta />
    <title>Offline — {{ config('app.name') }}</title>
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body class="offline-shell">
    <main class="offline-card">
        <span class="brand-mark mb-3" aria-hidden="true">
            <i class="fa-solid fa-wallet"></i>
        </span>
        <h1 class="h4 fw-semibold mb-2">You're offline</h1>
        <p class="text-secondary mb-3">Reconnect to record expenses and open reports. The app will work again as soon as the phone has internet.</p>
        <button class="btn btn-teal" type="button" onclick="window.location.reload()">Try again</button>
    </main>
</body>
</html>
