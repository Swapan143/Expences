<?php

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guests are redirected to the admin login', function () {
    $this->get(route('admin.chat.index'))
        ->assertRedirect(route('admin.login'));
});

test('admins and super admins can open team chat', function () {
    $admin = User::factory()->create(['name' => 'Asha Admin']);
    $super = User::factory()->superAdmin()->create(['name' => 'Rina Super']);

    $this->actingAs($admin)
        ->get(route('admin.chat.index'))
        ->assertOk()
        ->assertSee('Team chat')
        ->assertSee('Asha Admin')
        ->assertSee('Rina Super')
        ->assertSee('Write a message');

    $this->actingAs($super)
        ->get(route('admin.chat.index'))
        ->assertOk()
        ->assertSee('Team chat')
        ->assertSee('Everyone');
});

test('an admin can send a team message that a super admin can read', function () {
    $admin = User::factory()->create(['name' => 'Asha Admin']);
    $super = User::factory()->superAdmin()->create(['name' => 'Rina Super']);

    $this->actingAs($admin)
        ->post(route('admin.chat.messages.store', Conversation::team()), [
            'body' => 'Tea budget looks high this week.',
        ])
        ->assertRedirect();

    $this->actingAs($super)
        ->get(route('admin.chat.index'))
        ->assertOk()
        ->assertSee('Tea budget looks high this week.')
        ->assertSee('Asha Admin');
});

test('a json send and poll return the new message', function () {
    $admin = User::factory()->create();
    $conversation = Conversation::team();

    $this->actingAs($admin)
        ->postJson(route('admin.chat.messages.store', $conversation), [
            'body' => 'Hello team',
        ])
        ->assertOk()
        ->assertJsonPath('message.body', 'Hello team')
        ->assertJsonPath('message.mine', true);

    $id = $conversation->messages()->value('id');

    $this->actingAs($admin)
        ->getJson(route('admin.chat.messages.index', ['conversation' => $conversation, 'after' => 0]))
        ->assertOk()
        ->assertJsonPath('messages.0.body', 'Hello team')
        ->assertJsonPath('messages.0.id', $id);
});

test('direct chat is only for the two people', function () {
    $asha = User::factory()->create(['name' => 'Asha Admin']);
    $bina = User::factory()->create(['name' => 'Bina Admin']);
    $other = User::factory()->create(['name' => 'Other Admin']);

    $this->actingAs($asha)
        ->get(route('admin.chat.with', $bina))
        ->assertRedirect();

    $conversation = Conversation::between($asha, $bina);

    $this->actingAs($asha)
        ->post(route('admin.chat.messages.store', $conversation), [
            'body' => 'Can you check the taxi bill?',
        ])
        ->assertRedirect(route('admin.chat.show', $conversation));

    $this->actingAs($bina)
        ->get(route('admin.chat.show', $conversation))
        ->assertOk()
        ->assertSee('Can you check the taxi bill?')
        ->assertSee('Asha Admin');

    $this->actingAs($other)
        ->get(route('admin.chat.show', $conversation))
        ->assertForbidden();

    $this->actingAs($other)
        ->post(route('admin.chat.messages.store', $conversation), [
            'body' => 'Should not land',
        ])
        ->assertForbidden();
});

test('a person cannot open a chat with themselves or an inactive account', function () {
    $admin = User::factory()->create();
    $inactive = User::factory()->inactive()->create();

    $this->actingAs($admin)
        ->get(route('admin.chat.with', $admin))
        ->assertNotFound();

    $this->actingAs($admin)
        ->get(route('admin.chat.with', $inactive))
        ->assertNotFound();
});

test('an empty chat message is rejected', function () {
    $admin = User::factory()->create();
    $conversation = Conversation::team();

    $this->actingAs($admin)
        ->from(route('admin.chat.index'))
        ->post(route('admin.chat.messages.store', $conversation), [
            'body' => '   ',
        ])
        ->assertRedirect(route('admin.chat.index'))
        ->assertSessionHasErrors('body');
});
