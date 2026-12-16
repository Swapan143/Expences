<?php

use App\Enums\CategoryStatus;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('an expense keeps its category and author and can be soft deleted', function () {
    $author = User::factory()->create();
    $category = ExpenseCategory::factory()->create();

    $expense = Expense::factory()->create([
        'expense_category_id' => $category->id,
        'created_by' => $author->id,
        'payment_method' => PaymentMethod::Upi,
        'amount' => '125.50',
    ]);

    $expense->load(['category', 'creator']);

    expect($expense->category->is($category))->toBeTrue()
        ->and($expense->creator->is($author))->toBeTrue()
        ->and($expense->payment_method)->toBe(PaymentMethod::Upi)
        ->and($expense->amount)->toBe('125.50');

    $expense->delete();

    expect(Expense::query()->find($expense->id))->toBeNull()
        ->and(Expense::withTrashed()->find($expense->id))->not->toBeNull();
});

test('a category that still has expenses cannot be deleted', function () {
    $category = ExpenseCategory::factory()->create();
    Expense::factory()->create([
        'expense_category_id' => $category->id,
    ]);

    expect(fn () => $category->delete())->toThrow(QueryException::class);
});

test('category names cannot be duplicated', function () {
    ExpenseCategory::factory()->create(['name' => 'Food']);

    expect(fn () => ExpenseCategory::factory()->create(['name' => 'Food']))
        ->toThrow(QueryException::class);
});

test('the seeder creates the super admin, categories, and currency', function () {
    $this->seed();

    $admin = User::query()->where('email', 'superadmin@example.com')->first();

    expect($admin)->not->toBeNull()
        ->and($admin->role)->toBe(UserRole::SuperAdmin)
        ->and($admin->status)->toBe(UserStatus::Active)
        ->and($admin->isSuperAdmin())->toBeTrue()
        ->and($admin->isActive())->toBeTrue()
        ->and(Hash::check('password', $admin->password))->toBeTrue()
        ->and(ExpenseCategory::query()->active()->count())->toBe(10)
        ->and(ExpenseCategory::query()->where('status', CategoryStatus::Active)->count())->toBe(10)
        ->and(Setting::getValue('currency_code'))->toBe('INR')
        ->and(Setting::getValue('currency_symbol'))->toBe('₹');
});
