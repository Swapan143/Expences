<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentMethod;
use App\Enums\ReportType;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ReportController extends Controller
{
    /**
     * Show the selected report, its grouped totals, and the matching expenses.
     */
    public function index(Request $request): View
    {
        $report = $this->prepare($request);

        $expenses = $report['expenses']()
            ->with(['category:id,name', 'creator:id,name'])
            ->latest('expense_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.reports.index', [
            'type' => $report['type'],
            'types' => $this->availableTypes($request),
            'groups' => $report['groups'],
            'expenses' => $expenses,
            'total' => $report['total'],
            'count' => $report['count'],
            'formatMoney' => $this->moneyFormatter(),
            'categories' => ExpenseCategory::query()->orderBy('name')->get(['id', 'name']),
            'paymentMethods' => PaymentMethod::cases(),
            'filters' => $report['filters'],
            'settlement' => $this->settlement($report['expenses']()),
        ]);
    }

    /**
     * Download every expense that matches the current report as CSV.
     */
    public function export(Request $request): StreamedResponse
    {
        $report = $this->prepare($request);
        $filename = 'expense-report-'.$report['type']->value.'-'.now()->toDateString().'.csv';

        return response()->streamDownload(function () use ($report): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Date', 'Category', 'Title', 'Amount', 'Payment method', 'Recorded by']);

            $report['expenses']()
                ->with(['category:id,name', 'creator:id,name'])
                ->orderBy('expense_date')
                ->orderBy('id')
                ->lazy()
                ->each(function (Expense $expense) use ($handle): void {
                    fputcsv($handle, [
                        $expense->expense_date?->toDateString(),
                        $expense->category?->name ?? '',
                        $expense->title,
                        $expense->amount,
                        $expense->payment_method->label(),
                        $expense->creator?->name ?? '',
                    ]);
                });

            fputcsv($handle, ['', '', 'Total', $report['total'], '', '']);
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array{
     *     type: ReportType,
     *     expenses: callable(): Builder<Expense>,
     *     groups: list<array{label: string, count: int, total: mixed}>,
     *     total: mixed,
     *     count: int,
     *     filters: array{from: string, to: string, category: string, payment_method: string}
     * }
     */
    private function prepare(Request $request): array
    {
        $type = $this->type($request);
        [$from, $to] = $this->range($request, $type);
        $categoryId = $request->integer('category') ?: null;
        $paymentMethod = PaymentMethod::tryFrom($request->string('payment_method')->toString());

        $expenses = function () use ($from, $to, $categoryId, $paymentMethod): Builder {
            return Expense::query()
                ->approved()
                ->when($from !== null, fn (Builder $query) => $query->dated('>=', $from))
                ->when($to !== null, fn (Builder $query) => $query->dated('<=', $to))
                ->when($categoryId !== null, fn (Builder $query) => $query->where('expense_category_id', $categoryId))
                ->when($paymentMethod instanceof PaymentMethod, fn (Builder $query) => $query->where('payment_method', $paymentMethod));
        };

        $total = $expenses()->sum('amount');

        return [
            'type' => $type,
            'expenses' => $expenses,
            'groups' => $this->groups($expenses(), $type),
            'total' => $total,
            'count' => (int) $expenses()->count(),
            'filters' => [
                'from' => $from ?? '',
                'to' => $to ?? '',
                'category' => $categoryId === null ? '' : (string) $categoryId,
                'payment_method' => $paymentMethod?->value ?? '',
            ],
        ];
    }

    private function type(Request $request): ReportType
    {
        $type = ReportType::tryFrom($request->string('type')->toString()) ?? ReportType::Daily;

        abort_if(
            $type->superAdminOnly() && ! $request->user()?->isSuperAdmin(),
            403,
        );

        return $type;
    }

    /**
     * @return array{0: ?string, 1: ?string}
     */
    private function range(Request $request, ReportType $type): array
    {
        if (! $request->exists('from') && ! $request->exists('to')) {
            return $type->defaultRange();
        }

        $from = $this->filterDate($request->string('from')->toString());
        $to = $this->filterDate($request->string('to')->toString());

        if ($from !== null && $to !== null && $from > $to) {
            return [$to, $from];
        }

        return [$from, $to];
    }

    /**
     * @param  Builder<Expense>  $query
     * @return list<array{label: string, count: int, total: mixed}>
     */
    private function groups(Builder $query, ReportType $type): array
    {
        if ($type === ReportType::Category) {
            return $query
                ->select('expense_category_id')
                ->selectRaw('count(*) as expense_count, sum(amount) as total')
                ->groupBy('expense_category_id')
                ->orderByDesc('total')
                ->with('category:id,name')
                ->get()
                ->map(fn (Expense $expense): array => [
                    'label' => $expense->category?->name ?? 'Uncategorised',
                    'count' => (int) $expense->expense_count,
                    'total' => $expense->total,
                ])
                ->all();
        }

        if ($type === ReportType::PaymentMethod) {
            return $query
                ->select('payment_method')
                ->selectRaw('count(*) as expense_count, sum(amount) as total')
                ->groupBy('payment_method')
                ->orderByDesc('total')
                ->get()
                ->map(fn (Expense $expense): array => [
                    'label' => $expense->payment_method->label(),
                    'count' => (int) $expense->expense_count,
                    'total' => $expense->total,
                ])
                ->all();
        }

        $expression = $this->periodExpression($type);

        return $query
            ->toBase()
            ->selectRaw($expression.' as bucket, count(*) as expense_count, sum(amount) as total')
            ->groupByRaw($expression)
            ->orderByRaw($expression.' desc')
            ->get()
            ->map(fn (object $row): array => [
                'label' => $this->periodLabel($type, (string) $row->bucket),
                'count' => (int) $row->expense_count,
                'total' => $row->total,
            ])
            ->all();
    }

    private function periodExpression(ReportType $type): string
    {
        $sqlite = DB::connection()->getDriverName() === 'sqlite';

        return match ($type) {
            ReportType::Weekly => $sqlite
                ? "date(expense_date, '-' || ((cast(strftime('%w', expense_date) as integer) + 6) % 7) || ' days')"
                : 'date(date_sub(expense_date, interval weekday(expense_date) day))',
            ReportType::Monthly => $sqlite
                ? "strftime('%Y-%m', expense_date)"
                : "date_format(expense_date, '%Y-%m')",
            ReportType::Yearly => $sqlite
                ? "strftime('%Y', expense_date)"
                : 'year(expense_date)',
            default => $sqlite ? 'date(expense_date)' : 'expense_date',
        };
    }

    private function periodLabel(ReportType $type, string $bucket): string
    {
        return match ($type) {
            ReportType::Weekly => 'Week of '.Carbon::parse($bucket)->format('d M Y'),
            ReportType::Monthly => Carbon::createFromFormat('!Y-m', substr($bucket, 0, 7))->format('F Y'),
            ReportType::Yearly => substr($bucket, 0, 4),
            default => Carbon::parse($bucket)->format('d M Y'),
        };
    }

    /**
     * @return list<ReportType>
     */
    private function availableTypes(Request $request): array
    {
        return array_values(array_filter(
            ReportType::cases(),
            fn (ReportType $type): bool => ! $type->superAdminOnly() || (bool) $request->user()?->isSuperAdmin(),
        ));
    }

    /**
     * Split the report total equally across active people and anyone who paid.
     *
     * @param  Builder<Expense>  $expenses
     * @return list<array{name: string, paid: float, share: float, receives: float, pays: float}>
     */
    private function settlement(Builder $expenses): array
    {
        $paidByUser = $expenses
            ->clone()
            ->reorder()
            ->select('created_by')
            ->selectRaw('sum(amount) as paid')
            ->groupBy('created_by')
            ->pluck('paid', 'created_by');

        $people = User::query()
            ->where('status', UserStatus::Active)
            ->orWhereIn('id', $paidByUser->keys()->filter())
            ->orderBy('name')
            ->get(['id', 'name']);

        if ($people->isEmpty()) {
            return [];
        }

        $paidCents = [];
        $totalCents = 0;

        foreach ($people as $person) {
            $cents = (int) round(((float) ($paidByUser[$person->id] ?? 0)) * 100);
            $paidCents[$person->id] = $cents;
            $totalCents += $cents;
        }

        $share = intdiv($totalCents, $people->count());
        $remainder = $totalCents % $people->count();

        return $people->values()->map(function (User $person, int $index) use ($paidCents, $share, $remainder): array {
            $personShare = $share + ($index < $remainder ? 1 : 0);
            $balance = $paidCents[$person->id] - $personShare;

            return [
                'name' => $person->name,
                'paid' => $paidCents[$person->id] / 100,
                'share' => $personShare / 100,
                'receives' => $balance > 0 ? $balance / 100 : 0.0,
                'pays' => $balance < 0 ? abs($balance) / 100 : 0.0,
            ];
        })->all();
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
}
