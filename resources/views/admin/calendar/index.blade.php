@extends('layouts.admin')

@section('title', 'Calendar')
@section('page', 'Calendar')

@php
    $meetingDate = old('start_date', $selected?->toDateString() ?? now()->toDateString());
    $selectedAttendees = collect(old('attendee_ids', []))->map(fn ($id) => (string) $id);
@endphp

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
        <div>
            <h2 class="h3 mb-1">{{ $month->format('F Y') }}</h2>
            <p class="text-secondary mb-0">Click a date to schedule a meeting. Approved spending still shows on each day.</p>
        </div>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-secondary" href="{{ route('admin.calendar.index', ['month' => $previousMonth->format('Y-m')]) }}">
                <i class="fa-solid fa-chevron-left me-1"></i>
                {{ $previousMonth->format('M Y') }}
            </a>
            <a class="btn btn-outline-secondary" href="{{ route('admin.calendar.index') }}">This month</a>
            <a class="btn btn-outline-secondary" href="{{ route('admin.calendar.index', ['month' => $nextMonth->format('Y-m')]) }}">
                {{ $nextMonth->format('M Y') }}
                <i class="fa-solid fa-chevron-right ms-1"></i>
            </a>
        </div>
    </div>

    <section class="panel-card p-2 mb-3">
        <div class="expense-calendar">
            @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $weekday)
                <div class="expense-calendar-weekday">{{ $weekday }}</div>
            @endforeach

            @for ($blank = 0; $blank < $leadingBlanks; $blank++)
                <div class="expense-calendar-day is-empty" aria-hidden="true"></div>
            @endfor

            @foreach ($days as $date => $day)
                @php
                    $isSelected = $selected?->toDateString() === $date;
                    $isToday = $date === now()->toDateString();
                @endphp
                <a
                    href="{{ route('admin.calendar.index', ['month' => $month->format('Y-m'), 'day' => $date, 'meeting' => 1]) }}"
                    @class([
                        'expense-calendar-day',
                        'has-spend' => $day['approved'] > 0,
                        'is-selected' => $isSelected,
                        'is-today' => $isToday,
                    ])
                >
                    <span class="expense-calendar-date">{{ \Illuminate\Support\Carbon::parse($date)->format('j') }}</span>
                    @if ($day['approved'] > 0)
                        <span class="expense-calendar-total">{{ $day['label'] }}</span>
                    @else
                        <span class="expense-calendar-total text-secondary">—</span>
                    @endif
                    @if ($day['pending'] > 0)
                        <span class="expense-calendar-pending">{{ $day['pending'] }} pending</span>
                    @endif
                    @if ($day['meetings'] > 0)
                        <span class="expense-calendar-meetings">{{ $day['meetings'] }} {{ \Illuminate\Support\Str::plural('meeting', $day['meetings']) }}</span>
                    @endif
                </a>
            @endforeach
        </div>
    </section>

    <section class="panel-card p-2">
        @if ($selected === null)
            <p class="text-secondary mb-0">Choose a day to see its expenses and meetings.</p>
        @else
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                <h3 class="h6 mb-0">{{ $selected->format('l, d M Y') }}</h3>
                <button class="btn btn-sm btn-teal" type="button" data-bs-toggle="modal" data-bs-target="#scheduleMeetingModal">
                    Schedule meeting
                </button>
            </div>

            @if ($selectedMeetings->isNotEmpty())
                <h4 class="h6 text-secondary">Meetings</h4>
                <ul class="list-unstyled mb-3">
                    @foreach ($selectedMeetings as $meeting)
                        <li class="border rounded p-2 mb-2">
                            <div class="fw-semibold">{{ $meeting->title }}</div>
                            <div class="small text-secondary">
                                {{ $meeting->starts_at?->format('H:i') }} – {{ $meeting->ends_at?->format('d M Y H:i') }}
                                · {{ $meeting->creator?->name ?? '—' }}
                            </div>
                            <div class="small">Notify: {{ $meeting->attendees->pluck('name')->join(', ') ?: '—' }}</div>
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($selectedExpenses->isEmpty())
                <p class="text-secondary mb-0">No expenses on this day.</p>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Category</th>
                                <th>Added by</th>
                                <th>Status</th>
                                <th class="text-end">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($selectedExpenses as $expense)
                                <tr>
                                    <td class="fw-semibold">{{ $expense->title }}</td>
                                    <td>{{ $expense->category?->name ?? '—' }}</td>
                                    <td>{{ $expense->creator?->name ?? '—' }}</td>
                                    <td>
                                        <span class="badge {{ $expense->status->badgeClass() }}">{{ $expense->status->label() }}</span>
                                    </td>
                                    <td class="text-end">{{ $formatMoney($expense->amount) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @endif
    </section>

    <div
        class="modal fade"
        id="scheduleMeetingModal"
        tabindex="-1"
        aria-labelledby="scheduleMeetingTitle"
        aria-hidden="true"
        data-open="{{ $openMeetingModal ? '1' : '0' }}"
    >
        <div class="modal-dialog modal-lg">
            <form method="POST" action="{{ route('admin.meetings.store') }}" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h3 class="modal-title h5" id="scheduleMeetingTitle">Schedule meeting</h3>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="text-secondary small">Invites go out now. A reminder email is sent 30 minutes before the start time.</p>

                    <div class="mb-3">
                        <label for="title" class="form-label">Title</label>
                        <input id="title" name="title" type="text" value="{{ old('title') }}" class="form-control @error('title') is-invalid @enderror" maxlength="255" required>
                        @error('title')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="start_date" class="form-label">Start date</label>
                            <input id="start_date" name="start_date" type="date" value="{{ $meetingDate }}" class="form-control @error('start_date') is-invalid @enderror" required>
                            @error('start_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="start_time" class="form-label">Start time</label>
                            <input id="start_time" name="start_time" type="time" value="{{ old('start_time', '10:00') }}" class="form-control @error('start_time') is-invalid @enderror" required>
                            @error('start_time')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="end_date" class="form-label">End date</label>
                            <input id="end_date" name="end_date" type="date" value="{{ old('end_date', $meetingDate) }}" class="form-control @error('end_date') is-invalid @enderror" required>
                            @error('end_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="end_time" class="form-label">End time</label>
                            <input id="end_time" name="end_time" type="time" value="{{ old('end_time', '11:00') }}" class="form-control @error('end_time') is-invalid @enderror" required>
                            @error('end_time')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <fieldset class="mt-3">
                        <legend class="form-label fs-6">Notify employees</legend>
                        @error('attendee_ids')
                            <div class="text-danger small mb-2">{{ $message }}</div>
                        @enderror
                        <div class="meeting-employee-list">
                            @forelse ($employees as $employee)
                                <label class="meeting-employee">
                                    <input
                                        class="form-check-input"
                                        type="checkbox"
                                        name="attendee_ids[]"
                                        value="{{ $employee->id }}"
                                        @checked($selectedAttendees->contains((string) $employee->id))
                                    >
                                    <span>
                                        {{ $employee->name }}
                                        <span class="text-secondary">({{ $employee->role->label() }})</span>
                                    </span>
                                </label>
                            @empty
                                <p class="text-secondary mb-0">No active employees to notify.</p>
                            @endforelse
                        </div>
                    </fieldset>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-teal" type="submit">Save meeting</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        const meetingModal = document.getElementById('scheduleMeetingModal');

        if (meetingModal && meetingModal.dataset.open === '1' && window.bootstrap) {
            window.bootstrap.Modal.getOrCreateInstance(meetingModal).show();
        }
    </script>
@endpush
