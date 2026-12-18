<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Throwable;

class CalendarController extends Controller
{
    /**
     * Show approved spending by day for a month.
     */
    public function index(Request $request): View
    {
        $month = $this->month($request);
        $start = $month->copy()->startOfMonth();
        $end = $month->copy()->endOfMonth();
        $selected = $this->selectedDay($request, $start, $end);
        $formatMoney = $this->moneyFormatter();

        return view('admin.calendar.index', [
            'month' => $month,
            'previousMonth' => $month->copy()->subMonthNoOverflow(),
            'nextMonth' => $month->copy()->addMonthNoOverflow(),
            'days' => $this->days($start, $end, $formatMoney),
            'leadingBlanks' => $start->dayOfWeekIso - 1,
            'selected' => $selected,
            'selectedExpenses' => $selected === null ? collect() : $this->expensesOn($selected),
            'formatMoney' => $formatMoney,
        ]);
    }

    private function month(Request $request): Carbon
    {
        $value = $request->string('month')->toString();

        if ($value === '') {
            return now()->startOfMonth();
        }

        try {
            return Carbon::createFromFormat('!Y-m', $value)->startOfMonth();
        } catch (Throwable) {
            return now()->startOfMonth();
        }
    }

    private function selectedDay(Request $request, Carbon $start, Carbon $end): ?Carbon
    {
        $value = $request->string('day')->toString();

        if ($value === '') {
            $today = now()->startOfDay();

            return $today->betweenIncluded($start, $end) ? $today : null;
        }

        try {
            $day = Carbon::parse($value)->startOfDay();
        } catch (Throwable) {
            return null;
        }

        return $day->betweenIncluded($start, $end) ? $day : null;
    }

    /**
     * @return array<string, array{total: float, approved: int, pending: int, label: string}>
     */
    private function days(Carbon $start, Carbon $end, callable $formatMoney): array
    {
        $date = Expense::dateColumn();

        $approved = Expense::query()
            ->approved()
            ->dated('>=', $start->toDateString())
            ->dated('<=', $end->toDateString())
            ->toBase()
            ->selectRaw($date.' as day, count(*) as expense_count, coalesce(sum(amount), 0) as total')
            ->groupByRaw($date)
            ->get()
            ->keyBy(fn (object $row): string => substr((string) $row->day, 0, 10));

        $pending = Expense::query()
            ->pending()
            ->dated('>=', $start->toDateString())
            ->dated('<=', $end->toDateString())
            ->toBase()
            ->selectRaw($date.' as day, count(*) as expense_count')
            ->groupByRaw($date)
            ->get()
            ->mapWithKeys(fn (object $row): array => [
                substr((string) $row->day, 0, 10) => (int) $row->expense_count,
            ]);

        $days = [];

        for ($day = $start->copy(); $day->lte($end); $day->addDay()) {
            $key = $day->toDateString();
            $row = $approved->get($key);
            $total = (float) ($row?->total ?? 0);

            $days[$key] = [
                'total' => $total,
                'approved' => (int) ($row?->expense_count ?? 0),
                'pending' => (int) ($pending[(string) $key] ?? 0),
                'label' => $formatMoney($total),
            ];
        }

        return $days;
    }

    /**
     * @return Collection<int, Expense>
     */
    private function expensesOn(Carbon $day): Collection
    {
        return Expense::query()
            ->with(['category:id,name', 'creator:id,name'])
            ->dated('=', $day->toDateString())
            ->orderByRaw("case status when 'approved' then 0 when 'pending' then 1 else 2 end")
            ->latest('id')
            ->get();
    }

    private function moneyFormatter(): callable
    {
        $symbol = Setting::getValue('currency_symbol', '₹') ?? '₹';

        return fn (mixed $amount): string => $symbol.number_format((float) $amount, 2);
    }
}
