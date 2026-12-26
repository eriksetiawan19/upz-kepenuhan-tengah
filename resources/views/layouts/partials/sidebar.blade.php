<aside class="app-sidebar" id="app_sidebar" data-app-sidebar aria-label="Navigasi utama">
    <div class="app-sidebar-logo">
        <a href="{{ FunctionHelper::isMasjidArea() ? route('masjid.dashboard.index') : route('dashboard.index') }}" class="app-logo">
            <span class="app-logo-mark"><i class="ph-fill ph-hand-coins"></i></span>
            <span class="app-logo-text">{{ config('app.name') }}</span>
        </a>
        <button type="button" class="app-sidebar-toggle" data-app-toggle="sidebar-minimize" aria-label="Perkecil sidebar">
            <i class="ph ph-caret-left"></i>
        </button>
    </div>

    <nav class="app-sidebar-menu app-scroll">
        {{-- Item menu dirender scripts.bundle.js dari window.APP_MENU (MenuHelper::appMenu) --}}
        <ul class="app-menu" data-app-menu></ul>
    </nav>
</aside>
