<x-mail::message>
# {{ $heading }}

Approved office spending for **{{ $rangeLabel }}**.

- Total: **{{ $total }}**
- Expenses: **{{ $count }}**

@if ($categories !== [])
## By category

@foreach ($categories as $category)
- {{ $category['name'] }}: {{ $category['total'] }} ({{ $category['count'] }})
@endforeach
@endif

@if ($lines !== [])
## Expenses

@foreach ($lines as $line)
- {{ $line['date'] }} · {{ $line['title'] }} · {{ $line['category'] }} · {{ $line['amount'] }}
@endforeach
@else
No approved expenses were recorded in this period.
@endif

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
