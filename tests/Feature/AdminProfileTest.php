<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('guests are redirected to the admin login', function () {
    $this->get(route('admin.profile.edit'))
        ->assertRedirect(route('admin.login'));
});

test('an admin can update their name without a password', function () {
    $admin = User::factory()->create(['name' => 'Old Name']);

    $this->actingAs($admin)
        ->put(route('admin.profile.update'), [
            'name' => 'Asha Admin',
            'email' => $admin->email,
        ])
        ->assertRedirect(route('admin.profile.edit'))
        ->assertSessionHas('status', 'Profile saved.');

    expect($admin->fresh()->name)->toBe('Asha Admin');

    $this->actingAs($admin)
        ->withSession(['status' => 'Profile saved.'])
        ->get(route('admin.profile.edit'))
        ->assertOk()
        ->assertSee('id="app-toast"', false)
        ->assertSee('Profile saved.');
});

test('changing email or password requires the current password', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->from(route('admin.profile.edit'))
        ->put(route('admin.profile.update'), [
            'name' => $admin->name,
            'email' => 'new@example.com',
        ])
        ->assertRedirect(route('admin.profile.edit'))
        ->assertSessionHasErrors('current_password');

    $this->actingAs($admin)
        ->from(route('admin.profile.edit'))
        ->put(route('admin.profile.update'), [
            'name' => $admin->name,
            'email' => $admin->email,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])
        ->assertRedirect(route('admin.profile.edit'))
        ->assertSessionHasErrors('current_password');
});

test('an admin can change their password', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->put(route('admin.profile.update'), [
            'name' => $admin->name,
            'email' => $admin->email,
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])
        ->assertRedirect(route('admin.profile.edit'))
        ->assertSessionHas('status', 'Profile saved.');

    expect(Hash::check('new-password', $admin->fresh()->password))->toBeTrue();
});

test('profile emails stay unique', function () {
    $admin = User::factory()->create();
    User::factory()->create(['email' => 'taken@example.com']);

    $this->actingAs($admin)
        ->from(route('admin.profile.edit'))
        ->put(route('admin.profile.update'), [
            'name' => $admin->name,
            'email' => 'taken@example.com',
            'current_password' => 'password',
        ])
        ->assertRedirect(route('admin.profile.edit'))
        ->assertSessionHasErrors('email');
});
