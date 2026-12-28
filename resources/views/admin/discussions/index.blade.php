@extends('layouts.admin')

@section('title', 'Discussions')
@section('page', 'Discussions')

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
        <div>
            <h2 class="h3 mb-1">Discussions</h2>
            <p class="text-secondary mb-0">Admins and super admins can start a thread and reply.</p>
        </div>
        <a class="btn btn-teal" href="{{ route('admin.discussions.create') }}">
            <i class="fa-solid fa-plus me-1"></i>
            New discussion
        </a>
    </div>

    <section class="panel-card p-2">
        @if ($discussions->isEmpty())
            <p class="text-secondary mb-0">No discussions yet. Start one to talk through anything with the team.</p>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Topic</th>
                            <th>Started by</th>
                            <th class="text-end">Replies</th>
                            <th>Updated</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($discussions as $discussion)
                            <tr>
                                <td class="fw-semibold">
                                    <a class="text-decoration-none" href="{{ route('admin.discussions.show', $discussion) }}">{{ $discussion->title }}</a>
                                </td>
                                <td>
                                    {{ $discussion->author?->name ?? '—' }}
                                    <div class="small text-secondary">{{ $discussion->author?->role->label() }}</div>
                                </td>
                                <td class="text-end">{{ $discussion->replies_count }}</td>
                                <td>{{ $discussion->updated_at?->format('d M Y H:i') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($discussions->hasPages())
                <div class="mt-3">{{ $discussions->links() }}</div>
            @endif
        @endif
    </section>
@endsection
