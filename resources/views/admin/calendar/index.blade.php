@extends('layouts.admin')

@section('title', 'Calendar')
@section('page', 'Calendar')

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
        <div>
            <h2 class="h3 mb-1">{{ $month->format('F Y') }}</h2>
            <p class="text-secondary mb-0">Approved spending by day. Pending items stay visible until a super admin decides.</p>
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
                    href="{{ route('admin.calendar.index', ['month' => $month->format('Y-m'), 'day' => $date]) }}"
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
                </a>
            @endforeach
        </div>
    </section>

    <section class="panel-card p-2">
        @if ($selected === null)
            <p class="text-secondary mb-0">Choose a day to see its expenses.</p>
        @else
            <h3 class="h6 mb-2">{{ $selected->format('l, d M Y') }}</h3>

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
@endsection
