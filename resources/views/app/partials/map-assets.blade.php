{{-- Plugin peta Leaflet (lokal) + map.js, untuk halaman yang memakai x-form-map atau initMasjidMap. --}}
@push('css_plugin')
    <link rel="stylesheet" href="{{ asset('assets/app/plugins/leaflet/leaflet.css') }}" />
@endpush
@push('js_plugin')
    <script src="{{ asset('assets/app/plugins/leaflet/leaflet.js') }}"></script>
    <script src="{{ FunctionHelper::appAsset('assets/app/js/map.js') }}"></script>
@endpush
