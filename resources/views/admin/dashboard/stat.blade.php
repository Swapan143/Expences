<article class="stat-card accent-{{ $accent }}">
    <span class="stat-icon" aria-hidden="true">
        <i class="fa-solid {{ $icon }}"></i>
    </span>
    <div class="stat-copy">
        <p class="stat-label mb-1">{{ $label }}</p>
        <p class="stat-value mb-0" data-stat="{{ $stat }}">{{ $value }}</p>
        @isset($delta)
            <p @class(['stat-delta', 'mb-0', 'is-'.$delta['direction']])>{{ $delta['label'] }}</p>
        @endisset
    </div>
</article>
