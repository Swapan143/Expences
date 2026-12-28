<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\Meeting;
use App\Models\Setting;
use App\Models\User;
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
        $meetingCounts = $this->meetingCounts($start, $end);

        return view('admin.calendar.index', [
            'month' => $month,
            'previousMonth' => $month->copy()->subMonthNoOverflow(),
            'nextMonth' => $month->copy()->addMonthNoOverflow(),
            'days' => $this->days($start, $end, $formatMoney, $meetingCounts),
            'leadingBlanks' => $start->dayOfWeekIso - 1,
            'selected' => $selected,
            'selectedExpenses' => $selected === null ? collect() : $this->expensesOn($selected),
            'selectedMeetings' => $selected === null ? collect() : $this->meetingsOn($selected),
            'employees' => User::query()->active()->orderBy('name')->get(['id', 'name', 'email', 'role']),
            'openMeetingModal' => $request->boolean('meeting') || $request->session()->hasOldInput('start_date'),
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
     * @param  array<string, int>  $meetingCounts
     * @return array<string, array{total: float, approved: int, pending: int, meetings: int, label: string}>
     */
    private function days(Carbon $start, Carbon $end, callable $formatMoney, array $meetingCounts): array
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
                'meetings' => (int) ($meetingCounts[$key] ?? 0),
                'label' => $formatMoney($total),
            ];
        }

        return $days;
    }

    /**
     * @return array<string, int>
     */
    private function meetingCounts(Carbon $start, Carbon $end): array
    {
        return Meeting::query()
            ->where('starts_at', '>=', $start->copy()->startOfDay())
            ->where('starts_at', '<=', $end->copy()->endOfDay())
            ->get(['id', 'starts_at'])
            ->countBy(fn (Meeting $meeting): string => $meeting->starts_at?->toDateString() ?? '')
            ->all();
    }

    /**
     * @return Collection<int, Meeting>
     */
    private function meetingsOn(Carbon $day): Collection
    {
        return Meeting::query()
            ->with(['creator:id,name', 'attendees:id,name'])
            ->where('starts_at', '>=', $day->copy()->startOfDay())
            ->where('starts_at', '<=', $day->copy()->endOfDay())
            ->orderBy('starts_at')
            ->get();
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
