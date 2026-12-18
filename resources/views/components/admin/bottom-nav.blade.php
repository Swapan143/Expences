@php
    $items = [
        ['label' => 'Home', 'icon' => 'fa-solid fa-gauge-high', 'route' => 'admin.dashboard', 'active' => 'admin.dashboard'],
        ['label' => 'Spend', 'icon' => 'fa-solid fa-receipt', 'route' => 'admin.expenses.index', 'active' => 'admin.expenses.*'],
        ['label' => 'Days', 'icon' => 'fa-solid fa-calendar-days', 'route' => 'admin.calendar.index', 'active' => 'admin.calendar.*'],
        ['label' => 'Reports', 'icon' => 'fa-solid fa-chart-column', 'route' => 'admin.reports.index', 'active' => 'admin.reports.*'],
    ];
@endphp

<nav class="admin-bottom-nav d-lg-none" aria-label="App">
    @foreach ($items as $item)
        @php
            $available = Route::has($item['route']);
            $isActive = $available && request()->routeIs($item['active']);
        @endphp

        @if ($available)
            <a
                href="{{ route($item['route']) }}"
                @class(['admin-bottom-nav-link', 'active' => $isActive])
                @if ($isActive) aria-current="page" @endif
            >
                <i class="{{ $item['icon'] }}" aria-hidden="true"></i>
                <span>{{ $item['label'] }}</span>
            </a>
        @endif
    @endforeach

    <button
        class="admin-bottom-nav-link"
        type="button"
        data-bs-toggle="offcanvas"
        data-bs-target="#adminSidebar"
        aria-controls="adminSidebar"
        aria-label="Open menu"
    >
        <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
        <span>More</span>
    </button>
</nav>
