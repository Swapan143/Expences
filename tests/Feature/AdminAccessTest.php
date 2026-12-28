<?php

use App\Models\Expense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('guests cannot download a receipt', function () {
    $expense = Expense::factory()->create([
        'receipt_path' => 'receipts/lunch.png',
    ]);

    $this->get(route('admin.expenses.receipt', $expense))
        ->assertRedirect(route('admin.login'));
});

test('a receipt path that leaves its folder is rejected', function () {
    Storage::fake('local');
    Storage::disk('local')->put('secret.png', 'secret');

    $admin = User::factory()->create();
    $expense = Expense::factory()->create([
        'created_by' => $admin->id,
        'receipt_path' => 'receipts/../secret.png',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.expenses.receipt', $expense))
        ->assertNotFound();
});

test('a missing receipt returns not found', function () {
    Storage::fake('local');

    $admin = User::factory()->create();
    $expense = Expense::factory()->create([
        'created_by' => $admin->id,
        'receipt_path' => 'receipts/missing.png',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.expenses.receipt', $expense))
        ->assertNotFound();

    $expense->delete();

    $this->actingAs($admin)
        ->get(route('admin.expenses.receipt', $expense))
        ->assertNotFound();
});

test('an inactive account is signed out from every admin area', function () {
    $admin = User::factory()->inactive()->create();

    foreach ([
        'admin.dashboard',
        'admin.expenses.index',
        'admin.reports.index',
        'admin.categories.index',
        'admin.users.index',
        'admin.settings.index',
        'admin.activity.index',
        'admin.discussions.index',
        'admin.chat.index',
    ] as $name) {
        $this->actingAs($admin)
            ->get(route($name))
            ->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }
});

test('each role can open only its own screens', function () {
    $admin = User::factory()->create();
    $super = User::factory()->superAdmin()->create();

    foreach ([
        'admin.dashboard',
        'admin.expenses.index',
        'admin.expenses.create',
        'admin.reports.index',
        'admin.discussions.index',
        'admin.discussions.create',
        'admin.chat.index',
    ] as $name) {
        $this->actingAs($admin)->get(route($name))->assertOk();
    }

    $this->actingAs($admin)->get(route('admin.categories.index'))->assertForbidden();
    $this->actingAs($admin)->get(route('admin.users.index'))->assertForbidden();
    $this->actingAs($admin)->get(route('admin.settings.index'))->assertForbidden();
    $this->actingAs($admin)->get(route('admin.activity.index'))->assertForbidden();
    $this->actingAs($admin)
        ->get(route('admin.reports.index', ['type' => 'yearly']))
        ->assertForbidden();

    foreach ([
        'admin.dashboard',
        'admin.expenses.index',
        'admin.categories.index',
        'admin.categories.create',
        'admin.users.index',
        'admin.users.create',
        'admin.reports.index',
        'admin.settings.index',
        'admin.activity.index',
        'admin.discussions.index',
        'admin.discussions.create',
        'admin.chat.index',
    ] as $name) {
        $this->actingAs($super)->get(route($name))->assertOk();
    }

    $this->actingAs($super)
        ->get(route('admin.reports.index', ['type' => 'yearly']))
        ->assertOk()
        ->assertSee('Yearly expense report');
});
