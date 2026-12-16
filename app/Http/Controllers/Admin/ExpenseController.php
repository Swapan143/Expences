<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CategoryStatus;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ExpenseRequest;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ExpenseController extends Controller
{
    /**
     * List expenses, with filters that can refresh the table over AJAX.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Expense::class);

        $search = trim(mb_substr($request->string('search')->toString(), 0, 100));
        $categoryId = $request->integer('category') ?: null;
        $paymentMethod = PaymentMethod::tryFrom($request->string('payment_method')->toString());
        $from = $this->filterDate($request->string('from')->toString());
        $to = $this->filterDate($request->string('to')->toString());

        if ($from !== null && $to !== null && $from > $to) {
            [$from, $to] = [$to, $from];
        }

        $query = Expense::query()
            ->with(['category:id,name', 'creator:id,name'])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where('title', 'like', '%'.addcslashes($search, '%_\\').'%');
            })
            ->when($categoryId !== null, function (Builder $query) use ($categoryId): void {
                $query->where('expense_category_id', $categoryId);
            })
            ->when($paymentMethod instanceof PaymentMethod, function (Builder $query) use ($paymentMethod): void {
                $query->where('payment_method', $paymentMethod);
            })
            ->when($from !== null, fn (Builder $query) => $query->dated('>=', $from))
            ->when($to !== null, fn (Builder $query) => $query->dated('<=', $to));

        $total = (clone $query)->sum('amount');
        $expenses = $query
            ->latest('expense_date')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $data = [
            'expenses' => $expenses,
            'total' => $total,
            'formatMoney' => $this->moneyFormatter(),
            'categories' => ExpenseCategory::query()->orderBy('name')->get(['id', 'name']),
            'paymentMethods' => PaymentMethod::cases(),
            'filters' => [
                'search' => $search,
                'category' => $categoryId,
                'payment_method' => $paymentMethod?->value ?? '',
                'from' => $from ?? '',
                'to' => $to ?? '',
            ],
        ];

        if ($request->ajax()) {
            return view('admin.expenses.results', $data);
        }

        return view('admin.expenses.index', $data);
    }

    /**
     * Show the form for recording an expense.
     */
    public function create(): View
    {
        Gate::authorize('create', Expense::class);

        return view('admin.expenses.create', [
            'expense' => new Expense([
                'expense_date' => now()->toDateString(),
                'payment_method' => PaymentMethod::Cash,
            ]),
            'categories' => $this->categoryChoices(),
        ]);
    }

    /**
     * Store a newly recorded expense.
     */
    public function store(ExpenseRequest $request): RedirectResponse
    {
        $path = null;

        try {
            DB::transaction(function () use ($request, &$path): void {
                if ($request->hasFile('receipt')) {
                    $path = $request->file('receipt')->store('receipts', 'local');
                }

                Expense::query()->create([
                    ...$this->expenseAttributes($request),
                    'receipt_path' => $path,
                    'created_by' => $request->user()->id,
                ]);
            });
        } catch (Throwable $exception) {
            $this->deleteReceipt($path);

            throw $exception;
        }

        return redirect()
            ->route('admin.expenses.index')
            ->with('status', 'Expense recorded.');
    }

    /**
     * Show the form for editing an expense.
     */
    public function edit(Expense $expense): View
    {
        Gate::authorize('update', $expense);

        return view('admin.expenses.edit', [
            'expense' => $expense,
            'categories' => $this->categoryChoices($expense),
        ]);
    }

    /**
     * Update the given expense.
     */
    public function update(ExpenseRequest $request, Expense $expense): RedirectResponse
    {
        $newPath = null;
        $oldPath = null;

        try {
            DB::transaction(function () use ($request, $expense, &$newPath, &$oldPath): void {
                $expense->fill($this->expenseAttributes($request));
                $expense->updated_by = $request->user()->id;

                if ($request->hasFile('receipt')) {
                    $newPath = $request->file('receipt')->store('receipts', 'local');
                    $oldPath = $expense->receipt_path;
                    $expense->receipt_path = $newPath;
                } elseif ($request->boolean('remove_receipt')) {
                    $oldPath = $expense->receipt_path;
                    $expense->receipt_path = null;
                }

                $expense->save();
            });
        } catch (Throwable $exception) {
            $this->deleteReceipt($newPath);

            throw $exception;
        }

        if ($oldPath !== $newPath) {
            $this->deleteReceipt($oldPath);
        }

        return redirect()
            ->route('admin.expenses.index')
            ->with('status', 'Expense updated.');
    }

    /**
     * Soft-delete the given expense.
     */
    public function destroy(Expense $expense): RedirectResponse
    {
        Gate::authorize('delete', $expense);

        $title = $expense->title;
        $expense->delete();

        return redirect()
            ->route('admin.expenses.index')
            ->with('status', $title.' deleted.');
    }

    /**
     * Download a receipt for an authenticated admin.
     */
    public function receipt(Expense $expense): StreamedResponse
    {
        Gate::authorize('view', $expense);

        $path = $expense->receipt_path;

        abort_unless(is_string($path) && $path !== '' && ! str_contains($path, '..'), 404);
        abort_unless(Storage::disk('local')->exists($path), 404);

        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $name = 'receipt-'.$expense->id.($extension !== '' ? '.'.$extension : '');

        return Storage::disk('local')->download($path, $name);
    }

    /**
     * @return array{expense_date: mixed, expense_category_id: mixed, title: mixed, amount: mixed, payment_method: mixed, description: mixed}
     */
    private function expenseAttributes(ExpenseRequest $request): array
    {
        return $request->safe()->only([
            'expense_date',
            'expense_category_id',
            'title',
            'amount',
            'payment_method',
            'description',
        ]);
    }

    /**
     * @return Collection<int, ExpenseCategory>
     */
    private function categoryChoices(?Expense $expense = null): Collection
    {
        return ExpenseCategory::query()
            ->where(function (Builder $query) use ($expense): void {
                $query->where('status', CategoryStatus::Active);

                if ($expense?->exists) {
                    $query->orWhereKey($expense->expense_category_id);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name', 'status']);
    }

    private function moneyFormatter(): callable
    {
        $symbol = Setting::getValue('currency_symbol', '₹') ?? '₹';

        return fn (mixed $amount): string => $symbol.number_format((float) $amount, 2);
    }

    private function filterDate(string $value): ?string
    {
        if (trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse($value)->toDateString();
        } catch (Throwable) {
            return null;
        }
    }

    private function deleteReceipt(?string $path): void
    {
        if (is_string($path) && $path !== '') {
            Storage::disk('local')->delete($path);
        }
    }
}
