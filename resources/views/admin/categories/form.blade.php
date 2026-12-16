<div class="mb-4">
    <a class="small text-decoration-none" href="{{ route('admin.categories.index') }}">
        <i class="fa-solid fa-arrow-left me-1"></i>
        Back to categories
    </a>
</div>

<div class="panel-card p-3 p-lg-4">
    <h2 class="h4 mb-4">{{ $heading }}</h2>

    <form method="POST" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
        @csrf
        @if ($category->exists)
            @method('PUT')
        @endif

        <div class="mb-3">
            <label for="name" class="form-label">Name</label>
            <input
                id="name"
                name="name"
                type="text"
                value="{{ old('name', $category->name) }}"
                class="form-control @error('name') is-invalid @enderror"
                maxlength="255"
                required
                autofocus
            >
            @error('name')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="description" class="form-label">Description</label>
            <textarea
                id="description"
                name="description"
                rows="3"
                class="form-control @error('description') is-invalid @enderror"
                maxlength="1000"
            >{{ old('description', $category->description) }}</textarea>
            @error('description')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-4">
            <label for="status" class="form-label">Status</label>
            <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" required>
                @foreach (\App\Enums\CategoryStatus::cases() as $option)
                    <option value="{{ $option->value }}" @selected(old('status', $category->status->value) === $option->value)>
                        {{ $option->label() }}
                    </option>
                @endforeach
            </select>
            @error('status')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <button class="btn btn-teal" type="submit">{{ $submit }}</button>
    </form>
</div>
