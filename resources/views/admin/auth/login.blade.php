<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <x-pwa.meta />
    <title>Sign in — {{ config('app.name') }}</title>
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body>
    <main class="login-shell">
        <section class="login-brand">
            <div>
                <span class="brand-mark mb-2" aria-hidden="true">
                    <i class="fa-solid fa-wallet"></i>
                </span>
                <h1 class="h3 fw-semibold mb-2">{{ config('app.name') }}</h1>
                <p class="mb-0 text-white-50">Track daily spending, categories, and reports from one admin panel.</p>
            </div>
            <p class="mb-0 small text-white-50">Super admins and admins sign in with the account issued to them.</p>
        </section>

        <section class="login-panel">
            <div class="login-card">
                <h2 class="h4 fw-semibold mb-1">Sign in</h2>
                <p class="text-secondary small mb-3">Use your admin email and password.</p>

                @if (session('status'))
                    <div class="alert alert-success" role="status">{{ session('status') }}</div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.login.store') }}" novalidate>
                    @csrf

                    <div class="mb-2">
                        <label for="email" class="form-label">Email</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa-solid fa-envelope"></i></span>
                            <input
                                id="email"
                                name="email"
                                type="email"
                                value="{{ old('email') }}"
                                class="form-control @error('email') is-invalid @enderror"
                                autocomplete="username"
                                autofocus
                                required
                            >
                        </div>
                    </div>

                    <div class="mb-2">
                        <label for="password" class="form-label">Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa-solid fa-lock"></i></span>
                            <input
                                id="password"
                                name="password"
                                type="password"
                                class="form-control @error('password') is-invalid @enderror"
                                autocomplete="current-password"
                                required
                            >
                            <button class="btn btn-outline-secondary" type="button" id="toggle-password" aria-label="Show password">
                                <i class="fa-solid fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="form-check mb-0">
                            <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1" @checked(old('remember'))>
                            <label class="form-check-label" for="remember">Remember me</label>
                        </div>
                        <a class="small" href="{{ route('admin.password.request') }}">Forgot password?</a>
                    </div>

                    <button class="btn btn-teal w-100" type="submit">Sign in</button>
                </form>
            </div>
        </section>
    </main>
    <x-pwa.install />
</body>
</html>
