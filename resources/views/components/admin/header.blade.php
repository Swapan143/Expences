@props(['title' => 'Dashboard'])

<header {{ $attributes->merge(['class' => 'admin-header border-bottom']) }}>
    <div class="d-flex align-items-center justify-content-between gap-3 px-3 px-lg-4 py-3">
        <div class="d-flex align-items-center gap-2">
            <button
                class="btn btn-outline-secondary d-lg-none"
                type="button"
                data-bs-toggle="offcanvas"
                data-bs-target="#adminSidebar"
                aria-controls="adminSidebar"
                aria-label="Open menu"
            >
                <i class="fa-solid fa-bars"></i>
            </button>
            <h1 class="h5 mb-0">{{ $title }}</h1>
        </div>

        <div class="dropdown">
            <button class="btn btn-light border dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <span class="admin-avatar" aria-hidden="true">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                <span class="d-none d-sm-inline text-start lh-sm">
                    <span class="d-block fw-semibold">{{ auth()->user()->name }}</span>
                    <span class="small text-secondary">{{ auth()->user()->role->label() }}</span>
                </span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><span class="dropdown-item-text small text-secondary">{{ auth()->user()->role->label() }}</span></li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button class="dropdown-item" type="submit">
                            <i class="fa-solid fa-right-from-bracket me-2"></i>
                            Log out
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>
