<x-mail::message>
# {{ $meeting->title }}

You are invited to a meeting.

- Starts: **{{ $meeting->starts_at?->format('d M Y H:i') }}**
- Ends: **{{ $meeting->ends_at?->format('d M Y H:i') }}**
- Organised by: **{{ $meeting->creator?->name ?? 'an admin' }}**

A reminder email is sent 30 minutes before the start time.

<x-mail::button :url="url('/admin/calendar')">
Open calendar
</x-mail::button>

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
