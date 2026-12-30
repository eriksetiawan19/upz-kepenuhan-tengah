@props(['web' => null])
@php
    $web = $web ?? (View::shared('web') ?? []);
    $title = $web['title'] ?? '';
    // Ikon judul: $web['icon'] bila diisi controller, selain itu ikon menu halaman ini.
    $titleIcon = $web['icon'] ?? MenuHelper::pageIcon($web['page'] ?? null);
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="light" @class(['app-teks-besar' => FunctionHelper::guard() === ConstantsHelper::GUARD_MASJID])>

<head>
    @include('layouts.partials.head', ['title' => $title])
</head>

<body data-app-page="{{ $web['page'] ?? '' }}">
    @include('layouts.partials.sidebar')

    <div class="app-wrapper" id="app_wrapper">
        {{-- Judul halaman tampil di top bar (header), tanpa breadcrumb. --}}
        @include('layouts.partials.header', ['title' => $title, 'titleIcon' => $titleIcon])

        <main class="app-content" id="app_content">
            @isset($actions)
                <div class="app-page-actions justify-content-end mb-3">{{ $actions }}</div>
            @endisset

            {{ $slot }}
        </main>

        @include('layouts.partials.footer')
    </div>

    <button type="button" class="app-scrolltop" data-app-scrolltop aria-label="Kembali ke atas">
        <i class="ph ph-arrow-up"></i>
    </button>

    @include('layouts.partials.blockui')

    @include('layouts.partials.app-config')
    <script>
        window.APP_MENU = @json(MenuHelper::appMenu());
    </script>
    <script src="{{ asset('assets/plugins/global/plugins.bundle.js') }}"></script>
    <script src="{{ asset('assets/js/scripts.bundle.js') }}"></script>
    <script src="{{ asset('assets/plugins/custom/sweetalert2/sweetalert2.bundle.js') }}"></script>
    @stack('js_plugin')
    <script src="{{ asset('assets/js/app.bundle.js') }}"></script>
    <script src="{{ FunctionHelper::appAsset('assets/app/js/base-ajax.js') }}"></script>
    @stack('script')
</body>

</html>
