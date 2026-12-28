<?php

use App\Mail\MeetingReminderMail;
use App\Models\Meeting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

test('attendees are reminded 30 minutes before a meeting', function () {
    Mail::fake();
    $this->travelTo('2026-12-28 14:30:00');

    $asha = User::factory()->create(['email' => 'asha@example.com']);
    $bina = User::factory()->create(['email' => 'bina@example.com']);
    User::factory()->inactive()->create(['email' => 'old@example.com']);

    $soon = Meeting::factory()->create([
        'title' => 'Budget review',
        'starts_at' => '2026-12-28 15:00:00',
        'ends_at' => '2026-12-28 16:00:00',
        'created_by' => $asha->id,
    ]);
    $soon->attendees()->attach([$asha->id, $bina->id]);

    $later = Meeting::factory()->create([
        'title' => 'Later catch-up',
        'starts_at' => '2026-12-28 18:00:00',
        'ends_at' => '2026-12-28 19:00:00',
        'created_by' => $asha->id,
    ]);
    $later->attendees()->attach($asha->id);

    $this->artisan('meetings:send-reminders')
        ->expectsOutput('Sent 2 meeting reminders.')
        ->assertSuccessful();

    Mail::assertSent(MeetingReminderMail::class, 2);
    Mail::assertSent(MeetingReminderMail::class, fn (MeetingReminderMail $mail): bool => $mail->hasTo($asha->email) && $mail->meeting->is($soon));
    Mail::assertSent(MeetingReminderMail::class, fn (MeetingReminderMail $mail): bool => $mail->hasTo($bina->email));
    Mail::assertNotSent(MeetingReminderMail::class, fn (MeetingReminderMail $mail): bool => $mail->meeting->is($later));

    expect($soon->fresh()->reminder_sent_at)->not->toBeNull()
        ->and($later->fresh()->reminder_sent_at)->toBeNull();

    $this->artisan('meetings:send-reminders')
        ->expectsOutput('Sent 0 meeting reminders.')
        ->assertSuccessful();

    Mail::assertSent(MeetingReminderMail::class, 2);
});
