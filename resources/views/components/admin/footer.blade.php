<footer {{ $attributes->merge(['class' => 'admin-footer']) }}>
    <p class="mb-0">
        {{ config('app.name') }} &middot; {{ now()->year }}
    </p>
</footer>
