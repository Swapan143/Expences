<?php

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guests are redirected to the admin login', function () {
    $this->get(route('admin.settings.index'))
        ->assertRedirect(route('admin.login'));
});

test('admins cannot change settings', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->get(route('admin.settings.index'))
        ->assertForbidden();

    $this->actingAs($admin)
        ->put(route('admin.settings.update'), settingPayload())
        ->assertForbidden();

    expect($admin->can('viewAny', Setting::class))->toBeFalse()
        ->and($admin->can('update', Setting::class))->toBeFalse();
});

test('super admins can view and save settings', function () {
    $super = User::factory()->superAdmin()->create();

    Setting::put('app_name', 'Daily Expense Management', $super->id);
    Setting::put('currency_symbol', '₹', $super->id);
    Setting::put('currency_code', 'INR', $super->id);

    $this->actingAs($super)
        ->get(route('admin.settings.index'))
        ->assertOk()
        ->assertSee('Daily Expense Management')
        ->assertSee('value="₹"', false)
        ->assertSee('value="INR"', false);

    $this->actingAs($super)
        ->put(route('admin.settings.update'), settingPayload([
            'app_name' => 'Acme Ledger',
            'currency_symbol' => '$',
            'currency_code' => 'usd',
        ]))
        ->assertRedirect(route('admin.settings.index'))
        ->assertSessionHas('status', 'Settings saved.');

    expect(Setting::getValue('app_name'))->toBe('Acme Ledger')
        ->and(Setting::getValue('currency_symbol'))->toBe('$')
        ->and(Setting::getValue('currency_code'))->toBe('USD')
        ->and((int) Setting::query()->where('key', 'app_name')->value('updated_by'))->toBe((int) $super->id);

    $this->actingAs($super)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Acme Ledger')
        ->assertSee('$0.00');
});

test('settings require a name, symbol, and three letter currency code', function () {
    $super = User::factory()->superAdmin()->create();

    $this->actingAs($super)
        ->from(route('admin.settings.index'))
        ->put(route('admin.settings.update'), settingPayload([
            'app_name' => '',
            'currency_symbol' => '',
            'currency_code' => 'US',
        ]))
        ->assertRedirect(route('admin.settings.index'))
        ->assertSessionHasErrors(['app_name', 'currency_symbol', 'currency_code']);
});

function settingPayload(array $overrides = []): array
{
    return [
        'app_name' => 'Daily Expense Management',
        'currency_symbol' => '₹',
        'currency_code' => 'INR',
        ...$overrides,
    ];
}
