{{-- Pilihan periode: halaman dimuat ulang dengan ?periode=. Dari controller: $periode, $periodeOptions. --}}
<div class="row g-3 mb-3">
    <div class="col-sm-6 col-lg-3">
        <x-form-select id="filter_periode" :options="$periodeOptions" :value="SecurityHelper::encode($periode->id, false)" :placeholder="false" aria-label="Periode" size="sm" bare />
    </div>
</div>
@push('script')
    <script>
        $('#filter_periode').on('change', function() {
            window.location.href = '{{ route("$routePrefix.index") }}?periode=' + encodeURIComponent($(this).val());
        });
    </script>
@endpush
