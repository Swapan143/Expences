<?php

use App\Enums\ActivityAction;
use App\Enums\PaymentMethod;
use App\Models\ActivityLog;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;

uses(RefreshDatabase::class);

test('guests are redirected to the admin login', function () {
    $this->get(route('admin.activity.index'))
        ->assertRedirect(route('admin.login'));
});

test('admins cannot open the activity log', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->get(route('admin.activity.index'))
        ->assertForbidden();
});

test('super admins can open the activity log', function () {
    $super = User::factory()->superAdmin()->create(['name' => 'Rina Super']);

    $this->actingAs($super)
        ->get(route('admin.activity.index'))
        ->assertOk()
        ->assertSee('Activity')
        ->assertSee('Someone created account Rina Super');
});

test('recording an expense writes a created log without a password', function () {
    $admin = User::factory()->create(['name' => 'Asha Admin']);
    $food = ExpenseCategory::factory()->create(['name' => 'Food']);

    $this->actingAs($admin)
        ->post(route('admin.expenses.store'), [
            'expense_date' => now()->toDateString(),
            'expense_category_id' => $food->id,
            'title' => 'Team lunch',
            'amount' => '120.00',
            'payment_method' => PaymentMethod::Upi->value,
        ])
        ->assertRedirect(route('admin.expenses.index'));

    $log = ActivityLog::query()
        ->where('action', ActivityAction::Created)
        ->where('subject_type', 'expense')
        ->latest('id')
        ->first();

    expect($log)->not->toBeNull()
        ->and($log->description)->toBe('Asha Admin created expense Team lunch')
        ->and($log->user_id)->toBe($admin->id)
        ->and(json_encode($log->properties))->not->toContain('$2y$')
        ->and($log->properties['new']['title'])->toBe('Team lunch');
});

test('approving an expense writes an approved log', function () {
    $super = User::factory()->superAdmin()->create(['name' => 'Rina Super']);
    $admin = User::factory()->create();
    $expense = Expense::factory()->pending()->create([
        'created_by' => $admin->id,
        'title' => 'Taxi',
    ]);

    $this->actingAs($super)
        ->post(route('admin.expenses.approve', $expense))
        ->assertRedirect();

    $log = ActivityLog::query()
        ->where('action', ActivityAction::Approved)
        ->where('subject_id', $expense->id)
        ->first();

    expect($log)->not->toBeNull()
        ->and($log->description)->toBe('Rina Super approved expense Taxi')
        ->and($log->properties['new']['status'])->toBe('approved');
});

test('sign in and sign out are recorded', function () {
    $admin = User::factory()->create(['name' => 'Asha Admin']);

    $this->post(route('admin.login.store'), [
        'email' => $admin->email,
        'password' => 'password',
    ])->assertRedirect(route('admin.dashboard'));

    expect(ActivityLog::query()->where('action', ActivityAction::LoggedIn)->value('description'))
        ->toBe('Asha Admin signed in');

    $this->actingAs($admin)
        ->post(route('admin.logout'))
        ->assertRedirect(route('admin.login'));

    expect(ActivityLog::query()->where('action', ActivityAction::LoggedOut)->value('description'))
        ->toBe('Asha Admin signed out');
});

test('a password reset is logged once without hashing the secret', function () {
    $admin = User::factory()->create(['name' => 'Asha Admin']);
    $token = Password::broker()->createToken($admin);

    $this->post(route('admin.password.update'), [
        'token' => $token,
        'email' => $admin->email,
        'password' => 'fresh-password',
        'password_confirmation' => 'fresh-password',
    ])->assertRedirect(route('admin.login'));

    $logs = ActivityLog::query()
        ->where('subject_type', 'user')
        ->where('subject_id', $admin->id)
        ->whereIn('action', [ActivityAction::Updated, ActivityAction::PasswordReset])
        ->get();

    expect($logs)->toHaveCount(1)
        ->and($logs->first()->action)->toBe(ActivityAction::PasswordReset)
        ->and($logs->first()->description)->toBe('Asha Admin reset their password')
        ->and(json_encode($logs->first()->properties))->not->toContain('fresh-password')
        ->and(Hash::check('fresh-password', $admin->fresh()->password))->toBeTrue();
});

test('saving settings writes one activity row', function () {
    $super = User::factory()->superAdmin()->create(['name' => 'Rina Super']);

    $this->actingAs($super)
        ->put(route('admin.settings.update'), [
            'app_name' => 'Acme Ledger',
            'currency_symbol' => '$',
            'currency_code' => 'USD',
        ])
        ->assertRedirect(route('admin.settings.index'));

    $logs = ActivityLog::query()->where('action', ActivityAction::SettingsUpdated)->get();

    expect($logs)->toHaveCount(1)
        ->and($logs->first()->description)->toBe('Rina Super updated application settings')
        ->and($logs->first()->subject_type)->toBe('setting')
        ->and($logs->first()->properties['new']['app_name'])->toBe('Acme Ledger');
});

test('activity can be filtered by action and type', function () {
    $super = User::factory()->superAdmin()->create(['name' => 'Rina Super']);
    $food = ExpenseCategory::factory()->create(['name' => 'Food']);

    $this->actingAs($super)
        ->post(route('admin.expenses.store'), [
            'expense_date' => now()->toDateString(),
            'expense_category_id' => $food->id,
            'title' => 'Office tea',
            'amount' => '20.00',
            'payment_method' => PaymentMethod::Cash->value,
        ])
        ->assertRedirect(route('admin.expenses.index'));

    $this->actingAs($super)
        ->get(route('admin.activity.index', ['action' => ActivityAction::Created->value, 'type' => 'expense']))
        ->assertOk()
        ->assertSee('Rina Super created expense Office tea')
        ->assertDontSee('Rina Super created account Rina Super')
        ->assertDontSee('Rina Super created category Food');
});
