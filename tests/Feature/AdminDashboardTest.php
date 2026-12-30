<?php

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the dashboard shows zero totals when no expenses exist', function () {
    $admin = User::factory()->create();
    ExpenseCategory::factory()->count(2)->create();

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('data-stat="today">₹0.00', false)
        ->assertSee('data-stat="categories">2', false)
        ->assertSee('No expenses recorded today.')
        ->assertSee('No expenses recorded this month.')
        ->assertSee('Same as yesterday')
        ->assertSee('Same as last month')
        ->assertSee('id="monthly-expense-chart"', false);
});

test('the dashboard totals exclude soft deleted expenses', function () {
    $admin = User::factory()->create();
    $food = ExpenseCategory::factory()->create(['name' => 'Food']);
    $travel = ExpenseCategory::factory()->create(['name' => 'Transport']);

    Expense::factory()->create([
        'expense_category_id' => $food->id,
        'created_by' => $admin->id,
        'expense_date' => now()->toDateString(),
        'amount' => 100,
        'title' => 'Lunch',
    ]);

    Expense::factory()->create([
        'expense_category_id' => $travel->id,
        'created_by' => $admin->id,
        'expense_date' => now()->subDay()->toDateString(),
        'amount' => 40,
        'title' => 'Taxi',
    ]);

    Expense::factory()->create([
        'expense_category_id' => $food->id,
        'created_by' => $admin->id,
        'expense_date' => now()->subMonthNoOverflow()->startOfMonth()->toDateString(),
        'amount' => 25,
        'title' => 'Old bill',
    ]);

    $removed = Expense::factory()->create([
        'expense_category_id' => $food->id,
        'created_by' => $admin->id,
        'expense_date' => now()->toDateString(),
        'amount' => 999,
        'title' => 'Removed receipt',
    ]);
    $removed->delete();

    $yesterdayInThisMonth = now()->subDay()->greaterThanOrEqualTo(now()->startOfMonth());
    $currentMonth = $yesterdayInThisMonth ? 140 : 100;
    $previousMonth = $yesterdayInThisMonth ? 25 : 65;

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('data-stat="today">₹100.00', false)
        ->assertSee('data-stat="yesterday">₹40.00', false)
        ->assertSee('data-stat="current-month">₹'.number_format($currentMonth, 2), false)
        ->assertSee('data-stat="previous-month">₹'.number_format($previousMonth, 2), false)
        ->assertSee('data-stat="overall">₹165.00', false)
        ->assertSee('150% higher than yesterday')
        ->assertSee('Lunch')
        ->assertSee('Taxi')
        ->assertSee('Old bill')
        ->assertSee('Food')
        ->assertDontSee('Removed receipt')
        ->assertDontSee('999.00');
});
