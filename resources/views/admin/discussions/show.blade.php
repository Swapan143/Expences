@extends('layouts.admin')

@section('title', $discussion->title)
@section('page', 'Discussions')

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
        <a class="small text-decoration-none" href="{{ route('admin.discussions.index') }}">
            <i class="fa-solid fa-arrow-left me-1"></i>
            Back to discussions
        </a>
        @can('delete', $discussion)
            <form method="POST" action="{{ route('admin.discussions.destroy', $discussion) }}" onsubmit="return confirm('Delete this discussion?')">
                @csrf
                @method('DELETE')
                <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
            </form>
        @endcan
    </div>

    <section class="panel-card p-2 mb-3">
        <h2 class="h4 mb-1">{{ $discussion->title }}</h2>
        <p class="small text-secondary mb-2">
            {{ $discussion->author?->name ?? '—' }}
            · {{ $discussion->author?->role->label() }}
            · {{ $discussion->created_at?->format('d M Y H:i') }}
        </p>
        <p class="mb-0" style="white-space: pre-wrap">{{ $discussion->body }}</p>
    </section>

    <section class="panel-card p-2 mb-3">
        <h3 class="h6 mb-3">{{ $discussion->replies->count() }} {{ \Illuminate\Support\Str::plural('reply', $discussion->replies->count()) }}</h3>

        @forelse ($discussion->replies as $reply)
            <article class="border rounded p-2 mb-2">
                <p class="small text-secondary mb-1">
                    {{ $reply->author?->name ?? '—' }}
                    · {{ $reply->author?->role->label() }}
                    · {{ $reply->created_at?->format('d M Y H:i') }}
                </p>
                <p class="mb-0" style="white-space: pre-wrap">{{ $reply->body }}</p>
            </article>
        @empty
            <p class="text-secondary mb-0">No replies yet.</p>
        @endforelse
    </section>

    <section class="panel-card p-2">
        <h3 class="h6 mb-2">Reply</h3>
        <form method="POST" action="{{ route('admin.discussions.reply', $discussion) }}">
            @csrf
            <div class="mb-3">
                <label for="body" class="form-label">Message</label>
                <textarea id="body" name="body" rows="4" class="form-control @error('body') is-invalid @enderror" maxlength="5000" required>{{ old('body') }}</textarea>
                @error('body')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <button class="btn btn-teal" type="submit">Post reply</button>
        </form>
    </section>
@endsection
