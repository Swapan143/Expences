<?php

use App\Models\Discussion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guests are redirected to the admin login', function () {
    $this->get(route('admin.discussions.index'))
        ->assertRedirect(route('admin.login'));
});

test('admins and super admins can open discussions', function () {
    $admin = User::factory()->create();
    $super = User::factory()->superAdmin()->create();

    $this->actingAs($admin)
        ->get(route('admin.discussions.index'))
        ->assertOk()
        ->assertSee('Discussions')
        ->assertSee('New discussion');

    $this->actingAs($super)
        ->get(route('admin.discussions.create'))
        ->assertOk()
        ->assertSee('Start discussion');
});

test('an admin can start a thread and a super admin can reply', function () {
    $admin = User::factory()->create(['name' => 'Asha Admin']);
    $super = User::factory()->superAdmin()->create(['name' => 'Rina Super']);

    $this->actingAs($admin)
        ->post(route('admin.discussions.store'), [
            'title' => 'Office tea budget',
            'body' => 'Should we raise the monthly tea limit?',
        ])
        ->assertRedirect();

    $discussion = Discussion::query()->where('title', 'Office tea budget')->first();

    expect($discussion)->not->toBeNull()
        ->and($discussion->user_id)->toBe($admin->id);

    $this->actingAs($super)
        ->post(route('admin.discussions.reply', $discussion), [
            'body' => 'Yes, we can review it this week.',
        ])
        ->assertRedirect(route('admin.discussions.show', $discussion));

    $this->actingAs($admin)
        ->get(route('admin.discussions.show', $discussion))
        ->assertOk()
        ->assertSee('Office tea budget')
        ->assertSee('Should we raise the monthly tea limit?')
        ->assertSee('Yes, we can review it this week.')
        ->assertSee('Asha Admin')
        ->assertSee('Rina Super')
        ->assertSee('Admin')
        ->assertSee('Super Admin');
});

test('an admin cannot delete someone else\'s discussion', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $discussion = Discussion::factory()->create([
        'user_id' => $owner->id,
        'title' => 'Keep this thread',
    ]);

    $this->actingAs($other)
        ->delete(route('admin.discussions.destroy', $discussion))
        ->assertForbidden();

    $this->actingAs($owner)
        ->delete(route('admin.discussions.destroy', $discussion))
        ->assertRedirect(route('admin.discussions.index'));

    $this->assertDatabaseMissing('discussions', ['id' => $discussion->id]);
});

test('a super admin can delete any discussion', function () {
    $admin = User::factory()->create();
    $super = User::factory()->superAdmin()->create();
    $discussion = Discussion::factory()->create([
        'user_id' => $admin->id,
        'title' => 'Remove this',
    ]);

    $this->actingAs($super)
        ->delete(route('admin.discussions.destroy', $discussion))
        ->assertRedirect(route('admin.discussions.index'));

    $this->assertDatabaseMissing('discussions', ['id' => $discussion->id]);
});
