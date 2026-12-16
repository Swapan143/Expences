<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

test('guests can view the admin login page', function () {
    $this->get(route('admin.login'))
        ->assertOk()
        ->assertSee('Sign in')
        ->assertSee('name="email"', false);
});

test('guests are redirected to the login page', function () {
    $this->get(route('admin.dashboard'))
        ->assertRedirect(route('admin.login'));
});

test('active admins can sign in and the session id changes', function () {
    $admin = User::factory()->create();

    $this->get(route('admin.login'));
    $sessionId = session()->getId();

    $response = $this->post(route('admin.login.store'), [
        'email' => $admin->email,
        'password' => 'password',
    ]);

    $response->assertRedirect(route('admin.dashboard'));
    $this->assertAuthenticatedAs($admin);
    expect(session()->getId())->not->toBe($sessionId);

    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee($admin->name);
});

test('remember me stores a recaller cookie', function () {
    $admin = User::factory()->create();

    $response = $this->post(route('admin.login.store'), [
        'email' => $admin->email,
        'password' => 'password',
        'remember' => '1',
    ]);

    $response->assertRedirect(route('admin.dashboard'));
    $this->assertAuthenticatedAs($admin);
    $response->assertCookie(Auth::guard('web')->getRecallerName());
});

test('inactive users and bad passwords receive the same error', function () {
    $inactive = User::factory()->inactive()->create();
    $active = User::factory()->create();

    $inactiveResponse = $this->from(route('admin.login'))->post(route('admin.login.store'), [
        'email' => $inactive->email,
        'password' => 'password',
    ]);

    $wrongPasswordResponse = $this->from(route('admin.login'))->post(route('admin.login.store'), [
        'email' => $active->email,
        'password' => 'wrong-password',
    ]);

    $inactiveResponse->assertRedirect(route('admin.login'))
        ->assertSessionHasErrors(['email' => __('auth.failed')]);
    $wrongPasswordResponse->assertRedirect(route('admin.login'))
        ->assertSessionHasErrors(['email' => __('auth.failed')]);
    $this->assertGuest();
});

test('login requires an email and password', function () {
    $this->from(route('admin.login'))
        ->post(route('admin.login.store'), [])
        ->assertRedirect(route('admin.login'))
        ->assertSessionHasErrors(['email', 'password']);

    $this->assertGuest();
});

test('repeated failures are rate limited', function () {
    $admin = User::factory()->create();

    foreach (range(1, 5) as $attempt) {
        $this->from(route('admin.login'))->post(route('admin.login.store'), [
            'email' => $admin->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');
    }

    $this->from(route('admin.login'))->post(route('admin.login.store'), [
        'email' => $admin->email,
        'password' => 'wrong-password',
    ])->assertSessionHasErrors('email');

    expect(session('errors')->first('email'))->toContain('Too many login attempts');
    $this->assertGuest();
});

test('signed-in users are sent from the login page to the dashboard', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->get(route('admin.login'))
        ->assertRedirect(route('admin.dashboard'));
});

test('logout ends the session', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.logout'))
        ->assertRedirect(route('admin.login'));

    $this->assertGuest();
    $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
});

test('a deactivated session is signed out', function () {
    $admin = User::factory()->inactive()->create();

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertRedirect(route('admin.login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('role middleware denies admins and allows super admins', function () {
    Route::middleware(['web', 'auth', 'active', 'role:super_admin'])->get(
        '/admin/super-admin-probe',
        fn () => 'super-admin',
    );

    $admin = User::factory()->create();
    $superAdmin = User::factory()->superAdmin()->create();

    $this->actingAs($admin)
        ->get('/admin/super-admin-probe')
        ->assertForbidden();

    $this->actingAs($superAdmin)
        ->get('/admin/super-admin-probe')
        ->assertOk()
        ->assertSee('super-admin');
});
