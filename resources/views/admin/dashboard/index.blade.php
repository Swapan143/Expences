@extends('layouts.admin')

@section('title', 'Dashboard')
@section('page', 'Dashboard')

@section('content')
    <h2 class="h5 mb-0">Welcome, {{ auth()->user()->name }}</h2>
    <p class="text-secondary small mb-2">Totals below are approved expenses only.</p>

    @if ((int) $pendingCount > 0)
        <div class="alert alert-warning" role="status">
            {{ (int) $pendingCount }} {{ \Illuminate\Support\Str::plural('expense', (int) $pendingCount) }}
            awaiting approval ({{ $formatMoney($pendingTotal) }}).
            <a href="{{ route('admin.expenses.index', ['status' => 'pending']) }}">Review pending</a>
        </div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-sm-6 col-xl-4">
            <article class="stat-card">
                <p class="stat-label mb-1"><i class="fa-solid fa-calendar-day me-2"></i>Today</p>
                <p class="stat-value mb-0" data-stat="today">{{ $formatMoney($todayTotal) }}</p>
            </article>
        </div>
        <div class="col-sm-6 col-xl-4">
            <article class="stat-card">
                <p class="stat-label mb-1"><i class="fa-solid fa-clock-rotate-left me-2"></i>Yesterday</p>
                <p class="stat-value mb-0" data-stat="yesterday">{{ $formatMoney($yesterdayTotal) }}</p>
            </article>
        </div>
        <div class="col-sm-6 col-xl-4">
            <article class="stat-card">
                <p class="stat-label mb-1"><i class="fa-solid fa-calendar me-2"></i>This month</p>
                <p class="stat-value mb-0" data-stat="current-month">{{ $formatMoney($currentMonthTotal) }}</p>
            </article>
        </div>
        <div class="col-sm-6 col-xl-4">
            <article class="stat-card">
                <p class="stat-label mb-1"><i class="fa-solid fa-calendar-minus me-2"></i>Previous month</p>
                <p class="stat-value mb-0" data-stat="previous-month">{{ $formatMoney($previousMonthTotal) }}</p>
            </article>
        </div>
        <div class="col-sm-6 col-xl-4">
            <article class="stat-card">
                <p class="stat-label mb-1"><i class="fa-solid fa-wallet me-2"></i>Total expenses</p>
                <p class="stat-value mb-0" data-stat="overall">{{ $formatMoney($overallTotal) }}</p>
            </article>
        </div>
        <div class="col-sm-6 col-xl-4">
            <article class="stat-card">
                <p class="stat-label mb-1"><i class="fa-solid fa-tags me-2"></i>Total categories</p>
                <p class="stat-value mb-0" data-stat="categories">{{ $categoryCount }}</p>
            </article>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-lg-7">
            <section class="panel-card p-2">
                <h3 class="h6 mb-2">Monthly expenses · {{ $chartYear }}</h3>
                <div class="chart-box">
                    <canvas id="monthly-expense-chart" data-chart='@json($monthlyChart)'></canvas>
                </div>
            </section>
        </div>
        <div class="col-lg-5">
            <section class="panel-card p-2">
                <h3 class="h6 mb-2">Spending by category</h3>
                @if ($categoryChart['labels'] === [])
                    <p class="text-secondary mb-0">No expenses recorded this month.</p>
                @else
                    <div class="chart-box">
                        <canvas id="category-expense-chart" data-chart='@json($categoryChart)'></canvas>
                    </div>
                @endif
            </section>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-5">
            <section class="panel-card p-2">
                <h3 class="h6 mb-2">Today's expense summary</h3>
                @if ($todayExpenses->isEmpty())
                    <p class="text-secondary mb-0">No expenses recorded today.</p>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Category</th>
                                    <th class="text-end">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($todayExpenses as $expense)
                                    <tr>
                                        <td>{{ $expense->title }}</td>
                                        <td>{{ $expense->category?->name ?? 'Uncategorised' }}</td>
                                        <td class="text-end">{{ $formatMoney($expense->amount) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>
        <div class="col-lg-7">
            <section class="panel-card p-2">
                <h3 class="h6 mb-2">Recent expenses</h3>
                @if ($recentExpenses->isEmpty())
                    <p class="text-secondary mb-0">No expenses recorded yet.</p>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Title</th>
                                    <th>Category</th>
                                    <th>Method</th>
                                    <th class="text-end">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($recentExpenses as $expense)
                                    <tr>
                                        <td>{{ $expense->expense_date->format('d M Y') }}</td>
                                        <td>{{ $expense->title }}</td>
                                        <td>{{ $expense->category?->name ?? 'Uncategorised' }}</td>
                                        <td>{{ $expense->payment_method->label() }}</td>
                                        <td class="text-end">{{ $formatMoney($expense->amount) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>
    </div>
@endsection

@push('scripts')
    @vite('resources/js/dashboard.js')
@endpush
