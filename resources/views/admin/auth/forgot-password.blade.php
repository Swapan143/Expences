<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <x-pwa.meta />
    <title>Forgot password — {{ config('app.name') }}</title>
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
                <p class="mb-0 text-white-50">We will email a reset link if the account is active.</p>
            </div>
        </section>

        <section class="login-panel">
            <div class="login-card">
                <h2 class="h4 fw-semibold mb-1">Forgot password</h2>
                <p class="text-secondary small mb-3">Enter the email on your admin account.</p>

                @if (session('status'))
                    <div class="alert alert-success" role="status">{{ session('status') }}</div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.password.email') }}" novalidate>
                    @csrf

                    <div class="mb-3">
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

                    <button class="btn btn-teal w-100" type="submit">Send reset link</button>
                </form>

                <p class="mb-0 mt-3 text-center">
                    <a class="small" href="{{ route('admin.login') }}">Back to sign in</a>
                </p>
            </div>
        </section>
    </main>
    <x-pwa.install />
</body>
</html>
