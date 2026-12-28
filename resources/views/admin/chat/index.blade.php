@extends('layouts.admin')

@section('title', 'Chat')
@section('page', 'Chat')

@section('content')
    <div class="chat-shell panel-card">
        <aside class="chat-list" aria-label="Conversations">
            <h2 class="h6 px-3 pt-3 mb-2">Chat</h2>
            <p class="small text-secondary px-3 mb-2">Admins and super admins can message the team or one person.</p>
            <nav class="chat-people">
                @foreach ($people as $item)
                    @php
                        $href = $item['conversation']
                            ? route('admin.chat.show', $item['conversation'])
                            : route('admin.chat.with', $item['user']);
                    @endphp
                    <a
                        href="{{ $href }}"
                        @class(['chat-person', 'is-active' => $item['active']])
                    >
                        <span class="chat-person-mark" aria-hidden="true">
                            {{ strtoupper(substr($item['label'], 0, 1)) }}
                        </span>
                        <span class="chat-person-copy">
                            <span class="chat-person-name">{{ $item['label'] }}</span>
                            @if ($item['user'])
                                <span class="small text-secondary">{{ $item['user']->role->label() }}</span>
                            @else
                                <span class="small text-secondary">Everyone</span>
                            @endif
                        </span>
                        @if ($item['unread'] > 0)
                            <span class="chat-unread">{{ $item['unread'] }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>
        </aside>

        <section class="chat-pane">
            <header class="chat-pane-head">
                <div>
                    <h2 class="h6 mb-0">{{ $conversation->titleFor(auth()->user()) }}</h2>
                    <p class="small text-secondary mb-0">
                        @if ($conversation->type === \App\Enums\ConversationType::Team)
                            Team
                        @else
                            {{ $conversation->otherParticipant(auth()->user())?->role->label() }}
                        @endif
                    </p>
                </div>
            </header>

            <div id="chat-messages" class="chat-messages" data-empty="No messages yet. Say hello.">
                @forelse ($messages as $message)
                    @php
                        $mine = (int) $message->user_id === (int) auth()->id();
                    @endphp
                    <article
                        id="chat-message-{{ $message->id }}"
                        @class(['chat-bubble', 'is-mine' => $mine])
                    >
                        @unless ($mine)
                            <div class="chat-bubble-meta">{{ $message->author?->name ?? 'Someone' }}</div>
                        @endunless
                        <div class="chat-bubble-body">{{ $message->body }}</div>
                        <div class="chat-bubble-time">{{ $message->created_at?->format('H:i') }}</div>
                    </article>
                @empty
                    <p class="chat-empty text-secondary mb-0">No messages yet. Say hello.</p>
                @endforelse
            </div>

            <form
                id="chat-form"
                class="chat-composer"
                method="POST"
                action="{{ route('admin.chat.messages.store', $conversation) }}"
                data-poll="{{ route('admin.chat.messages.index', $conversation) }}"
                data-after="{{ $messages->last()?->id ?? 0 }}"
            >
                @csrf
                <label class="visually-hidden" for="chat-body">Message</label>
                <input
                    id="chat-body"
                    name="body"
                    type="text"
                    class="form-control @error('body') is-invalid @enderror"
                    maxlength="2000"
                    placeholder="Write a message"
                    autocomplete="off"
                    required
                >
                @error('body')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <button class="btn btn-teal" type="submit">Send</button>
            </form>
        </section>
    </div>
@endsection

@push('scripts')
    @vite('resources/js/chat.js')
@endpush
