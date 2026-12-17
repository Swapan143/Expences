<footer {{ $attributes->merge(['class' => 'admin-footer border-top px-3 py-2']) }}>
    <p class="mb-0 small text-secondary">
        {{ config('app.name') }} &middot; {{ now()->year }}
    </p>
</footer>
