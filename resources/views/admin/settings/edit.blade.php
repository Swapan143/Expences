@extends('layouts.admin')

@section('title', 'Settings')
@section('page', 'Settings')

@section('content')
    <div class="mb-4">
        <h2 class="h3 mb-1">Settings</h2>
        <p class="text-secondary mb-0">The application name appears in the sidebar and page title. Amounts use the currency symbol.</p>
    </div>

    <div class="panel-card p-3 p-lg-4">
        <form method="POST" action="{{ route('admin.settings.update') }}">
            @csrf
            @method('PUT')

            <div class="row g-3">
                <div class="col-md-6">
                    <label for="app_name" class="form-label">Application name</label>
                    <input
                        id="app_name"
                        name="app_name"
                        type="text"
                        value="{{ old('app_name', $settings['app_name']) }}"
                        class="form-control @error('app_name') is-invalid @enderror"
                        maxlength="100"
                        required
                        autofocus
                    >
                    @error('app_name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-3">
                    <label for="currency_symbol" class="form-label">Currency symbol</label>
                    <input
                        id="currency_symbol"
                        name="currency_symbol"
                        type="text"
                        value="{{ old('currency_symbol', $settings['currency_symbol']) }}"
                        class="form-control @error('currency_symbol') is-invalid @enderror"
                        maxlength="8"
                        required
                    >
                    @error('currency_symbol')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-3">
                    <label for="currency_code" class="form-label">Currency code</label>
                    <input
                        id="currency_code"
                        name="currency_code"
                        type="text"
                        value="{{ old('currency_code', $settings['currency_code']) }}"
                        class="form-control @error('currency_code') is-invalid @enderror"
                        maxlength="3"
                        required
                    >
                    @error('currency_code')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <button class="btn btn-teal mt-4" type="submit">Save settings</button>
        </form>
    </div>
@endsection
