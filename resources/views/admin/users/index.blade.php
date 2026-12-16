@extends('layouts.admin')

@section('title', 'Users')
@section('page', 'Users')

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h2 class="h3 mb-1">Users</h2>
            <p class="text-secondary mb-0">The last active super admin stays active. An account that recorded expenses is deactivated instead of deleted.</p>
        </div>
        <a class="btn btn-teal" href="{{ route('admin.users.create') }}">
            <i class="fa-solid fa-plus me-1"></i>
            New user
        </a>
    </div>

    <section class="panel-card p-3 p-lg-4 mb-3">
        <form method="GET" action="{{ route('admin.users.index') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label for="search" class="form-label">Search</label>
                <input id="search" name="search" type="search" value="{{ $search }}" class="form-control" maxlength="100">
            </div>
            <div class="col-md-3">
                <label for="role" class="form-label">Role</label>
                <select id="role" name="role" class="form-select">
                    <option value="">All</option>
                    @foreach ($roles as $option)
                        <option value="{{ $option->value }}" @selected($role === $option->value)>{{ $option->label() }}</option>
                    @endforeach
                </select>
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
            <div class="col-md-2 d-flex gap-2">
                <button class="btn btn-teal" type="submit">Filter</button>
                <a class="btn btn-outline-secondary" href="{{ route('admin.users.index') }}">Reset</a>
            </div>
        </form>
    </section>

    <section class="panel-card p-3 p-lg-4">
        @if ($accounts->isEmpty())
            <p class="text-secondary mb-0">
                {{ $search === '' && $role === '' && $status === '' ? 'No users yet.' : 'No users match this filter.' }}
            </p>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th class="text-end">Expenses</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($accounts as $account)
                            <tr>
                                <td class="fw-semibold">{{ $account->name }}</td>
                                <td>{{ $account->email }}</td>
                                <td>{{ $account->role->label() }}</td>
                                <td>
                                    <span @class([
                                        'badge rounded-pill',
                                        'text-bg-success' => $account->status === \App\Enums\UserStatus::Active,
                                        'text-bg-secondary' => $account->status === \App\Enums\UserStatus::Inactive,
                                    ])>{{ $account->status->label() }}</span>
                                </td>
                                <td class="text-end" data-count="{{ $account->created_expenses_count }}">{{ $account->created_expenses_count }}</td>
                                <td class="text-end">
                                    <div class="d-flex justify-content-end gap-2">
                                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.users.edit', $account) }}">Edit</a>
                                        <button
                                            class="btn btn-sm btn-outline-danger"
                                            type="button"
                                            data-bs-toggle="modal"
                                            data-bs-target="#deleteUserModal"
                                            data-delete-url="{{ route('admin.users.destroy', $account) }}"
                                            data-user-name="{{ $account->name }}"
                                        >Delete</button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($accounts->hasPages())
                <div class="mt-3">{{ $accounts->links() }}</div>
            @endif
        @endif
    </section>

    <div class="modal fade" id="deleteUserModal" tabindex="-1" aria-labelledby="deleteUserTitle" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" id="deleteUserForm" class="modal-content">
                @csrf
                @method('DELETE')
                <div class="modal-header">
                    <h3 class="modal-title h5" id="deleteUserTitle">Delete user</h3>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-0" id="deleteUserMessage">An account that recorded expenses is deactivated instead.</p>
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
        document.getElementById('deleteUserModal')?.addEventListener('show.bs.modal', (event) => {
            const button = event.relatedTarget;

            if (! button) {
                return;
            }

            document.getElementById('deleteUserForm').action = button.getAttribute('data-delete-url');
            document.getElementById('deleteUserMessage').textContent =
                'Delete ' + button.getAttribute('data-user-name') + '? An account that recorded expenses is deactivated instead.';
        });
    </script>
@endpush
