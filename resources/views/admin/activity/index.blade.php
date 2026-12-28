@extends('layouts.admin')

@section('title', 'Activity')
@section('page', 'Activity')

@section('content')
    <div class="mb-2">
        <h2 class="h3 mb-1">Activity</h2>
        <p class="text-secondary mb-0">Who changed expenses, accounts, categories, and settings.</p>
    </div>

    <section class="panel-card p-2 mb-3">
        <form method="GET" action="{{ route('admin.activity.index') }}" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label for="action" class="form-label">Action</label>
                <select id="action" name="action" class="form-select">
                    <option value="">All</option>
                    @foreach ($actions as $option)
                        <option value="{{ $option->value }}" @selected($filters['action'] === $option->value)>{{ $option->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label for="user" class="form-label">User</label>
                <select id="user" name="user" class="form-select">
                    <option value="">All</option>
                    @foreach ($accounts as $account)
                        <option value="{{ $account->id }}" @selected((string) $filters['user'] === (string) $account->id)>{{ $account->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label for="type" class="form-label">Type</label>
                <select id="type" name="type" class="form-select">
                    <option value="">All</option>
                    @foreach ($subjectTypes as $subjectType)
                        <option value="{{ $subjectType }}" @selected($filters['type'] === $subjectType)>{{ str($subjectType)->headline() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label for="from" class="form-label">From</label>
                <input id="from" name="from" type="date" value="{{ $filters['from'] }}" class="form-control">
            </div>
            <div class="col-md-2">
                <label for="to" class="form-label">To</label>
                <input id="to" name="to" type="date" value="{{ $filters['to'] }}" class="form-control">
            </div>
            <div class="col-md-12 d-flex gap-2">
                <button class="btn btn-teal" type="submit">Filter</button>
                <a class="btn btn-outline-secondary" href="{{ route('admin.activity.index') }}">Reset</a>
            </div>
        </form>
    </section>

    <section class="panel-card p-2">
        @if ($logs->isEmpty())
            <p class="text-secondary mb-0">
                {{ $filters['action'] === '' && $filters['user'] === null && $filters['type'] === '' && $filters['from'] === '' && $filters['to'] === '' ? 'No activity recorded yet.' : 'No activity matches this filter.' }}
            </p>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>When</th>
                            <th>Who</th>
                            <th>Action</th>
                            <th>Type</th>
                            <th>What changed</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr>
                                <td class="text-nowrap">{{ $log->created_at?->format('d M Y H:i') }}</td>
                                <td>{{ $log->user?->name ?? '—' }}</td>
                                <td>
                                    <span class="badge {{ $log->action->badgeClass() }}">{{ $log->action->label() }}</span>
                                </td>
                                <td>{{ $log->subjectTypeLabel() }}</td>
                                <td>
                                    <div class="fw-semibold">{{ $log->description }}</div>
                                    @if ($log->propertyLines() !== [])
                                        <details class="small text-secondary mt-1">
                                            <summary>Details</summary>
                                            <ul class="mb-0 ps-3">
                                                @foreach ($log->propertyLines() as $line)
                                                    <li>{{ $line }}</li>
                                                @endforeach
                                            </ul>
                                        </details>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($logs->hasPages())
                <div class="mt-3">{{ $logs->links() }}</div>
            @endif
        @endif
    </section>
@endsection
