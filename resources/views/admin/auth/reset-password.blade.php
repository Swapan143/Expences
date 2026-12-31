<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <x-theme.boot />
    <x-pwa.meta />
    <title>Reset password — {{ config('app.name') }}</title>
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
                <p class="login-brand-copy">Choose a new password for your admin account.</p>
            </div>
        </section>

        <section class="login-panel">
            <div class="login-card">
                <p class="login-card-kicker">Account recovery</p>
                <h2 class="login-card-title">Reset password</h2>
                <p class="login-card-copy">Use at least 8 characters.</p>

                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.password.update') }}" novalidate>
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">

                    <div class="login-field">
                        <label for="email" class="form-label">Email</label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email', $email) }}"
                            class="form-control @error('email') is-invalid @enderror"
                            autocomplete="username"
                            required
                        >
                    </div>

                    <div class="login-field">
                        <label for="password" class="form-label">New password</label>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            class="form-control @error('password') is-invalid @enderror"
                            autocomplete="new-password"
                            required
                        >
                    </div>

                    <div class="login-field">
                        <label for="password_confirmation" class="form-label">Confirm password</label>
                        <input
                            id="password_confirmation"
                            name="password_confirmation"
                            type="password"
                            class="form-control"
                            autocomplete="new-password"
                            required
                        >
                    </div>

                    <button class="btn btn-teal w-100 login-submit" type="submit">Update password</button>
                </form>
            </div>
        </section>
    </main>
    <x-pwa.install />
</body>
</html>
