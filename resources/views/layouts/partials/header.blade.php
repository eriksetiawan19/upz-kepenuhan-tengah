@php
    // Pengurus (guard web) atau masjid (guard mosque), sesuai area halaman.
    $isMosque = FunctionHelper::isMosqueArea();
    $authUser = FunctionHelper::authUser();
    $initials = FunctionHelper::initials($authUser->name);
    $home = $isMosque ? route('mosque.dashboard.index') : route('dashboard.index');
    $profileUrl = $isMosque ? route('mosque.profile.index') : route('profile.index');
    $logoutUrl = $isMosque ? route('mosque.logout') : route('logout');
@endphp
<header class="app-header" id="app_header" data-app-header>
    <div class="app-header-start">
        <button type="button" class="app-header-btn d-lg-none" data-app-toggle="sidebar-drawer" aria-label="{{ __('app.Open menu') }}">
            <i class="ph ph-list"></i>
        </button>
        {{-- Logo header hanya muncul di layar kecil (template); disembunyikan bila ada judul halaman agar tidak penuh. --}}
        <a href="{{ $home }}" @class(['app-logo app-header-logo', 'd-none' => $title ?? null])>
            <span class="app-logo-mark"><i class="ph-fill ph-hand-coins"></i></span>
            <span class="app-logo-text">{{ config('app.name') }}</span>
        </a>
        @if ($title ?? null)
            <h1 class="app-header-title">
                @if ($titleIcon ?? null)
                    <span class="app-header-title-icon" aria-hidden="true"><i class="{{ $titleIcon }}"></i></span>
                @endif
                <span class="app-header-title-text">{{ $title }}</span>
            </h1>
        @endif
    </div>

    <div class="app-header-end">
        <div class="app-header-group">
            {{-- Theme mode --}}
            <div class="dropdown">
                <button type="button" class="app-header-btn" data-bs-toggle="dropdown" data-bs-offset="0,16" aria-expanded="false" aria-label="{{ __('app.Change theme') }}">
                    <i data-app-theme-icon class="ph-duotone ph-sun"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><button type="button" class="dropdown-item" data-app-theme-mode-value="light"><i class="ph-duotone ph-sun"></i>{{ __('app.Light') }}</button></li>
                    <li><button type="button" class="dropdown-item" data-app-theme-mode-value="dark"><i class="ph-duotone ph-moon-stars"></i>{{ __('app.Dark') }}</button></li>
                    <li><button type="button" class="dropdown-item" data-app-theme-mode-value="system"><i class="ph-duotone ph-desktop"></i>{{ __('app.System') }}</button></li>
                </ul>
            </div>
        </div>

        <span class="app-header-divider"></span>

        {{-- User --}}
        <div class="dropdown">
            <button type="button" class="app-user-toggle" data-bs-toggle="dropdown" data-bs-offset="0,13" aria-expanded="false" aria-label="{{ __('app.User menu') }}">
                <span class="app-avatar-wrap">
                    <span class="app-avatar">{{ $initials }}</span>
                    <span class="app-status-dot"></span>
                </span>
                <span class="app-user-toggle-text d-none d-md-block">
                    <strong>{{ $authUser->name }}</strong>
                    <small>{{ $authUser->roleNames() ?? '-' }}</small>
                </span>
                <i class="ph ph-caret-down app-user-toggle-caret d-none d-md-inline"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end" style="min-width: 240px">
                <li>
                    <div class="app-dropdown-header-user">
                        <span class="app-avatar-wrap">
                            <span class="app-avatar app-avatar-lg">{{ $initials }}</span>
                            <span class="app-status-dot"></span>
                        </span>
                        <span class="min-w-0">
                            <span class="d-block fw-semibold text-heading">{{ $authUser->name }}</span>
                            <span class="d-block fs-7 text-muted text-truncate">{{ $authUser->email ?? '@' . $authUser->username }}</span>
                        </span>
                    </div>
                </li>
                <li><hr class="dropdown-divider" /></li>
                <li><a class="dropdown-item" href="{{ $profileUrl }}"><i class="ph-duotone ph-user-circle"></i>{{ $isMosque ? __('app.Mosque Profile') : __('app.My Profile') }}</a></li>
                <li><hr class="dropdown-divider" /></li>
                <li>
                    <form method="POST" action="{{ $logoutUrl }}">
                        @csrf
                        <button type="submit" class="dropdown-item text-danger"><i class="ph-duotone ph-sign-out"></i>{{ __('app.Sign Out') }}</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>
