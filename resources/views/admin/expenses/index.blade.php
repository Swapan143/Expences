@extends('layouts.admin')

@section('title', 'Expenses')
@section('page', 'Expenses')

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h2 class="h3 mb-1">Expenses</h2>
            <p class="text-secondary mb-0">The list is shared. You can change the expenses you are allowed to manage.</p>
        </div>
        <a class="btn btn-teal" href="{{ route('admin.expenses.create') }}">
            <i class="fa-solid fa-plus me-1"></i>
            New expense
        </a>
    </div>

    <section class="panel-card p-3 p-lg-4 mb-3">
        <form id="expense-filters" method="GET" action="{{ route('admin.expenses.index') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label for="search" class="form-label">Search</label>
                <input id="search" name="search" type="search" value="{{ $filters['search'] }}" class="form-control" maxlength="100">
            </div>
            <div class="col-md-4">
                <label for="category" class="form-label">Category</label>
                <select id="category" name="category" class="form-select">
                    <option value="">All</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) $filters['category'] === (string) $category->id)>{{ $category->name }}</option>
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
            <div class="col-md-3">
                <label for="from" class="form-label">From</label>
                <input id="from" name="from" type="date" value="{{ $filters['from'] }}" class="form-control">
            </div>
            <div class="col-md-3">
                <label for="to" class="form-label">To</label>
                <input id="to" name="to" type="date" value="{{ $filters['to'] }}" class="form-control">
            </div>
            <div class="col-md-6 d-flex gap-2">
                <button class="btn btn-teal" type="submit">Filter</button>
                <a class="btn btn-outline-secondary" href="{{ route('admin.expenses.index') }}">Reset</a>
            </div>
        </form>
    </section>

    <section id="expense-results" class="panel-card p-3 p-lg-4">
        @include('admin.expenses.results')
    </section>

    <div class="modal fade" id="deleteExpenseModal" tabindex="-1" aria-labelledby="deleteExpenseTitle" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" id="deleteExpenseForm" class="modal-content">
                @csrf
                @method('DELETE')
                <div class="modal-header">
                    <h3 class="modal-title h5" id="deleteExpenseTitle">Delete expense</h3>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-0" id="deleteExpenseMessage">This removes it from the list.</p>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-danger" type="submit">Delete</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    @vite('resources/js/expenses.js')
@endpush
