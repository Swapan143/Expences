<?php

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('guests are redirected to the admin login', function () {
    $this->get(route('admin.users.index'))
        ->assertRedirect(route('admin.login'));
});

test('admins cannot manage users', function () {
    $admin = User::factory()->create();
    $account = User::factory()->create();

    $this->actingAs($admin)->get(route('admin.users.index'))->assertForbidden();
    $this->actingAs($admin)->get(route('admin.users.create'))->assertForbidden();
    $this->actingAs($admin)->post(route('admin.users.store'), userPayload())->assertForbidden();
    $this->actingAs($admin)->get(route('admin.users.edit', $account))->assertForbidden();
    $this->actingAs($admin)->put(route('admin.users.update', $account), userPayload())->assertForbidden();
    $this->actingAs($admin)->delete(route('admin.users.destroy', $account))->assertForbidden();

    expect($admin->can('viewAny', User::class))->toBeFalse();
});

test('super admins can create an account', function () {
    $super = User::factory()->superAdmin()->create();

    $this->actingAs($super)
        ->get(route('admin.users.create'))
        ->assertOk()
        ->assertSee('Create account');

    $this->actingAs($super)
        ->post(route('admin.users.store'), userPayload([
            'name' => 'Mina Shah',
            'email' => 'mina@example.com',
        ]))
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('status', 'Account created.');

    $account = User::query()->where('email', 'mina@example.com')->first();

    expect($account)->not->toBeNull()
        ->and($account->role)->toBe(UserRole::Admin)
        ->and($account->status)->toBe(UserStatus::Active)
        ->and(Hash::check('password1', $account->password))->toBeTrue();

    $this->actingAs($super)
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertSee('Mina Shah')
        ->assertSee('mina@example.com')
        ->assertSee('aria-current="page"', false);
});

test('user emails stay unique and passwords must be confirmed', function () {
    $super = User::factory()->superAdmin()->create();
    User::factory()->create(['email' => 'mina@example.com']);

    $this->actingAs($super)
        ->from(route('admin.users.create'))
        ->post(route('admin.users.store'), userPayload([
            'email' => 'mina@example.com',
            'password' => 'short',
            'password_confirmation' => 'other-password',
        ]))
        ->assertRedirect(route('admin.users.create'))
        ->assertSessionHasErrors(['email', 'password']);
});

test('a blank password leaves the current password unchanged', function () {
    $super = User::factory()->superAdmin()->create();
    $account = User::factory()->create([
        'name' => 'Mina Shah',
        'email' => 'mina@example.com',
    ]);
    $password = $account->password;

    $this->actingAs($super)
        ->put(route('admin.users.update', $account), userPayload([
            'name' => 'Mina S.',
            'email' => 'mina@example.com',
            'password' => '',
            'password_confirmation' => '',
        ]))
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('status', 'Account updated.');

    $fresh = $account->fresh();

    expect($fresh->name)->toBe('Mina S.')
        ->and($fresh->password)->toBe($password);
});

test('a filled password replaces the current one', function () {
    $super = User::factory()->superAdmin()->create();
    $account = User::factory()->create(['email' => 'mina@example.com']);

    $this->actingAs($super)
        ->put(route('admin.users.update', $account), userPayload([
            'email' => 'mina@example.com',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]))
        ->assertRedirect(route('admin.users.index'));

    expect(Hash::check('new-password', $account->fresh()->password))->toBeTrue();
});

test('the user list filters by name, role, and status', function () {
    $super = User::factory()->superAdmin()->create(['name' => 'Asha Super', 'email' => 'asha@example.com']);
    User::factory()->create(['name' => 'Mina Shah', 'email' => 'mina@example.com']);
    User::factory()->inactive()->create(['name' => 'Inactive User', 'email' => 'idle@example.com']);

    $this->actingAs($super)
        ->get(route('admin.users.index', ['search' => 'Mina']))
        ->assertOk()
        ->assertSee('mina@example.com')
        ->assertDontSee('asha@example.com')
        ->assertDontSee('idle@example.com');

    $this->actingAs($super)
        ->get(route('admin.users.index', ['role' => UserRole::Admin->value]))
        ->assertOk()
        ->assertSee('mina@example.com')
        ->assertDontSee('asha@example.com');

    $this->actingAs($super)
        ->get(route('admin.users.index', ['status' => UserStatus::Inactive->value]))
        ->assertOk()
        ->assertSee('idle@example.com')
        ->assertDontSee('mina@example.com');
});

test('the last active super admin cannot be demoted or deactivated', function () {
    $super = User::factory()->superAdmin()->create();

    $this->actingAs($super)
        ->from(route('admin.users.edit', $super))
        ->put(route('admin.users.update', $super), userPayload([
            'name' => $super->name,
            'email' => $super->email,
            'role' => UserRole::Admin->value,
            'password' => '',
            'password_confirmation' => '',
        ]))
        ->assertRedirect(route('admin.users.edit', $super))
        ->assertSessionHasErrors('role');

    $this->actingAs($super)
        ->from(route('admin.users.edit', $super))
        ->put(route('admin.users.update', $super), userPayload([
            'name' => $super->name,
            'email' => $super->email,
            'status' => UserStatus::Inactive->value,
            'role' => UserRole::SuperAdmin->value,
            'password' => '',
            'password_confirmation' => '',
        ]))
        ->assertRedirect(route('admin.users.edit', $super))
        ->assertSessionHasErrors('role');

    $fresh = $super->fresh();

    expect($fresh->role)->toBe(UserRole::SuperAdmin)
        ->and($fresh->status)->toBe(UserStatus::Active);

    $this->actingAs($super)
        ->delete(route('admin.users.destroy', $super))
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('status_level', 'warning');

    $this->assertModelExists($super);
});

test('another super admin can be demoted when one remains', function () {
    $keeper = User::factory()->superAdmin()->create();
    $other = User::factory()->superAdmin()->create();

    $this->actingAs($keeper)
        ->put(route('admin.users.update', $other), userPayload([
            'name' => $other->name,
            'email' => $other->email,
            'role' => UserRole::Admin->value,
            'password' => '',
            'password_confirmation' => '',
        ]))
        ->assertRedirect(route('admin.users.index'));

    expect($other->fresh()->role)->toBe(UserRole::Admin);
});

test('a signed-in super admin cannot delete that same account', function () {
    $keeper = User::factory()->superAdmin()->create();
    $current = User::factory()->superAdmin()->create(['name' => 'Current Admin']);

    $this->actingAs($current)
        ->delete(route('admin.users.destroy', $current))
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('status', 'You cannot delete the account you are signed in with.');

    $this->assertModelExists($current);
    expect($keeper->fresh())->not->toBeNull();
});

test('a super admin who deactivates their own account is signed out', function () {
    User::factory()->superAdmin()->create();
    $current = User::factory()->superAdmin()->create();

    $this->actingAs($current)
        ->put(route('admin.users.update', $current), userPayload([
            'name' => $current->name,
            'email' => $current->email,
            'password' => '',
            'password_confirmation' => '',
            'role' => UserRole::SuperAdmin->value,
            'status' => UserStatus::Inactive->value,
        ]))
        ->assertRedirect(route('admin.users.index'));

    $this->actingAs($current->fresh())
        ->get(route('admin.users.index'))
        ->assertRedirect(route('admin.login'))
        ->assertSessionHasErrors([
            'email' => 'Your account is inactive. Ask a super admin to activate it.',
        ]);

    expect($current->fresh()->status)->toBe(UserStatus::Inactive);
});

test('an account that recorded expenses is deactivated instead of deleted', function () {
    $super = User::factory()->superAdmin()->create();
    $account = User::factory()->create(['name' => 'Mina Shah']);
    $category = ExpenseCategory::factory()->create();
    $expense = Expense::factory()->create([
        'expense_category_id' => $category->id,
        'created_by' => $account->id,
        'title' => 'Lunch',
    ]);
    $expense->delete();

    DB::table('sessions')->insert([
        'id' => 'mina-session',
        'user_id' => $account->id,
        'payload' => 'test',
        'last_activity' => time(),
    ]);

    $this->actingAs($super)
        ->delete(route('admin.users.destroy', $account))
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('status_level', 'warning');

    expect($account->fresh()->status)->toBe(UserStatus::Inactive)
        ->and(DB::table('sessions')->where('user_id', $account->id)->count())->toBe(0);

    $this->actingAs($super)
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertSee('data-count="0"', false);
});

test('an unused account can be deleted', function () {
    $super = User::factory()->superAdmin()->create();
    $account = User::factory()->create(['name' => 'Temporary Admin']);

    $this->actingAs($super)
        ->delete(route('admin.users.destroy', $account))
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('status', 'Temporary Admin deleted.');

    $this->assertModelMissing($account);
});

function userPayload(array $overrides = []): array
{
    return [
        'name' => 'Mina Shah',
        'email' => 'mina@example.com',
        'password' => 'password1',
        'password_confirmation' => 'password1',
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
        ...$overrides,
    ];
}
