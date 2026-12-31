<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <x-theme.boot />
    <x-pwa.meta />
    <title>Forgot password — {{ config('app.name') }}</title>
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
                <p class="login-brand-copy">We will email a reset link if the account is active.</p>
            </div>
        </section>

        <section class="login-panel">
            <div class="login-card">
                <p class="login-card-kicker">Account recovery</p>
                <h2 class="login-card-title">Forgot password</h2>
                <p class="login-card-copy">Enter the email on your admin account.</p>

                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.password.email') }}" novalidate>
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

                    <button class="btn btn-teal w-100 login-submit" type="submit">Send reset link</button>
                </form>

                <p class="mb-0 mt-3 text-center">
                    <a class="login-link" href="{{ route('admin.login') }}">Back to sign in</a>
                </p>
            </div>
        </section>
    </main>
    <x-app-toast />
    <x-pwa.install />
</body>
</html>
