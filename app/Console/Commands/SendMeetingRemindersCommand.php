<?php

namespace App\Console\Commands;

use App\Mail\MeetingReminderMail;
use App\Models\Meeting;
use App\Support\ActivityLogger;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

#[Signature('meetings:send-reminders')]
#[Description('Email attendees 30 minutes before each meeting')]
class SendMeetingRemindersCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $meetings = Meeting::query()
            ->whereNull('reminder_sent_at')
            ->where('starts_at', '>', now())
            ->where('starts_at', '<=', now()->addMinutes(30))
            ->with([
                'creator:id,name',
                'attendees' => fn ($query) => $query->active()->orderBy('email'),
            ])
            ->get();

        $sent = 0;

        foreach ($meetings as $meeting) {
            try {
                foreach ($meeting->attendees as $user) {
                    Mail::to($user)->send(new MeetingReminderMail($meeting));
                    $sent++;
                }
            } catch (Throwable $exception) {
                report($exception);
                $this->error('Could not email reminders for '.$meeting->title.'.');

                continue;
            }

            ActivityLogger::withoutLogging(function () use ($meeting): void {
                $meeting->forceFill(['reminder_sent_at' => now()])->save();
            });
        }

        $this->info('Sent '.$sent.' meeting '.$this->choiceWord($sent).'.');

        return self::SUCCESS;
    }

    private function choiceWord(int $count): string
    {
        return $count === 1 ? 'reminder' : 'reminders';
    }
}
