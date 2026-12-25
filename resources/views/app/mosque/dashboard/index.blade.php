@php
    $details = [
        ['icon' => 'ph-map-pin', 'label' => 'Alamat', 'value' => $mosque->address],
        ['icon' => 'ph-house-line', 'label' => 'RT/RW', 'value' => $mosque->rt_rw],
        ['icon' => 'ph-user', 'label' => 'Ketua Takmir', 'value' => $mosque->chairman_name],
        ['icon' => 'ph-phone', 'label' => 'No. HP', 'value' => $mosque->phone],
        ['icon' => 'ph-identification-badge', 'label' => 'Jumlah Petugas', 'value' => $mosque->staff_count],
    ];
@endphp
<x-app-layout :web="$web">
    <p class="text-muted mb-3">Assalamu'alaikum, {{ $staff->name }}</p>
    <div class="row g-3 g-xl-4">
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <span class="app-avatar app-avatar-lg app-soft-primary"><i class="ph-duotone ph-mosque"></i></span>
                        <div>
                            <div class="text-muted fs-7">Profil Masjid</div>
                            <h2 class="h5 mb-0">{{ $mosque->name }}</h2>
                        </div>
                    </div>
                    @foreach ($details as $detail)
                        <div class="d-flex gap-3 py-2">
                            <i class="ph-duotone {{ $detail['icon'] }} fs-5 text-primary"></i>
                            <div>
                                <div class="text-muted fs-7">{{ $detail['label'] }}</div>
                                <div class="fw-semibold">{{ $detail['value'] ?: '-' }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-body p-4 d-flex flex-column">
                    <h2 class="h6 mb-3">Lokasi Masjid</h2>
                    @if ($point)
                        <div id="mosque_map" class="app-map flex-grow-1" style="min-height: 320px"
                            data-lat="{{ $point['latitude'] }}" data-lng="{{ $point['longitude'] }}" data-zoom="16"></div>
                    @else
                        <div class="text-center text-muted m-auto py-5">
                            <i class="ph-duotone ph-map-pin-line fs-1"></i>
                            <p class="mb-0 mt-2">Lokasi masjid belum diisi. Hubungi pengurus UPZ untuk menambahkannya.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if ($point)
        @include('app.partials.map-assets')
        @push('script')
            <script>
                initMosqueMap('#mosque_map', @json([$point]));
            </script>
        @endpush
    @endif
</x-app-layout>
