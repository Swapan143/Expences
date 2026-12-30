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
            <div>
                <span class="brand-mark mb-2" aria-hidden="true">
                    <i class="fa-solid fa-wallet"></i>
                </span>
                <h1 class="h3 fw-semibold mb-2">{{ config('app.name') }}</h1>
                <p class="mb-0 text-white-50">Choose a new password for your admin account.</p>
            </div>
        </section>

        <section class="login-panel">
            <div class="login-card">
                <h2 class="h4 fw-semibold mb-1">Reset password</h2>
                <p class="text-secondary small mb-3">Use at least 8 characters.</p>

                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.password.update') }}" novalidate>
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">

                    <div class="mb-2">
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

                    <div class="mb-2">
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

                    <div class="mb-3">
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

                    <button class="btn btn-teal w-100" type="submit">Update password</button>
                </form>
            </div>
        </section>
    </main>
    <x-pwa.install />
</body>
</html>
