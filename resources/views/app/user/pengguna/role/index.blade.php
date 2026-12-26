<x-app-layout :web="$web">
    <div class="card">
        <div class="card-body">
            <div class="mb-4">
                @can("$permission.create")
                    <button type="button" class="btn btn-primary btn-sm" id="btn_add"><i class="ph ph-plus"></i>Tambah Role</button>
                @endcan
                <button class="btn btn-light btn-sm" id="datatable_columns"><i class="ph ph-columns"></i>Kolom</button>
            </div>
            <div class="row g-3 align-items-center">
                <div class="col-lg-3">
                    <x-form-input type="search" id="datatable_search" icon="ph ph-magnifying-glass" size="sm" bare placeholder="Cari role..." />
                </div>
            </div>
        </div>
        <table class="table table-hover table-row-dashed card-table text-nowrap w-100" id="tabel_role">
            <thead>
                <tr>
                    <th style="width: 3rem">No</th>
                    <th>Nama Role</th>
                    <th>Jumlah User</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
        </table>
    </div>

    <x-modal-form modalId="modal_form" formId="form_data" title="Role">
        <x-form-input name="name" label="Nama Role" placeholder="mis. Bendahara" required />
    </x-modal-form>

    @push('css_plugin')
        <link rel="stylesheet" href="{{ asset('assets/plugins/custom/datatables/datatables.bundle.css') }}" />
    @endpush
    @push('js_plugin')
        <script src="{{ asset('assets/plugins/custom/datatables/datatables.bundle.js') }}"></script>
    @endpush
    @push('script')
        <script>
            initAjaxDataTable('#tabel_role', {
                ajax: {
                    url: '{{ route(FunctionHelper::routeDatatable($routePrefix)) }}'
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
                    name: 'name',
                    render: function(data, type, row) {
                        var html = '<span class="fw-semibold text-body-emphasis">' + escapeDatatableText(data) + '</span>';
                        return row.is_static ? html + ' ' + generateBadge('Sistem', 'gray') : html;
                    }
                }, {
                    data: 'users_count',
                    name: 'users_count',
                    searchable: false,
                    render: function(data) {
                        return generateBadge(data + ' user', 'primary');
                    }
                }, {
                    data: 'dropdown_item',
                    orderable: false,
                    searchable: false,
                    className: 'text-end',
                    render: function(data) {
                        return generateDropdown(data);
                    }
                }],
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
                },
                onSuccessProcess: function() {
                    reloadAjaxDataTable('#tabel_role');
                },
            });
        </script>
    @endpush
</x-app-layout>
