<div class="mb-4">
    <a class="small text-decoration-none" href="{{ route('admin.users.index') }}">
        <i class="fa-solid fa-arrow-left me-1"></i>
        Back to users
    </a>
</div>

<div class="panel-card p-3 p-lg-4">
    <h2 class="h4 mb-4">{{ $heading }}</h2>

    <form method="POST" action="{{ $account->exists ? route('admin.users.update', $account) : route('admin.users.store') }}">
        @csrf
        @if ($account->exists)
            @method('PUT')
        @endif

        <div class="row g-3">
            <div class="col-md-6">
                <label for="name" class="form-label">Name</label>
                <input
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name', $account->name) }}"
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
                    value="{{ old('email', $account->email) }}"
                    class="form-control @error('email') is-invalid @enderror"
                    maxlength="255"
                    required
                    autocomplete="off"
                >
                @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-md-6">
                <label for="password" class="form-label">Password</label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    class="form-control @error('password') is-invalid @enderror"
                    autocomplete="new-password"
                    @required(! $account->exists)
                >
                <div class="form-text">{{ $account->exists ? 'Leave blank to keep the current password.' : 'At least 8 characters.' }}</div>
                @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-md-6">
                <label for="password_confirmation" class="form-label">Confirm password</label>
                <input
                    id="password_confirmation"
                    name="password_confirmation"
                    type="password"
                    class="form-control"
                    autocomplete="new-password"
                    @required(! $account->exists)
                >
            </div>
            <div class="col-md-6">
                <label for="role" class="form-label">Role</label>
                <select id="role" name="role" class="form-select @error('role') is-invalid @enderror" required>
                    @foreach (\App\Enums\UserRole::cases() as $option)
                        <option value="{{ $option->value }}" @selected(old('role', $account->role->value) === $option->value)>
                            {{ $option->label() }}
                        </option>
                    @endforeach
                </select>
                @error('role')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-md-6">
                <label for="status" class="form-label">Status</label>
                <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" required>
                    @foreach (\App\Enums\UserStatus::cases() as $option)
                        <option value="{{ $option->value }}" @selected(old('status', $account->status->value) === $option->value)>
                            {{ $option->label() }}
                        </option>
                    @endforeach
                </select>
                @error('status')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <button class="btn btn-teal mt-4" type="submit">{{ $submit }}</button>
    </form>
</div>
