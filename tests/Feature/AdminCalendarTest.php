<?php

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guests are redirected to the admin login', function () {
    $this->get(route('admin.calendar.index'))
        ->assertRedirect(route('admin.login'));
});

test('the calendar shows approved totals and pending counts for a month', function () {
    $this->travelTo('2026-12-16');

    $admin = User::factory()->create();
    $food = ExpenseCategory::factory()->create(['name' => 'Food']);

    Expense::factory()->create([
        'expense_category_id' => $food->id,
        'created_by' => $admin->id,
        'expense_date' => '2026-12-16',
        'amount' => 100,
        'title' => 'Lunch',
    ]);
    Expense::factory()->pending()->create([
        'expense_category_id' => $food->id,
        'created_by' => $admin->id,
        'expense_date' => '2026-12-16',
        'amount' => 40,
        'title' => 'Waiting taxi',
    ]);
    Expense::factory()->create([
        'expense_category_id' => $food->id,
        'created_by' => $admin->id,
        'expense_date' => '2026-11-16',
        'amount' => 80,
        'title' => 'Last month',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.calendar.index', ['month' => '2026-12']))
        ->assertOk()
        ->assertSee('December 2026')
        ->assertSee('₹100.00')
        ->assertSee('1 pending')
        ->assertSee('Lunch')
        ->assertSee('Waiting taxi')
        ->assertDontSee('Last month');

    $this->actingAs($admin)
        ->get(route('admin.calendar.index', [
            'month' => '2026-12',
            'day' => '2026-12-01',
        ]))
        ->assertOk()
        ->assertSee('Tuesday, 01 Dec 2026')
        ->assertSee('No expenses on this day.');
});
