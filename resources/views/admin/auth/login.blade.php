<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <x-theme.boot />
    <x-pwa.meta />
    <title>Sign in — {{ config('app.name') }}</title>
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body>
    <main class="login-shell">
        <section class="login-brand">
            <div class="login-brand-content">
                <span class="brand-mark mb-3" aria-hidden="true">
                    <i class="fa-solid fa-wallet"></i>
                </span>
                <p class="login-kicker">Admin portal</p>
                <h1 class="login-brand-title">{{ config('app.name') }}</h1>
                <p class="login-brand-copy">Track daily spending, categories, and reports from one admin panel.</p>
                <ul class="login-highlights">
                    <li><i class="fa-solid fa-check" aria-hidden="true"></i> Approved totals at a glance</li>
                    <li><i class="fa-solid fa-check" aria-hidden="true"></i> Categories, reports, and activity</li>
                    <li><i class="fa-solid fa-check" aria-hidden="true"></i> Secure access for issued accounts</li>
                </ul>
            </div>
            <p class="login-brand-foot">Super admins and admins sign in with the account issued to them.</p>
        </section>

        <section class="login-panel">
            <div class="login-card">
                <p class="login-card-kicker">Welcome back</p>
                <h2 class="login-card-title">Sign in</h2>
                <p class="login-card-copy">Use your admin email and password.</p>

                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.login.store') }}" novalidate>
                    @csrf

                    <div class="login-field">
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

                    <div class="login-field">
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

                    <div class="login-row">
                        <div class="form-check mb-0">
                            <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1" @checked(old('remember'))>
                            <label class="form-check-label" for="remember">Remember me</label>
                        </div>
                        <a class="login-link" href="{{ route('admin.password.request') }}">Forgot password?</a>
                    </div>

                    <button class="btn btn-teal w-100 login-submit" type="submit">Sign in</button>
                </form>
            </div>
        </section>
    </main>
    <x-app-toast />
    <x-pwa.install />
</body>
</html>
