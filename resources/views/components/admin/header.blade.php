@props(['title' => 'Dashboard'])

<header {{ $attributes->merge(['class' => 'admin-header']) }}>
    <div class="admin-header-bar">
        <h1 class="admin-header-title">{{ $title }}</h1>

        <div class="admin-header-tools">
            <x-theme.toggle />

            <div class="dropdown">
                <button class="admin-user-toggle dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="admin-avatar" aria-hidden="true">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                    <span class="admin-user-name d-none d-sm-inline">{{ auth()->user()->name }}</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><span class="dropdown-item-text small text-secondary">{{ auth()->user()->role->label() }}</span></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <a class="dropdown-item" href="{{ route('admin.profile.edit') }}">
                            <i class="fa-solid fa-user me-2"></i>
                            Profile
                        </a>
                    </li>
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
    </div>
</header>
