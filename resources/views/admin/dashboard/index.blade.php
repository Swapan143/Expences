@extends('layouts.admin')

@section('title', 'Dashboard')
@section('page', 'Dashboard')

@section('content')
    <div class="page-intro mb-3">
        <h2 class="h4 mb-1">Welcome, {{ auth()->user()->name }}</h2>
        <p class="text-secondary mb-0">Totals below are approved expenses only.</p>
    </div>

    @if ((int) $pendingCount > 0)
        <div class="alert alert-warning" role="status">
            {{ (int) $pendingCount }} {{ \Illuminate\Support\Str::plural('expense', (int) $pendingCount) }}
            awaiting approval ({{ $formatMoney($pendingTotal) }}).
            <a href="{{ route('admin.expenses.index', ['status' => 'pending']) }}">Review pending</a>
        </div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-sm-6 col-xl-4">
            @include('admin.dashboard.stat', [
                'accent' => 'orange',
                'icon' => 'fa-calendar-day',
                'label' => 'Today',
                'stat' => 'today',
                'value' => $formatMoney($todayTotal),
                'delta' => $todayDelta,
            ])
        </div>
        <div class="col-sm-6 col-xl-4">
            @include('admin.dashboard.stat', [
                'accent' => 'amber',
                'icon' => 'fa-clock-rotate-left',
                'label' => 'Yesterday',
                'stat' => 'yesterday',
                'value' => $formatMoney($yesterdayTotal),
            ])
        </div>
        <div class="col-sm-6 col-xl-4">
            @include('admin.dashboard.stat', [
                'accent' => 'brown',
                'icon' => 'fa-calendar',
                'label' => 'This month',
                'stat' => 'current-month',
                'value' => $formatMoney($currentMonthTotal),
                'delta' => $monthDelta,
            ])
        </div>
        <div class="col-sm-6 col-xl-4">
            @include('admin.dashboard.stat', [
                'accent' => 'gold',
                'icon' => 'fa-calendar-minus',
                'label' => 'Previous month',
                'stat' => 'previous-month',
                'value' => $formatMoney($previousMonthTotal),
            ])
        </div>
        <div class="col-sm-6 col-xl-4">
            @include('admin.dashboard.stat', [
                'accent' => 'deep',
                'icon' => 'fa-wallet',
                'label' => 'Total expenses',
                'stat' => 'overall',
                'value' => $formatMoney($overallTotal),
            ])
        </div>
        <div class="col-sm-6 col-xl-4">
            @include('admin.dashboard.stat', [
                'accent' => 'stone',
                'icon' => 'fa-tags',
                'label' => 'Total categories',
                'stat' => 'categories',
                'value' => $categoryCount,
            ])
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-lg-7">
            <section class="panel-card p-2">
                <h3 class="h6 mb-3">Monthly expenses · {{ $chartYear }}</h3>
                <div class="chart-box">
                    <canvas id="monthly-expense-chart" data-chart='@json($monthlyChart)'></canvas>
                </div>
            </section>
        </div>
        <div class="col-lg-5">
            <section class="panel-card p-2">
                <h3 class="h6 mb-3">Spending by category</h3>
                @if ($categoryChart['labels'] === [])
                    <x-empty-state icon="fa-solid fa-chart-pie" message="No expenses recorded this month." />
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
                <h3 class="h6 mb-3">Today's expense summary</h3>
                @if ($todayExpenses->isEmpty())
                    <x-empty-state icon="fa-solid fa-mug-saucer" message="No expenses recorded today." />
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
                <h3 class="h6 mb-3">Recent expenses</h3>
                @if ($recentExpenses->isEmpty())
                    <x-empty-state icon="fa-solid fa-receipt" message="No expenses recorded yet." />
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
