@props(['title' => '', 'home' => null])
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="light">

<head>
    @include('layouts.partials.head', ['title' => $title])
</head>

<body>
    <div class="app-auth">
        <div class="app-auth-form">
            <a href="{{ $home ?? route('login') }}" class="app-logo">
                <span class="app-logo-mark"><i class="ph-fill ph-hand-coins"></i></span>
                <span class="app-logo-text">{{ config('app.name') }}</span>
            </a>

            <div class="app-auth-form-body">
                <div class="app-auth-card">
                    {{ $slot }}
                </div>
            </div>

            <div class="app-auth-footer">
                <span>{{ date('Y') }} &copy; {{ config('app.name') }}</span>
                <div class="dropup">
                    <button type="button" class="btn btn-sm btn-light" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Ganti tema">
                        <i data-app-theme-icon class="ph-duotone ph-sun"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><button type="button" class="dropdown-item" data-app-theme-mode-value="light"><i class="ph-duotone ph-sun"></i>Terang</button></li>
                        <li><button type="button" class="dropdown-item" data-app-theme-mode-value="dark"><i class="ph-duotone ph-moon-stars"></i>Gelap</button></li>
                        <li><button type="button" class="dropdown-item" data-app-theme-mode-value="system"><i class="ph-duotone ph-desktop"></i>Ikuti sistem</button></li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="app-auth-hero" aria-hidden="true">
            <div class="app-auth-hero-inner">
                <span class="app-logo">
                    <span class="app-logo-mark"><i class="ph-fill ph-hand-coins"></i></span>
                    <span class="app-logo-text">{{ config('app.name') }}</span>
                </span>

                <div>
                    <h2>Rekap penerimaan zakat, rapi dan transparan.</h2>
                    <p class="mb-4">Masjid melaporkan penerimaan zakat, UPZ memantau dan menyusun rekap kelurahan di satu tempat.</p>
                    <div class="app-auth-features">
                        <div class="app-auth-feature">
                            <i class="ph-duotone ph-mosque"></i>
                            <span><strong>Input dari setiap masjid</strong><small>Setiap masjid melaporkan rekapnya sendiri</small></span>
                        </div>
                        <div class="app-auth-feature">
                            <i class="ph-duotone ph-chart-bar"></i>
                            <span><strong>Rekap kelurahan otomatis</strong><small>Total terhitung tanpa rekap ulang manual</small></span>
                        </div>
                    </div>
                </div>

                <small class="opacity-75">Unit Pengumpul Zakat Kelurahan Kepenuhan Tengah</small>
            </div>
        </div>
    </div>

    @include('layouts.partials.blockui')

    @include('layouts.partials.app-config')
    <script src="{{ asset('assets/plugins/global/plugins.bundle.js') }}"></script>
    <script src="{{ asset('assets/js/scripts.bundle.js') }}"></script>
    <script src="{{ asset('assets/plugins/custom/sweetalert2/sweetalert2.bundle.js') }}"></script>
    <script src="{{ asset('assets/js/app.bundle.js') }}"></script>
    <script src="{{ FunctionHelper::appAsset('assets/app/js/base-ajax.js') }}"></script>
    @stack('script')
</body>

</html>
