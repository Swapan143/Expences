<x-mail::message>
# Reminder: {{ $meeting->title }}

This meeting starts in 30 minutes.

- Starts: **{{ $meeting->starts_at?->format('d M Y H:i') }}**
- Ends: **{{ $meeting->ends_at?->format('d M Y H:i') }}**

<x-mail::button :url="url('/admin/calendar')">
Open calendar
</x-mail::button>

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
