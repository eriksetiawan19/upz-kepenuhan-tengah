{{--
    Pemilih lokasi di peta (Leaflet): klik peta / geser penanda, atau ketik/tempel koordinat.
        <x-form-map :label="__('app.Location on map')" />
        <x-form-map latitude="lat" longitude="lng" :latitudeValue="$row->lat" :longitudeValue="$row->lng" />
    Yang terkirim: dua input (default name "latitude" & "longitude").
    id elemen peta = {id} (default "map"). Isi dari JS: setMapPickerValue('#map', data.latitude, data.longitude)
    Halaman wajib memuat plugin: @include('app.partials.map-assets')
--}}
@props([
    'id' => 'map',
    'latitude' => 'latitude',
    'longitude' => 'longitude',
    'latitudeValue' => null,
    'longitudeValue' => null,
    'label' => null,
    'required' => false,
    'help' => null,
])
<div class="app-map-picker">
    <x-form-group :id="$id" :for="false" :label="$label" :required="$required" :help="$help">
        <div id="{{ $id }}" class="app-map" data-app-map-picker data-latitude="#{{ $latitude }}" data-longitude="#{{ $longitude }}"
            data-lat="{{ ConstantsHelper::MAP_CENTER[0] }}" data-lng="{{ ConstantsHelper::MAP_CENTER[1] }}" data-zoom="{{ ConstantsHelper::MAP_ZOOM }}"></div>
    </x-form-group>
    <div class="row">
        <div class="col-sm-6">
            <x-form-input :name="$latitude" label="Latitude" :value="$latitudeValue" inputmode="text" placeholder="1.1350323" autocomplete="off" :required="$required" />
        </div>
        <div class="col-sm-6">
            <x-form-input :name="$longitude" label="Longitude" :value="$longitudeValue" inputmode="text" placeholder="100.5814855" autocomplete="off" :required="$required" />
        </div>
    </div>
    <button type="button" class="btn btn-light btn-sm mb-3" data-app-map-clear><i class="ph ph-map-pin-line"></i>{{ __('app.Clear location') }}</button>
</div>
