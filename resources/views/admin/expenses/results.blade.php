<div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
    <p class="mb-0 text-secondary">{{ $expenses->total() }} {{ \Illuminate\Support\Str::plural('expense', $expenses->total()) }}</p>
    <p class="mb-0 fw-semibold" data-total="{{ number_format((float) $total, 2, '.', '') }}">{{ $formatMoney($total) }}</p>
</div>

@if ($expenses->isEmpty())
    <p class="text-secondary mb-0">
        {{ $filters['search'] === '' && $filters['category'] === null && $filters['payment_method'] === '' && $filters['from'] === '' && $filters['to'] === '' ? 'No expenses recorded yet.' : 'No expenses match this filter.' }}
    </p>
@else
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Title</th>
                    <th>Category</th>
                    <th>Method</th>
                    <th>Added by</th>
                    <th class="text-end">Amount</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($expenses as $expense)
                    <tr>
                        <td>{{ $expense->expense_date?->format('d M Y') }}</td>
                        <td class="fw-semibold">{{ $expense->title }}</td>
                        <td>{{ $expense->category?->name ?? '—' }}</td>
                        <td>{{ $expense->payment_method->label() }}</td>
                        <td>{{ $expense->creator?->name ?? '—' }}</td>
                        <td class="text-end">{{ $formatMoney($expense->amount) }}</td>
                        <td class="text-end">
                            <div class="d-flex justify-content-end gap-2">
                                @if ($expense->receipt_path)
                                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.expenses.receipt', $expense) }}">Receipt</a>
                                @endif
                                @can('update', $expense)
                                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.expenses.edit', $expense) }}">Edit</a>
                                @endcan
                                @can('delete', $expense)
                                    <button
                                        class="btn btn-sm btn-outline-danger"
                                        type="button"
                                        data-bs-toggle="modal"
                                        data-bs-target="#deleteExpenseModal"
                                        data-delete-url="{{ route('admin.expenses.destroy', $expense) }}"
                                        data-expense-title="{{ $expense->title }}"
                                    >Delete</button>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if ($expenses->hasPages())
        <div class="mt-3">{{ $expenses->links() }}</div>
    @endif
@endif
