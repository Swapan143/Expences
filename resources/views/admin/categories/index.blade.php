@extends('layouts.admin')

@section('title', 'Categories')
@section('page', 'Categories')

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h2 class="h3 mb-1">Categories</h2>
            <p class="text-secondary mb-0">Names stay unique. A category with expenses is deactivated instead of deleted.</p>
        </div>
        <a class="btn btn-teal" href="{{ route('admin.categories.create') }}">
            <i class="fa-solid fa-plus me-1"></i>
            New category
        </a>
    </div>

    <section class="panel-card p-3 p-lg-4 mb-3">
        <form method="GET" action="{{ route('admin.categories.index') }}" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label for="search" class="form-label">Search</label>
                <input id="search" name="search" type="search" value="{{ $search }}" class="form-control" maxlength="100">
            </div>
            <div class="col-md-3">
                <label for="status" class="form-label">Status</label>
                <select id="status" name="status" class="form-select">
                    <option value="">All</option>
                    @foreach ($statuses as $option)
                        <option value="{{ $option->value }}" @selected($status === $option->value)>{{ $option->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button class="btn btn-teal" type="submit">Filter</button>
                <a class="btn btn-outline-secondary" href="{{ route('admin.categories.index') }}">Reset</a>
            </div>
        </form>
    </section>

    <section class="panel-card p-3 p-lg-4">
        @if ($categories->isEmpty())
            <p class="text-secondary mb-0">
                {{ $search === '' && $status === '' ? 'No categories yet.' : 'No categories match this filter.' }}
            </p>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Description</th>
                            <th>Status</th>
                            <th class="text-end">Expenses</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($categories as $category)
                            <tr>
                                <td class="fw-semibold">{{ $category->name }}</td>
                                <td>{{ $category->description ? \Illuminate\Support\Str::limit($category->description, 80) : '—' }}</td>
                                <td>
                                    <span @class([
                                        'badge rounded-pill',
                                        'text-bg-success' => $category->status === \App\Enums\CategoryStatus::Active,
                                        'text-bg-secondary' => $category->status === \App\Enums\CategoryStatus::Inactive,
                                    ])>{{ $category->status->label() }}</span>
                                </td>
                                <td class="text-end" data-count="{{ $category->expenses_count }}">{{ $category->expenses_count }}</td>
                                <td class="text-end">
                                    <div class="d-flex justify-content-end gap-2">
                                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.categories.edit', $category) }}">Edit</a>
                                        <button
                                            class="btn btn-sm btn-outline-danger"
                                            type="button"
                                            data-bs-toggle="modal"
                                            data-bs-target="#deleteCategoryModal"
                                            data-delete-url="{{ route('admin.categories.destroy', $category) }}"
                                            data-category-name="{{ $category->name }}"
                                        >Delete</button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($categories->hasPages())
                <div class="mt-3">{{ $categories->links() }}</div>
            @endif
        @endif
    </section>

    <div class="modal fade" id="deleteCategoryModal" tabindex="-1" aria-labelledby="deleteCategoryTitle" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" id="deleteCategoryForm" class="modal-content">
                @csrf
                @method('DELETE')
                <div class="modal-header">
                    <h3 class="modal-title h5" id="deleteCategoryTitle">Delete category</h3>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-0" id="deleteCategoryMessage">A category that already has expenses is deactivated instead.</p>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-danger" type="submit">Delete</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.getElementById('deleteCategoryModal')?.addEventListener('show.bs.modal', (event) => {
            const button = event.relatedTarget;

            if (! button) {
                return;
            }

            document.getElementById('deleteCategoryForm').action = button.getAttribute('data-delete-url');
            document.getElementById('deleteCategoryMessage').textContent =
                'Delete ' + button.getAttribute('data-category-name') + '? A category that already has expenses is deactivated instead.';
        });
    </script>
@endpush
