<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the login page is installable as an app', function () {
    $this->get(route('admin.login'))
        ->assertOk()
        ->assertSee(route('manifest'), false)
        ->assertSee('apple-mobile-web-app-capable', false)
        ->assertSee('viewport-fit=cover', false)
        ->assertSee(asset('icons/apple-touch-icon.png'), false)
        ->assertSee('Install the app');
});

test('the web app manifest describes a standalone app', function () {
    $response = $this->get(route('manifest'));

    $response->assertOk()
        ->assertJsonPath('short_name', 'Expenses')
        ->assertJsonPath('display', 'standalone')
        ->assertJsonPath('start_url', '/admin/dashboard')
        ->assertJsonPath('theme_color', '#9a3412');

    expect($response->headers->get('content-type'))->toContain('application/manifest+json');
    expect($response->json('icons'))->toHaveCount(3);
});

test('the offline page is public', function () {
    $this->get(route('offline'))
        ->assertOk()
        ->assertSee("You're offline", false)
        ->assertSee('Try again');
});

test('signed-in admins get the phone navigation', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('class="admin-bottom-nav d-lg-none"', false)
        ->assertSee(route('admin.expenses.index'), false)
        ->assertSee(route('admin.calendar.index'), false)
        ->assertSee('Home')
        ->assertSee('More');
});
