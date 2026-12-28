@php
    $user = auth()->user();
    $items = [
        ['label' => 'Dashboard', 'icon' => 'fa-solid fa-gauge-high', 'route' => 'admin.dashboard', 'active' => 'admin.dashboard', 'superAdminOnly' => false],
        ['label' => 'Expenses', 'icon' => 'fa-solid fa-receipt', 'route' => 'admin.expenses.index', 'active' => 'admin.expenses.*', 'superAdminOnly' => false],
        ['label' => 'Calendar', 'icon' => 'fa-solid fa-calendar-days', 'route' => 'admin.calendar.index', 'active' => 'admin.calendar.*', 'superAdminOnly' => false],
        ['label' => 'Chat', 'icon' => 'fa-solid fa-comment-dots', 'route' => 'admin.chat.index', 'active' => 'admin.chat.*', 'superAdminOnly' => false],
        ['label' => 'Discussions', 'icon' => 'fa-solid fa-comments', 'route' => 'admin.discussions.index', 'active' => 'admin.discussions.*', 'superAdminOnly' => false],
        ['label' => 'Categories', 'icon' => 'fa-solid fa-tags', 'route' => 'admin.categories.index', 'active' => 'admin.categories.*', 'superAdminOnly' => true],
        ['label' => 'Reports', 'icon' => 'fa-solid fa-chart-column', 'route' => 'admin.reports.index', 'active' => 'admin.reports.*', 'superAdminOnly' => false],
        ['label' => 'Users', 'icon' => 'fa-solid fa-user-gear', 'route' => 'admin.users.index', 'active' => 'admin.users.*', 'superAdminOnly' => true],
        ['label' => 'Activity', 'icon' => 'fa-solid fa-clipboard-list', 'route' => 'admin.activity.index', 'active' => 'admin.activity.*', 'superAdminOnly' => true],
        ['label' => 'Settings', 'icon' => 'fa-solid fa-gear', 'route' => 'admin.settings.index', 'active' => 'admin.settings.*', 'superAdminOnly' => true],
    ];
@endphp

<aside {{ $attributes->merge(['class' => 'admin-sidebar offcanvas-lg offcanvas-start']) }} tabindex="-1" id="adminSidebar" aria-label="Admin">
    <div class="offcanvas-header">
        <span class="offcanvas-title fw-semibold">Menu</span>
        <button class="btn-close btn-close-white" type="button" data-bs-dismiss="offcanvas" data-bs-target="#adminSidebar" aria-label="Close menu"></button>
    </div>

    <div class="offcanvas-body">
        <a class="admin-brand mb-2" href="{{ route('admin.dashboard') }}">
            <span class="admin-brand-mark" aria-hidden="true">
                <i class="fa-solid fa-wallet"></i>
            </span>
            <span>{{ config('app.name') }}</span>
        </a>

        <nav class="admin-nav">
            @foreach ($items as $item)
                @continue($item['superAdminOnly'] && ! $user->isSuperAdmin())

                @php
                    $available = Route::has($item['route']);
                    $isActive = $available && request()->routeIs($item['active']);
                @endphp

                @if ($available)
                    <a
                        href="{{ route($item['route']) }}"
                        @class(['admin-nav-link', 'active' => $isActive])
                        @if ($isActive) aria-current="page" @endif
                    >
                        <i class="{{ $item['icon'] }} fa-fw" aria-hidden="true"></i>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @else
                    <span class="admin-nav-link disabled">
                        <i class="{{ $item['icon'] }} fa-fw" aria-hidden="true"></i>
                        <span>{{ $item['label'] }}</span>
                    </span>
                @endif
            @endforeach
        </nav>
    </div>
</aside>
