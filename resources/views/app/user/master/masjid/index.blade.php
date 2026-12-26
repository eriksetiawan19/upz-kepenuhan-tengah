<x-app-layout :web="$web">
    <div class="card">
        <div class="card-body">
            <div class="mb-4">
                @can("$permission.create")
                    <button type="button" class="btn btn-primary btn-sm" id="btn_add"><i class="ph ph-plus"></i>Tambah Masjid</button>
                @endcan
                <a href="{{ route("$routePrefix.map") }}" class="btn btn-light btn-sm"><i class="ph ph-map-trifold"></i>Peta Sebaran Masjid</a>
                <button class="btn btn-light btn-sm" id="datatable_columns"><i class="ph ph-columns"></i>Kolom</button>
            </div>
            <div class="row g-3 align-items-center">
                <div class="col-lg-3">
                    <x-form-input type="search" id="datatable_search" icon="ph ph-magnifying-glass" size="sm" bare placeholder="Cari di sini..." />
                </div>
                <div class="col-sm-6 col-lg-3">
                    <x-form-select id="filter_status" :options="ConstantsHelper::STATUS_ACTIVE" placeholder="Semua status" size="sm" bare />
                </div>
            </div>
        </div>
        <table class="table table-hover table-row-dashed card-table text-nowrap w-100" id="tabel_masjid">
            <thead>
                <tr>
                    <th style="width: 3rem">No</th>
                    <th>Masjid</th>
                    <th>Alamat</th>
                    <th>RT/RW</th>
                    <th>Ketua Takmir</th>
                    <th>No. HP</th>
                    <th>Jumlah Petugas</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
        </table>
    </div>

    <x-modal-form modalId="modal_form" formId="form_data" title="Masjid" size="modal-lg">
        <x-form-input name="name" label="Nama Masjid" required />
        <div class="row">
            <div class="col-md-8">
                <x-form-input name="alamat" label="Alamat" />
            </div>
            <div class="col-md-4">
                <x-form-input name="rt_rw" label="RT/RW" placeholder="001/002" />
            </div>
        </div>
        <x-form-input name="ketua_takmir" label="Ketua Takmir" />
        <x-form-phone name="phone" label="No. HP" />
        <x-form-map label="Lokasi di Peta" help="Opsional. Klik peta untuk menaruh penanda, atau tempel koordinat dari Google Maps." />
        <x-form-switch name="is_active" label="Masjid aktif" help="Petugas dari masjid nonaktif tidak bisa login" checked />
    </x-modal-form>

    @include('app.partials.map-assets')
    @push('css_plugin')
        <link rel="stylesheet" href="{{ asset('assets/plugins/custom/datatables/datatables.bundle.css') }}" />
    @endpush
    @push('js_plugin')
        <script src="{{ asset('assets/plugins/custom/datatables/datatables.bundle.js') }}"></script>
    @endpush
    @push('script')
        <script>
            initAjaxDataTable('#tabel_masjid', {
                ajax: {
                    url: '{{ route(FunctionHelper::routeDatatable($routePrefix)) }}',
                    data: function(d) {
                        d.status = $('#filter_status').val();
                    }
                },
                searchInput: '#datatable_search',
                columnToggle: true,
                columnToggleTarget: '#datatable_columns',
                columns: [{
                    data: 'DT_RowIndex',
                    orderable: false,
                    searchable: false,
                    className: 'text-muted'
                }, {
                    data: 'name',
                    className: 'fw-semibold'
                }, {
                    data: 'alamat',
                    defaultContent: '-'
                }, {
                    data: 'rt_rw',
                    defaultContent: '-'
                }, {
                    data: 'ketua_takmir',
                    defaultContent: '-'
                }, {
                    data: 'phone',
                    defaultContent: '-'
                }, {
                    data: 'petugas_count',
                    searchable: false
                }, {
                    data: 'is_active',
                    searchable: false,
                    render: function(data) {
                        return data ? generateBadge('Aktif', 'success', true) : generateBadge('Nonaktif', 'danger', true);
                    }
                }, {
                    data: 'dropdown_item',
                    orderable: false,
                    searchable: false,
                    className: 'text-end',
                    render: function(data) {
                        return data ? generateDropdown(data) : '';
                    }
                }],
            });

            $('#filter_status').on('change', function() {
                reloadAjaxDataTable('#tabel_masjid', true);
            });

            initSimpleModalCrud({
                btnAdd: '#btn_add',
                formModal: '#modal_form',
                formId: '#form_data',
                createUrl: '{{ route("$routePrefix.store") }}',
                showUrlPattern: '{{ route("$routePrefix.show", ':id') }}',
                updateUrlPattern: '{{ route("$routePrefix.update", ':id') }}',
                deleteUrlPattern: '{{ route("$routePrefix.destroy", ':id') }}',
                beforeEditModalOpen: function(data) {
                    $('#name').val(data.name);
                    $('#alamat').val(data.alamat);
                    $('#rt_rw').val(data.rt_rw);
                    setMapPickerValue('#map', data.latitude, data.longitude);
                    $('#ketua_takmir').val(data.ketua_takmir);
                    setPhoneValue('#phone', data.phone);
                    $('#is_active').prop('checked', !!data.is_active);
                },
                onSuccessProcess: function() {
                    reloadAjaxDataTable('#tabel_masjid');
                },
            });
        </script>
    @endpush
</x-app-layout>
