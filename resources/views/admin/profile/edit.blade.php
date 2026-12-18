@extends('layouts.admin')

@section('title', 'Profile')
@section('page', 'Profile')

@section('content')
    <div class="mb-2">
        <h2 class="h3 mb-1">Profile</h2>
        <p class="text-secondary mb-0">Update your name, email, and password. Changing email or password needs your current password.</p>
    </div>

    <div class="panel-card p-2">
        <form method="POST" action="{{ route('admin.profile.update') }}">
            @csrf
            @method('PUT')

            <div class="row g-3">
                <div class="col-md-6">
                    <label for="name" class="form-label">Name</label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        value="{{ old('name', $user->name) }}"
                        class="form-control @error('name') is-invalid @enderror"
                        maxlength="255"
                        required
                        autofocus
                    >
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-6">
                    <label for="email" class="form-label">Email</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email', $user->email) }}"
                        class="form-control @error('email') is-invalid @enderror"
                        maxlength="255"
                        required
                        autocomplete="username"
                    >
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-4">
                    <label for="current_password" class="form-label">Current password</label>
                    <input
                        id="current_password"
                        name="current_password"
                        type="password"
                        class="form-control @error('current_password') is-invalid @enderror"
                        autocomplete="current-password"
                    >
                    @error('current_password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-4">
                    <label for="password" class="form-label">New password</label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        class="form-control @error('password') is-invalid @enderror"
                        autocomplete="new-password"
                    >
                    <div class="form-text">Leave blank to keep the current password.</div>
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-4">
                    <label for="password_confirmation" class="form-label">Confirm new password</label>
                    <input
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        class="form-control"
                        autocomplete="new-password"
                    >
                </div>
            </div>

            <button class="btn btn-teal mt-4" type="submit">Save profile</button>
        </form>
    </div>
@endsection
