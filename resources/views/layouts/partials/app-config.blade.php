{{-- Konfigurasi untuk JS (dibaca base-ajax.js). --}}
@php
    $appConfig = [
        // Tujuan bila session habis (401): halaman login (sama untuk pengurus & petugas masjid).
        'loginUrl' => route('login'),
    ];
@endphp
<script>
    window.APP_CONFIG = @json($appConfig);
</script>
