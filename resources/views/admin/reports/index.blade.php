@extends('layouts.admin')

@section('title', $type->label().' report')
@section('page', 'Reports')

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
        <div>
            <h2 class="h3 mb-1">{{ $type->label() }} expense report</h2>
            <p class="text-secondary mb-0">Totals follow the filters. The CSV includes every matching expense.</p>
        </div>
        <div class="d-flex flex-wrap gap-2 no-print">
            <a class="btn btn-outline-secondary" href="{{ route('admin.reports.export', ['type' => $type->value, 'from' => $filters['from'], 'to' => $filters['to'], 'category' => $filters['category'], 'payment_method' => $filters['payment_method']]) }}">
                <i class="fa-solid fa-file-csv me-1"></i>
                Download CSV
            </a>
            <button class="btn btn-outline-secondary" id="print-report" type="button">
                <i class="fa-solid fa-print me-1"></i>
                Print
            </button>
        </div>
    </div>

    <section class="panel-card p-2 mb-3 no-print">
        <form method="GET" action="{{ route('admin.reports.index') }}" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label for="type" class="form-label">Report</label>
                <select id="type" name="type" class="form-select">
                    @foreach ($types as $option)
                        <option value="{{ $option->value }}" @selected($type === $option)>{{ $option->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label for="category" class="form-label">Category</label>
                <select id="category" name="category" class="form-select">
                    <option value="">All</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected($filters['category'] === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label for="payment_method" class="form-label">Payment method</label>
                <select id="payment_method" name="payment_method" class="form-select">
                    <option value="">All</option>
                    @foreach ($paymentMethods as $method)
                        <option value="{{ $method->value }}" @selected($filters['payment_method'] === $method->value)>{{ $method->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label for="from" class="form-label">From</label>
                <input id="from" name="from" type="date" value="{{ $filters['from'] }}" class="form-control">
            </div>
            <div class="col-md-4">
                <label for="to" class="form-label">To</label>
                <input id="to" name="to" type="date" value="{{ $filters['to'] }}" class="form-control">
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button class="btn btn-teal" type="submit">Filter</button>
                <a class="btn btn-outline-secondary" href="{{ route('admin.reports.index', ['type' => $type->value]) }}">Reset</a>
            </div>
        </form>
    </section>

    <section class="row g-3 mb-2">
        <div class="col-sm-6 col-lg-4">
            <article class="stat-card">
                <div class="stat-label">Total</div>
                <div class="stat-value" data-report-total="{{ number_format((float) $total, 2, '.', '') }}">{{ $formatMoney($total) }}</div>
            </article>
        </div>
        <div class="col-sm-6 col-lg-4">
            <article class="stat-card">
                <div class="stat-label">Expenses</div>
                <div class="stat-value" data-report-count="{{ $count }}">{{ $count }}</div>
            </article>
        </div>
    </section>

    <section class="panel-card p-2 mb-2">
        <h3 class="h6 mb-2">Settlement</h3>
        <p class="text-secondary small mb-2">Everyone splits this total equally. A person who paid more than that share receives the difference.</p>
        @if ($settlement === [])
            <p class="text-secondary mb-0">No people to settle.</p>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Person</th>
                            <th class="text-end">Paid</th>
                            <th class="text-end">Equal share</th>
                            <th class="text-end">Receives</th>
                            <th class="text-end">Pays</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($settlement as $person)
                            <tr>
                                <td class="fw-semibold">{{ $person['name'] }}</td>
                                <td class="text-end" data-paid="{{ number_format($person['paid'], 2, '.', '') }}">{{ $formatMoney($person['paid']) }}</td>
                                <td class="text-end">{{ $formatMoney($person['share']) }}</td>
                                <td class="text-end" data-receives="{{ number_format($person['receives'], 2, '.', '') }}">{{ $formatMoney($person['receives']) }}</td>
                                <td class="text-end" data-pays="{{ number_format($person['pays'], 2, '.', '') }}">{{ $formatMoney($person['pays']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="panel-card p-2 mb-2">
        <h3 class="h6 mb-2">Summary</h3>
        @if ($groups === [])
            <p class="text-secondary mb-0">No expenses match this report.</p>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>{{ $type->groupHeading() }}</th>
                            <th class="text-end">Expenses</th>
                            <th class="text-end">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($groups as $group)
                            <tr>
                                <td class="fw-semibold">{{ $group['label'] }}</td>
                                <td class="text-end">{{ $group['count'] }}</td>
                                <td class="text-end">{{ $formatMoney($group['total']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="panel-card p-2">
        <h3 class="h5 mb-3">Expenses</h3>
        @if ($expenses->isEmpty())
            <p class="text-secondary mb-0">No expenses match this report.</p>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Category</th>
                            <th>Title</th>
                            <th>Payment</th>
                            <th>Recorded by</th>
                            <th class="text-end">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($expenses as $expense)
                            <tr>
                                <td>{{ $expense->expense_date?->format('d M Y') }}</td>
                                <td>{{ $expense->category?->name }}</td>
                                <td class="fw-semibold">{{ $expense->title }}</td>
                                <td>{{ $expense->payment_method->label() }}</td>
                                <td>{{ $expense->creator?->name }}</td>
                                <td class="text-end">{{ $formatMoney($expense->amount) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($expenses->hasPages())
                <div class="mt-3 no-print">{{ $expenses->links() }}</div>
            @endif
        @endif
    </section>
@endsection

@push('scripts')
    <script>
        document.getElementById('print-report')?.addEventListener('click', () => window.print());
    </script>
@endpush
