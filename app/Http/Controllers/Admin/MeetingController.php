<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MeetingRequest;
use App\Mail\MeetingInviteMail;
use App\Models\Meeting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
use Throwable;

class MeetingController extends Controller
{
    /**
     * Schedule a meeting and email the selected employees.
     */
    public function store(MeetingRequest $request): RedirectResponse
    {
        $start = $request->startsAt();

        $meeting = Meeting::query()->create([
            'title' => $request->validated('title'),
            'starts_at' => $start,
            'ends_at' => $request->endsAt(),
            'created_by' => $request->user()->id,
        ]);

        $ids = $request->validated('attendee_ids');
        $meeting->attendees()->sync($ids);
        $meeting->load(['creator:id,name']);

        $invitesSent = true;

        try {
            User::query()
                ->active()
                ->whereIn('id', $ids)
                ->orderBy('email')
                ->get()
                ->each(fn (User $user) => Mail::to($user)->send(new MeetingInviteMail($meeting)));
        } catch (Throwable $exception) {
            report($exception);
            $invitesSent = false;
        }

        $redirect = redirect()->route('admin.calendar.index', [
            'month' => $start->format('Y-m'),
            'day' => $start->toDateString(),
        ]);

        if (! $invitesSent) {
            return $redirect
                ->with('status', 'Meeting scheduled, but the invite email could not be sent. Check the mail settings.')
                ->with('status_level', 'warning');
        }

        return $redirect
            ->with('status', 'Meeting scheduled. Invites sent. A reminder goes 30 minutes before it starts.');
    }
}
