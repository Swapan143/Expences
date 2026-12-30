<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('admins see their menu and not super admin items', function () {
    $admin = User::factory()->create([
        'name' => 'Asha Admin',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Dashboard')
        ->assertSee('Expenses')
        ->assertSee('Calendar')
        ->assertSee('Chat')
        ->assertSee('Discussions')
        ->assertSee('Reports')
        ->assertSee('Profile')
        ->assertSee('Log out')
        ->assertSee('Switch to dark mode')
        ->assertSee('id="theme-toggle"', false)
        ->assertSee('admin-bottom-nav', false)
        ->assertSee('Spend')
        ->assertSee('More')
        ->assertSee('Asha Admin')
        ->assertSee('aria-current="page"', false)
        ->assertDontSee('Categories')
        ->assertDontSee('Users')
        ->assertDontSee('Activity')
        ->assertDontSee('Settings');
});

test('super admins see the full menu', function () {
    $admin = User::factory()->superAdmin()->create();

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Chat')
        ->assertSee('Discussions')
        ->assertSee('Categories')
        ->assertSee('Users')
        ->assertSee('Activity')
        ->assertSee('Settings')
        ->assertSee(config('app.name'));
});
