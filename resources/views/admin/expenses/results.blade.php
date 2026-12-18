<div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
    <p class="mb-0 text-secondary">{{ $expenses->total() }} {{ \Illuminate\Support\Str::plural('expense', $expenses->total()) }}</p>
    <p class="mb-0 fw-semibold" data-total="{{ number_format((float) $total, 2, '.', '') }}">{{ $formatMoney($total) }}</p>
</div>

@if ($expenses->isEmpty())
    <p class="text-secondary mb-0">
        {{ $filters['search'] === '' && $filters['category'] === null && $filters['payment_method'] === '' && $filters['status'] === '' && $filters['from'] === '' && $filters['to'] === '' ? 'No expenses recorded yet.' : 'No expenses match this filter.' }}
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
                    <th>Status</th>
                    <th class="text-end">Amount</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($expenses as $expense)
                    <tr>
                        <td>{{ $expense->expense_date?->format('d M Y') }}</td>
                        <td class="fw-semibold">
                            {{ $expense->title }}
                            @if ($expense->isRejected() && $expense->rejection_reason)
                                <div class="small text-danger fw-normal">{{ $expense->rejection_reason }}</div>
                            @endif
                        </td>
                        <td>{{ $expense->category?->name ?? '—' }}</td>
                        <td>{{ $expense->payment_method->label() }}</td>
                        <td>{{ $expense->creator?->name ?? '—' }}</td>
                        <td>
                            <span class="badge {{ $expense->status->badgeClass() }}">{{ $expense->status->label() }}</span>
                        </td>
                        <td class="text-end">{{ $formatMoney($expense->amount) }}</td>
                        <td class="text-end">
                            <div class="d-flex justify-content-end gap-2 flex-wrap">
                                @if ($expense->receipt_path)
                                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.expenses.receipt', $expense) }}">Receipt</a>
                                @endif
                                @can('approve', $expense)
                                    <form method="POST" action="{{ route('admin.expenses.approve', $expense) }}">
                                        @csrf
                                        <button class="btn btn-sm btn-teal" type="submit">Approve</button>
                                    </form>
                                @endcan
                                @can('reject', $expense)
                                    <button
                                        class="btn btn-sm btn-outline-warning"
                                        type="button"
                                        data-bs-toggle="modal"
                                        data-bs-target="#rejectExpenseModal"
                                        data-reject-url="{{ route('admin.expenses.reject', $expense) }}"
                                        data-expense-title="{{ $expense->title }}"
                                    >Reject</button>
                                @endcan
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
