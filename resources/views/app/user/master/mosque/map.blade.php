<x-app-layout :web="$web">
    <div class="card">
        <div class="card-body">
            <div class="d-flex flex-wrap align-items-center gap-3 mb-4">
                <a href="{{ route("$routePrefix.index") }}" class="btn btn-light btn-sm"><i class="ph ph-arrow-left"></i>{{ __('app.Back') }}</a>
                <span class="text-muted fs-7">{{ __('app.:located of :total mosques have a location', ['located' => count($points), 'total' => $total]) }}</span>
            </div>
            <div id="mosque_map" class="app-map app-map-lg"
                data-lat="{{ ConstantsHelper::MAP_CENTER[0] }}" data-lng="{{ ConstantsHelper::MAP_CENTER[1] }}" data-zoom="{{ ConstantsHelper::MAP_ZOOM }}"></div>
        </div>
    </div>

    @include('app.partials.map-assets')
    @push('script')
        <script>
            initMosqueMap('#mosque_map', @json($points));
        </script>
    @endpush
</x-app-layout>
