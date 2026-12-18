<?php

use App\Enums\ExpenseStatus;
use App\Enums\PaymentMethod;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('an admin expense stays pending until a super admin approves it', function () {
    $admin = User::factory()->create();
    $super = User::factory()->superAdmin()->create();
    $food = ExpenseCategory::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.expenses.store'), [
            'expense_date' => now()->toDateString(),
            'expense_category_id' => $food->id,
            'title' => 'Lunch',
            'amount' => '25.00',
            'payment_method' => PaymentMethod::Cash->value,
        ])
        ->assertRedirect(route('admin.expenses.index'))
        ->assertSessionHas('status', 'Expense submitted for approval.');

    $expense = Expense::query()->where('title', 'Lunch')->first();

    expect($expense->status)->toBe(ExpenseStatus::Pending)
        ->and($expense->approved_at)->toBeNull();

    $this->actingAs($admin)
        ->post(route('admin.expenses.approve', $expense))
        ->assertForbidden();

    $this->actingAs($super)
        ->get(route('admin.expenses.index'))
        ->assertOk()
        ->assertSee('Approve')
        ->assertSee('Reject');

    $this->actingAs($super)
        ->post(route('admin.expenses.approve', $expense))
        ->assertRedirect(route('admin.expenses.index'))
        ->assertSessionHas('status', 'Lunch approved.');

    $fresh = $expense->fresh();

    expect($fresh->status)->toBe(ExpenseStatus::Approved)
        ->and((int) $fresh->approved_by)->toBe($super->id)
        ->and($fresh->approved_at)->not->toBeNull();
});

test('a super admin expense is approved immediately', function () {
    $super = User::factory()->superAdmin()->create();
    $food = ExpenseCategory::factory()->create();

    $this->actingAs($super)
        ->post(route('admin.expenses.store'), [
            'expense_date' => now()->toDateString(),
            'expense_category_id' => $food->id,
            'title' => 'Office tea',
            'amount' => '25.00',
            'payment_method' => PaymentMethod::Cash->value,
        ])
        ->assertRedirect(route('admin.expenses.index'))
        ->assertSessionHas('status', 'Expense recorded.');

    $expense = Expense::query()->where('title', 'Office tea')->first();

    expect($expense->status)->toBe(ExpenseStatus::Approved)
        ->and((int) $expense->approved_by)->toBe($super->id);
});

test('a super admin can reject a pending expense', function () {
    $admin = User::factory()->create();
    $super = User::factory()->superAdmin()->create();
    $food = ExpenseCategory::factory()->create();
    $expense = Expense::factory()->pending()->create([
        'expense_category_id' => $food->id,
        'created_by' => $admin->id,
        'title' => 'Taxi',
    ]);

    $this->actingAs($super)
        ->post(route('admin.expenses.reject', $expense), [
            'rejection_reason' => 'Personal travel',
        ])
        ->assertRedirect(route('admin.expenses.index'))
        ->assertSessionHas('status', 'Taxi rejected.');

    $fresh = $expense->fresh();

    expect($fresh->status)->toBe(ExpenseStatus::Rejected)
        ->and($fresh->rejection_reason)->toBe('Personal travel');

    $this->actingAs($admin)
        ->get(route('admin.expenses.index'))
        ->assertOk()
        ->assertSee('Personal travel')
        ->assertSee(route('admin.expenses.edit', $expense), false);
});

test('an admin cannot change an approved expense and resubmits a rejected one', function () {
    $admin = User::factory()->create();
    $food = ExpenseCategory::factory()->create();
    $approved = Expense::factory()->create([
        'expense_category_id' => $food->id,
        'created_by' => $admin->id,
        'title' => 'Lunch',
    ]);
    $rejected = Expense::factory()->rejected()->create([
        'expense_category_id' => $food->id,
        'created_by' => $admin->id,
        'title' => 'Taxi',
    ]);

    $this->actingAs($admin)
        ->put(route('admin.expenses.update', $approved), [
            'expense_date' => now()->toDateString(),
            'expense_category_id' => $food->id,
            'title' => 'Changed',
            'amount' => '25.00',
            'payment_method' => PaymentMethod::Cash->value,
        ])
        ->assertForbidden();

    $this->actingAs($admin)
        ->put(route('admin.expenses.update', $rejected), [
            'expense_date' => now()->toDateString(),
            'expense_category_id' => $food->id,
            'title' => 'Office taxi',
            'amount' => '25.00',
            'payment_method' => PaymentMethod::Cash->value,
        ])
        ->assertRedirect(route('admin.expenses.index'))
        ->assertSessionHas('status', 'Expense resubmitted for approval.');

    expect($approved->fresh()->title)->toBe('Lunch')
        ->and($rejected->fresh()->title)->toBe('Office taxi')
        ->and($rejected->fresh()->status)->toBe(ExpenseStatus::Pending)
        ->and($rejected->fresh()->rejection_reason)->toBeNull();
});

test('dashboard and reports ignore pending expenses', function () {
    $admin = User::factory()->create();
    $food = ExpenseCategory::factory()->create(['name' => 'Food']);

    Expense::factory()->create([
        'expense_category_id' => $food->id,
        'created_by' => $admin->id,
        'expense_date' => now()->toDateString(),
        'amount' => 100,
        'title' => 'Lunch',
    ]);
    Expense::factory()->pending()->create([
        'expense_category_id' => $food->id,
        'created_by' => $admin->id,
        'expense_date' => now()->toDateString(),
        'amount' => 999,
        'title' => 'Pending bill',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('data-stat="today">₹100.00', false)
        ->assertSee('awaiting approval')
        ->assertSee('Review pending')
        ->assertDontSee('data-stat="today">₹1099.00', false);

    $this->actingAs($admin)
        ->get(route('admin.reports.index'))
        ->assertOk()
        ->assertSee('Lunch')
        ->assertSee('data-report-total="100.00"', false)
        ->assertDontSee('Pending bill');
});

test('the expense list can filter by approval status', function () {
    $admin = User::factory()->create();
    $food = ExpenseCategory::factory()->create();

    Expense::factory()->create([
        'expense_category_id' => $food->id,
        'created_by' => $admin->id,
        'title' => 'Approved lunch',
    ]);
    Expense::factory()->pending()->create([
        'expense_category_id' => $food->id,
        'created_by' => $admin->id,
        'title' => 'Waiting taxi',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.expenses.index', ['status' => ExpenseStatus::Pending->value]))
        ->assertOk()
        ->assertSee('Waiting taxi')
        ->assertDontSee('Approved lunch');
});
