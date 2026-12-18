<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

uses(RefreshDatabase::class);

test('guests can open the forgot password page from login', function () {
    $this->get(route('admin.login'))
        ->assertOk()
        ->assertSee('Forgot password?')
        ->assertSee(route('admin.password.request'), false);

    $this->get(route('admin.password.request'))
        ->assertOk()
        ->assertSee('Send reset link');
});

test('an active admin receives a reset link', function () {
    Notification::fake();

    $admin = User::factory()->create();

    $this->from(route('admin.password.request'))
        ->post(route('admin.password.email'), ['email' => $admin->email])
        ->assertRedirect(route('admin.password.request'))
        ->assertSessionHas('status');

    Notification::assertSentTo($admin, ResetPassword::class, function (ResetPassword $notification) use ($admin): bool {
        expect($notification->toMail($admin)->actionUrl)
            ->toContain('/admin/reset-password/'.$notification->token)
            ->toContain('email='.urlencode($admin->email));

        return true;
    });
});

test('unknown and inactive accounts get the same response and no email', function () {
    Notification::fake();

    $inactive = User::factory()->inactive()->create();

    $this->from(route('admin.password.request'))
        ->post(route('admin.password.email'), ['email' => 'missing@example.com'])
        ->assertRedirect(route('admin.password.request'))
        ->assertSessionHas('status');

    $this->from(route('admin.password.request'))
        ->post(route('admin.password.email'), ['email' => $inactive->email])
        ->assertRedirect(route('admin.password.request'))
        ->assertSessionHas('status');

    Notification::assertNothingSent();
});

test('a valid token updates the password', function () {
    $admin = User::factory()->create();
    $token = Password::broker()->createToken($admin);

    $this->get(route('admin.password.reset', [
        'token' => $token,
        'email' => $admin->email,
    ]))
        ->assertOk()
        ->assertSee('Reset password');

    $this->post(route('admin.password.update'), [
        'token' => $token,
        'email' => $admin->email,
        'password' => 'fresh-password',
        'password_confirmation' => 'fresh-password',
    ])
        ->assertRedirect(route('admin.login'))
        ->assertSessionHas('status', 'Password updated. Sign in with the new password.');

    $this->post(route('admin.login.store'), [
        'email' => $admin->email,
        'password' => 'fresh-password',
    ])->assertRedirect(route('admin.dashboard'));
});
