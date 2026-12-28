@extends('layouts.admin')

@section('title', 'New discussion')
@section('page', 'Discussions')

@section('content')
    <div class="mb-2">
        <a class="small text-decoration-none" href="{{ route('admin.discussions.index') }}">
            <i class="fa-solid fa-arrow-left me-1"></i>
            Back to discussions
        </a>
    </div>

    <section class="panel-card p-2">
        <h2 class="h5 mb-2">New discussion</h2>
        <form method="POST" action="{{ route('admin.discussions.store') }}">
            @csrf
            <div class="mb-3">
                <label for="title" class="form-label">Title</label>
                <input id="title" name="title" type="text" value="{{ old('title') }}" class="form-control @error('title') is-invalid @enderror" maxlength="255" required>
                @error('title')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="mb-3">
                <label for="body" class="form-label">Message</label>
                <textarea id="body" name="body" rows="6" class="form-control @error('body') is-invalid @enderror" maxlength="5000" required>{{ old('body') }}</textarea>
                @error('body')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <button class="btn btn-teal" type="submit">Start discussion</button>
        </form>
    </section>
@endsection
