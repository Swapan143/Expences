<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <x-pwa.meta />
    <title>@yield('title', 'Admin') — {{ config('app.name') }}</title>
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body>
    <div class="admin-shell d-flex">
        <x-admin.sidebar />

        <div class="admin-main">
            <x-admin.header :title="$__env->yieldContent('page', 'Dashboard')" />

            <main class="admin-content p-3">
                @if (session('status'))
                    <div @class([
                        'alert',
                        'alert-warning' => session('status_level') === 'warning',
                        'alert-success' => session('status_level') !== 'warning',
                    ]) role="status">{{ session('status') }}</div>
                @endif

                @yield('content')
            </main>

            <x-admin.footer />
        </div>
    </div>

    <x-admin.bottom-nav />
    <x-pwa.install />

    @stack('scripts')
</body>
</html>
