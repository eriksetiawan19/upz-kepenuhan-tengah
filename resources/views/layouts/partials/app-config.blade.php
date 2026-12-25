{{-- Konfigurasi & teks untuk JS (dibaca base-ajax.js: __('kunci') → lang/id/js.php). --}}
@php
    $appConfig = [
        // Tujuan bila session habis (401): halaman login (sama untuk pengurus & petugas masjid).
        'loginUrl' => route('login'),
        'locale' => app()->getLocale(),
    ];
@endphp
<script>
    window.APP_CONFIG = @json($appConfig);
    window.APP_LANG = @json(trans('js'));
</script>
