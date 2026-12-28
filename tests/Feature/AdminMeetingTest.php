<?php

use App\Mail\MeetingInviteMail;
use App\Models\Meeting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

test('guests cannot schedule a meeting', function () {
    $this->post(route('admin.meetings.store'), meetingPayload())
        ->assertRedirect(route('admin.login'));
});

test('clicking a calendar day opens the meeting form', function () {
    $admin = User::factory()->create(['name' => 'Asha Admin']);

    $this->actingAs($admin)
        ->get(route('admin.calendar.index', [
            'month' => '2026-12',
            'day' => '2026-12-28',
            'meeting' => 1,
        ]))
        ->assertOk()
        ->assertSee('Schedule meeting')
        ->assertSee('Start time')
        ->assertSee('End date')
        ->assertSee('Notify employees')
        ->assertSee('Asha Admin')
        ->assertSee('data-open="1"', false);
});

test('an admin can schedule a meeting and notify selected employees', function () {
    Mail::fake();
    $this->travelTo('2026-12-28 09:00:00');

    $owner = User::factory()->create(['name' => 'Rina Super']);
    $asha = User::factory()->create(['name' => 'Asha Admin', 'email' => 'asha@example.com']);
    User::factory()->inactive()->create(['name' => 'Old Admin']);

    $this->actingAs($owner)
        ->from(route('admin.calendar.index', ['month' => '2026-12', 'day' => '2026-12-28', 'meeting' => 1]))
        ->post(route('admin.meetings.store'), meetingPayload([
            'title' => 'Budget review',
            'attendee_ids' => [$asha->id],
        ]))
        ->assertRedirect(route('admin.calendar.index', [
            'month' => '2026-12',
            'day' => '2026-12-28',
        ]))
        ->assertSessionHas('status');

    $meeting = Meeting::query()->where('title', 'Budget review')->first();

    expect($meeting)->not->toBeNull()
        ->and($meeting->starts_at?->format('Y-m-d H:i'))->toBe('2026-12-28 15:00')
        ->and($meeting->ends_at?->format('Y-m-d H:i'))->toBe('2026-12-28 16:00')
        ->and($meeting->attendees()->pluck('users.id')->all())->toBe([$asha->id]);

    Mail::assertSent(MeetingInviteMail::class, 1);
    Mail::assertSent(MeetingInviteMail::class, function (MeetingInviteMail $mail) use ($asha): bool {
        return $mail->hasTo($asha->email)
            && $mail->meeting->title === 'Budget review';
    });

    $this->actingAs($owner)
        ->get(route('admin.calendar.index', ['month' => '2026-12', 'day' => '2026-12-28']))
        ->assertOk()
        ->assertSee('Budget review')
        ->assertSee('1 meeting')
        ->assertSee('Asha Admin');
});

test('a meeting needs a future start, an end after start, and an employee', function () {
    $this->travelTo('2026-12-28 18:00:00');

    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->from(route('admin.calendar.index', ['month' => '2026-12', 'day' => '2026-12-28', 'meeting' => 1]))
        ->post(route('admin.meetings.store'), meetingPayload([
            'start_time' => '10:00',
            'end_time' => '09:00',
            'attendee_ids' => [],
        ]))
        ->assertRedirect(route('admin.calendar.index', [
            'month' => '2026-12',
            'day' => '2026-12-28',
            'meeting' => 1,
        ]))
        ->assertSessionHasErrors(['start_time', 'end_time', 'attendee_ids']);
});

function meetingPayload(array $overrides = []): array
{
    return [
        'title' => 'Team sync',
        'start_date' => '2026-12-28',
        'start_time' => '15:00',
        'end_date' => '2026-12-28',
        'end_time' => '16:00',
        'attendee_ids' => [1],
        ...$overrides,
    ];
}
