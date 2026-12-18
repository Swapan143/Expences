<div class="mb-2">
    <a class="small text-decoration-none" href="{{ route('admin.expenses.index') }}">
        <i class="fa-solid fa-arrow-left me-1"></i>
        Back to expenses
    </a>
</div>

<div class="panel-card p-2">
    <h2 class="h5 mb-2">{{ $heading }}</h2>

    @if ($expense->exists && $expense->isApproved())
        <div class="alert alert-success" role="status">This expense is approved and already counts in reports.</div>
    @elseif ($expense->exists && $expense->isPending())
        <div class="alert alert-warning" role="status">This expense is waiting for a super admin to approve it.</div>
    @elseif ($expense->exists && $expense->isRejected())
        <div class="alert alert-danger" role="status">
            This expense was rejected{{ $expense->rejection_reason ? ': '.$expense->rejection_reason : '.' }}
            Saving it again sends it back for approval.
        </div>
    @elseif (! $expense->exists && ! auth()->user()->isSuperAdmin())
        <div class="alert alert-warning" role="status">A super admin must approve this expense before it counts as final spending.</div>
    @endif

    @if ($categories->isEmpty())
        <div class="alert alert-warning" role="status">Add an active category before recording an expense.</div>
    @endif

    <form method="POST" action="{{ $expense->exists ? route('admin.expenses.update', $expense) : route('admin.expenses.store') }}" enctype="multipart/form-data">
        @csrf
        @if ($expense->exists)
            @method('PUT')
        @endif

        <div class="row g-3">
            <div class="col-md-4">
                <label for="expense_date" class="form-label">Date</label>
                <input
                    id="expense_date"
                    name="expense_date"
                    type="date"
                    value="{{ old('expense_date', $expense->expense_date?->toDateString()) }}"
                    max="{{ now()->toDateString() }}"
                    class="form-control @error('expense_date') is-invalid @enderror"
                    required
                >
                @error('expense_date')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-md-4">
                <label for="expense_category_id" class="form-label">Category</label>
                <select id="expense_category_id" name="expense_category_id" class="form-select @error('expense_category_id') is-invalid @enderror" required>
                    <option value="">Choose a category</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) old('expense_category_id', $expense->expense_category_id) === (string) $category->id)>
                            {{ $category->name }}{{ $category->status === \App\Enums\CategoryStatus::Active ? '' : ' (inactive)' }}
                        </option>
                    @endforeach
                </select>
                @error('expense_category_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-md-4">
                <label for="amount" class="form-label">Amount</label>
                <input
                    id="amount"
                    name="amount"
                    type="number"
                    value="{{ old('amount', $expense->amount) }}"
                    min="0.01"
                    max="9999999999.99"
                    step="0.01"
                    class="form-control @error('amount') is-invalid @enderror"
                    required
                >
                @error('amount')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-md-8">
                <label for="title" class="form-label">Title</label>
                <input
                    id="title"
                    name="title"
                    type="text"
                    value="{{ old('title', $expense->title) }}"
                    class="form-control @error('title') is-invalid @enderror"
                    maxlength="255"
                    required
                    autofocus
                >
                @error('title')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-md-4">
                <label for="payment_method" class="form-label">Payment method</label>
                <select id="payment_method" name="payment_method" class="form-select @error('payment_method') is-invalid @enderror" required>
                    @foreach (\App\Enums\PaymentMethod::cases() as $method)
                        <option value="{{ $method->value }}" @selected(old('payment_method', $expense->payment_method?->value) === $method->value)>
                            {{ $method->label() }}
                        </option>
                    @endforeach
                </select>
                @error('payment_method')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-12">
                <label for="description" class="form-label">Description</label>
                <textarea
                    id="description"
                    name="description"
                    rows="3"
                    class="form-control @error('description') is-invalid @enderror"
                    maxlength="1000"
                >{{ old('description', $expense->description) }}</textarea>
                @error('description')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-12">
                <label for="receipt" class="form-label">Receipt</label>
                <input
                    id="receipt"
                    name="receipt"
                    type="file"
                    accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf"
                    class="form-control @error('receipt') is-invalid @enderror"
                >
                <div class="form-text">JPG, PNG, WEBP, or PDF up to 2 MB. The file stays private.</div>
                @error('receipt')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                @if ($expense->receipt_path)
                    <div class="form-check mt-2">
                        <input class="form-check-input" type="checkbox" name="remove_receipt" id="remove_receipt" value="1" @checked(old('remove_receipt'))>
                        <label class="form-check-label" for="remove_receipt">Remove the current receipt</label>
                    </div>
                    <a class="small" href="{{ route('admin.expenses.receipt', $expense) }}">View current receipt</a>
                @endif
            </div>
        </div>

        <button class="btn btn-teal mt-4" type="submit" @disabled($categories->isEmpty())>{{ $submit }}</button>
    </form>
</div>
