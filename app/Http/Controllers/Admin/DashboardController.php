<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use stdClass;

class DashboardController extends Controller
{
    /**
     * Show expense totals, recent activity, and charts.
     */
    public function index(): View
    {
        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();
        $previousMonth = now()->subMonthNoOverflow();
        $previousStart = $previousMonth->copy()->startOfMonth()->toDateString();
        $previousEnd = $previousMonth->copy()->endOfMonth()->toDateString();
        $yearStart = now()->startOfYear()->toDateString();
        $yearEnd = now()->endOfYear()->toDateString();

        $totals = $this->totals($today, $yesterday, $monthStart, $monthEnd, $previousStart, $previousEnd);
        $pending = $this->pendingSummary(request()->user());
        $symbol = Setting::getValue('currency_symbol', '₹') ?? '₹';

        return view('admin.dashboard.index', [
            'formatMoney' => fn (mixed $amount): string => $symbol.number_format((float) $amount, 2),
            'todayTotal' => $totals->today_total,
            'yesterdayTotal' => $totals->yesterday_total,
            'currentMonthTotal' => $totals->current_month_total,
            'previousMonthTotal' => $totals->previous_month_total,
            'overallTotal' => $totals->overall_total,
            'todayDelta' => $this->delta($totals->today_total, $totals->yesterday_total, 'yesterday'),
            'monthDelta' => $this->delta($totals->current_month_total, $totals->previous_month_total, 'last month'),
            'categoryCount' => ExpenseCategory::query()->count(),
            'pendingCount' => $pending->pending_count,
            'pendingTotal' => $pending->pending_total,
            'todayExpenses' => $this->expensesOn($today),
            'recentExpenses' => $this->recentExpenses(),
            'monthlyChart' => $this->monthlyChart($yearStart, $yearEnd),
            'categoryChart' => $this->categoryChart($monthStart, $monthEnd),
            'chartYear' => now()->year,
        ]);
    }

    /**
     * @return stdClass{today_total: mixed, yesterday_total: mixed, current_month_total: mixed, previous_month_total: mixed, overall_total: mixed}
     */
    private function totals(
        string $today,
        string $yesterday,
        string $monthStart,
        string $monthEnd,
        string $previousStart,
        string $previousEnd,
    ): stdClass {
        $date = $this->expenseDateExpression();

        return Expense::query()->approved()->toBase()
            ->selectRaw(
                "coalesce(sum(case when {$date} = ? then amount else 0 end), 0) as today_total,
                coalesce(sum(case when {$date} = ? then amount else 0 end), 0) as yesterday_total,
                coalesce(sum(case when {$date} between ? and ? then amount else 0 end), 0) as current_month_total,
                coalesce(sum(case when {$date} between ? and ? then amount else 0 end), 0) as previous_month_total,
                coalesce(sum(amount), 0) as overall_total",
                [$today, $yesterday, $monthStart, $monthEnd, $previousStart, $previousEnd],
            )
            ->first();
    }

    /**
     * @return array{direction: string, label: string}
     */
    private function delta(mixed $current, mixed $previous, string $versus): array
    {
        $current = (float) $current;
        $previous = (float) $previous;

        if (abs($previous) < 0.001 && abs($current) < 0.001) {
            return ['direction' => 'flat', 'label' => 'Same as '.$versus];
        }

        if (abs($previous) < 0.001) {
            return ['direction' => 'up', 'label' => 'Up from '.$versus];
        }

        $percent = (int) round((($current - $previous) / $previous) * 100);

        if ($percent === 0) {
            return ['direction' => 'flat', 'label' => 'Same as '.$versus];
        }

        $direction = $percent > 0 ? 'up' : 'down';

        return [
            'direction' => $direction,
            'label' => abs($percent).'% '.($direction === 'up' ? 'higher' : 'lower').' than '.$versus,
        ];
    }

    /**
     * @return stdClass{pending_count: int, pending_total: mixed}
     */
    private function pendingSummary(?User $user): stdClass
    {
        return Expense::query()
            ->pending()
            ->when($user && ! $user->isSuperAdmin(), fn ($query) => $query->where('created_by', $user->id))
            ->toBase()
            ->selectRaw('count(*) as pending_count, coalesce(sum(amount), 0) as pending_total')
            ->first();
    }

    /**
     * @return Collection<int, Expense>
     */
    private function expensesOn(string $date): Collection
    {
        return Expense::query()
            ->approved()
            ->with('category:id,name')
            ->whereRaw($this->expenseDateExpression().' = ?', [$date])
            ->latest('id')
            ->get();
    }

    /**
     * @return Collection<int, Expense>
     */
    private function recentExpenses(): Collection
    {
        return Expense::query()
            ->approved()
            ->with('category:id,name')
            ->latest('expense_date')
            ->latest('id')
            ->limit(8)
            ->get();
    }

    /**
     * @return array{labels: array<int, string>, values: array<int, float>}
     */
    private function monthlyChart(string $yearStart, string $yearEnd): array
    {
        $month = $this->monthExpression();

        $rows = Expense::query()
            ->approved()
            ->whereRaw($this->expenseDateExpression().' between ? and ?', [$yearStart, $yearEnd])
            ->selectRaw($month.' as month_number, sum(amount) as total')
            ->groupByRaw($month)
            ->toBase()
            ->get();

        $totals = [];

        foreach ($rows as $row) {
            $totals[(int) $row->month_number] = (float) $row->total;
        }

        $labels = [];
        $values = [];

        foreach (range(1, 12) as $monthNumber) {
            $labels[] = Carbon::create(now()->year, $monthNumber, 1)->format('M');
            $values[] = $totals[$monthNumber] ?? 0;
        }

        return [
            'labels' => $labels,
            'values' => $values,
        ];
    }

    /**
     * @return array{labels: array<int, string>, values: array<int, float>}
     */
    private function categoryChart(string $monthStart, string $monthEnd): array
    {
        $rows = Expense::query()
            ->approved()
            ->select('expense_category_id')
            ->selectRaw('sum(amount) as total')
            ->whereRaw($this->expenseDateExpression().' between ? and ?', [$monthStart, $monthEnd])
            ->groupBy('expense_category_id')
            ->orderByDesc('total')
            ->with('category:id,name')
            ->get();

        return [
            'labels' => $rows->map(fn (Expense $expense): string => $expense->category?->name ?? 'Uncategorised')->all(),
            'values' => $rows->map(fn (Expense $expense): float => (float) $expense->total)->all(),
        ];
    }

    private function monthExpression(): string
    {
        return match (DB::connection()->getDriverName()) {
            'sqlite' => "cast(strftime('%m', expense_date) as integer)",
            default => 'month(expense_date)',
        };
    }

    /**
     * SQLite stores the date cast as a datetime string, so equality needs date().
     * MySQL date columns stay bare so the expense_date index can be used.
     */
    private function expenseDateExpression(): string
    {
        return Expense::dateColumn();
    }
}
