<?php

use App\Mail\ExpenseSummaryMail;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

test('the daily summary emails active admins about approved spending', function () {
    Mail::fake();
    $this->travelTo('2026-12-17 09:00:00');

    $asha = User::factory()->create(['email' => 'asha@example.com']);
    $bina = User::factory()->create(['email' => 'bina@example.com']);
    User::factory()->inactive()->create(['email' => 'old@example.com']);
    $food = ExpenseCategory::factory()->create(['name' => 'Food']);

    Expense::factory()->create([
        'expense_category_id' => $food->id,
        'created_by' => $asha->id,
        'approved_by' => $asha->id,
        'expense_date' => '2026-12-16',
        'amount' => 100,
        'title' => 'Lunch',
    ]);
    Expense::factory()->pending()->create([
        'expense_category_id' => $food->id,
        'created_by' => $asha->id,
        'expense_date' => '2026-12-16',
        'amount' => 40,
        'title' => 'Waiting taxi',
    ]);

    $this->artisan('expenses:send-summary daily')
        ->expectsOutput('Sent daily summary to 2 admins.')
        ->assertSuccessful();

    Mail::assertSent(ExpenseSummaryMail::class, 2);
    Mail::assertSent(ExpenseSummaryMail::class, function (ExpenseSummaryMail $mail) use ($asha): bool {
        return $mail->hasTo($asha->email)
            && $mail->heading === 'Daily expense summary · 16 Dec 2026'
            && $mail->total === '₹100.00'
            && $mail->count === 1
            && collect($mail->lines)->pluck('title')->all() === ['Lunch'];
    });
    Mail::assertNotSent(ExpenseSummaryMail::class, fn (ExpenseSummaryMail $mail): bool => $mail->hasTo('old@example.com'));
});

test('the command rejects an unknown period', function () {
    $this->artisan('expenses:send-summary monthly')
        ->expectsOutput('Period must be daily or weekly.')
        ->assertFailed();
});

test('the summary mail includes category totals', function () {
    $mail = new ExpenseSummaryMail(
        'Daily expense summary · 16 Dec 2026',
        '16 Dec 2026',
        '₹100.00',
        1,
        [['name' => 'Food', 'total' => '₹100.00', 'count' => 1]],
        [['date' => '16 Dec 2026', 'title' => 'Lunch', 'category' => 'Food', 'amount' => '₹100.00']],
    );

    $mail->assertSeeInHtml('₹100.00');
    $mail->assertSeeInHtml('Lunch');
    $mail->assertSeeInHtml('Food');
});
