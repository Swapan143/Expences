@props([
    'icon' => 'fa-solid fa-inbox',
    'message' => 'Nothing to show yet.',
])

<div {{ $attributes->class('empty-state') }}>
    <i class="{{ $icon }}" aria-hidden="true"></i>
    <p class="mb-0">{{ $message }}</p>
</div>
