<?php

namespace App\Console\Commands;

use App\Mail\ExpenseSummaryMail;
use App\Models\Expense;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

#[Signature('expenses:send-summary {period : daily or weekly}')]
#[Description('Email approved expense totals to every active admin')]
class SendExpenseSummaryCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $period = $this->argument('period');

        if (! in_array($period, ['daily', 'weekly'], true)) {
            $this->error('Period must be daily or weekly.');

            return self::FAILURE;
        }

        [$from, $to, $heading, $rangeLabel] = $this->window($period);
        $mail = $this->mail($from, $to, $heading, $rangeLabel);
        $recipients = User::query()->active()->orderBy('email')->get();

        foreach ($recipients as $user) {
            Mail::to($user)->send(clone $mail);
        }

        $this->info('Sent '.$period.' summary to '.$recipients->count().' '.$this->choiceWord($recipients->count()).'.');

        return self::SUCCESS;
    }

    /**
     * @return array{0: Carbon, 1: Carbon, 2: string, 3: string}
     */
    private function window(string $period): array
    {
        if ($period === 'daily') {
            $day = now()->subDay()->startOfDay();

            return [
                $day,
                $day->copy()->endOfDay(),
                'Daily expense summary · '.$day->format('d M Y'),
                $day->format('d M Y'),
            ];
        }

        $from = now()->subWeek()->startOfWeek();
        $to = now()->subWeek()->endOfWeek();

        return [
            $from,
            $to,
            'Weekly expense summary · '.$from->format('d M Y').' – '.$to->format('d M Y'),
            $from->format('d M Y').' – '.$to->format('d M Y'),
        ];
    }

    private function mail(Carbon $from, Carbon $to, string $heading, string $rangeLabel): ExpenseSummaryMail
    {
        $symbol = Setting::getValue('currency_symbol', '₹') ?? '₹';
        $formatMoney = fn (mixed $amount): string => $symbol.number_format((float) $amount, 2);

        $query = Expense::query()
            ->approved()
            ->dated('>=', $from->toDateString())
            ->dated('<=', $to->toDateString());

        $total = (clone $query)->sum('amount');
        $count = (clone $query)->count();

        $categories = (clone $query)
            ->select('expense_category_id')
            ->selectRaw('count(*) as expense_count, sum(amount) as total')
            ->groupBy('expense_category_id')
            ->orderByDesc('total')
            ->with('category:id,name')
            ->get()
            ->map(fn (Expense $expense): array => [
                'name' => $expense->category?->name ?? 'Uncategorised',
                'total' => $formatMoney($expense->total),
                'count' => (int) $expense->expense_count,
            ])
            ->all();

        $lines = (clone $query)
            ->with('category:id,name')
            ->orderBy('expense_date')
            ->orderBy('id')
            ->limit(20)
            ->get()
            ->map(fn (Expense $expense): array => [
                'date' => $expense->expense_date?->format('d M Y') ?? '',
                'title' => $expense->title,
                'category' => $expense->category?->name ?? 'Uncategorised',
                'amount' => $formatMoney($expense->amount),
            ])
            ->all();

        return new ExpenseSummaryMail(
            $heading,
            $rangeLabel,
            $formatMoney($total),
            $count,
            $categories,
            $lines,
        );
    }

    private function choiceWord(int $count): string
    {
        return $count === 1 ? 'admin' : 'admins';
    }
}
