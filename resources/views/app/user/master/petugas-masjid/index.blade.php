<x-app-layout :web="$web">
    <div class="card">
        <div class="card-body">
            <div class="mb-4">
                @can("$permission.create")
                    <button type="button" class="btn btn-primary btn-sm" id="btn_add"><i class="ph ph-plus"></i>Tambah Petugas</button>
                @endcan
                <button class="btn btn-light btn-sm" id="datatable_columns"><i class="ph ph-columns"></i>Kolom</button>
            </div>
            <div class="row g-3 align-items-center">
                <div class="col-lg-3">
                    <x-form-input type="search" id="datatable_search" icon="ph ph-magnifying-glass" size="sm" bare placeholder="Cari di sini..." />
                </div>
                <div class="col-sm-6 col-lg-3">
                    <x-form-select2-ajax id="filter_masjid" :url="route('select2.masjid')" :value="$filterMasjid" placeholder="Semua masjid" size="sm" bare />
                </div>
                <div class="col-sm-6 col-lg-3">
                    <x-form-select id="filter_status" :options="ConstantsHelper::STATUS_ACTIVE" placeholder="Semua status" size="sm" bare />
                </div>
            </div>
        </div>
        <table class="table table-hover table-row-dashed card-table text-nowrap w-100" id="tabel_petugas_masjid">
            <thead>
                <tr>
                    <th style="width: 3rem">No</th>
                    <th>Petugas Masjid</th>
                    <th>Username</th>
                    <th>Masjid</th>
                    <th>No. HP</th>
                    <th>Status</th>
                    <th>Login Terakhir</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
        </table>
    </div>

    <x-modal-form modalId="modal_form" formId="form_data" title="Petugas Masjid">
        <x-form-select2-ajax name="masjid_id" label="Masjid" :url="route('select2.masjid')" required />
        <x-form-input name="name" label="Nama Lengkap" required />
        <x-form-input name="username" label="Username" help="Huruf, angka, titik, - dan _" required />
        <x-form-phone name="phone" label="No. HP" />
        <x-form-input type="password" name="password" label="Password" :help="'Minimal ' . ConstantsHelper::PASSWORD_MIN . ' karakter'" autocomplete="new-password" required />
        <x-form-switch name="is_active" label="Petugas aktif" help="Petugas nonaktif tidak bisa login" checked />
    </x-modal-form>

    <x-modal-form modalId="modal_reset" formId="form_reset" title="Reset Password" submitText="Reset Password">
        <p class="text-muted">Reset password untuk <strong id="reset_petugas_name"></strong>.</p>
        <x-form-input type="password" name="password" id="reset_password" label="Password Baru" autocomplete="new-password" required />
        <x-form-input type="password" name="password_confirmation" id="reset_password_confirmation" label="Konfirmasi Password Baru" autocomplete="new-password" required />
    </x-modal-form>

    @push('css_plugin')
        <link rel="stylesheet" href="{{ asset('assets/plugins/custom/datatables/datatables.bundle.css') }}" />
    @endpush
    @push('js_plugin')
        <script src="{{ asset('assets/plugins/custom/datatables/datatables.bundle.js') }}"></script>
    @endpush
    @push('script')
        <script>
            // Filter dari ?masjid=; dipakai sampai opsi select2 selesai dimuat (lalu diganti nilai #filter_masjid).
            var initialMasjid = @json($filterMasjid);

            initAjaxDataTable('#tabel_petugas_masjid', {
                ajax: {
                    url: '{{ route(FunctionHelper::routeDatatable($routePrefix)) }}',
                    data: function(d) {
                        d.masjid = $('#filter_masjid').val() || initialMasjid || '';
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
                    name: 'petugas_masjid.name',
                    render: function(data, type, row) {
                        return generateUserCell(data, '@' + row.username);
                    }
                }, {
                    // Disembunyikan (sudah tampil di kolom nama), tetap ada agar ikut tercari.
                    data: 'username',
                    name: 'petugas_masjid.username',
                    visible: false
                }, {
                    data: 'masjid_name',
                    name: 'masjid.name'
                }, {
                    data: 'phone',
                    name: 'petugas_masjid.phone',
                    defaultContent: '-'
                }, {
                    data: 'is_active',
                    name: 'petugas_masjid.is_active',
                    searchable: false,
                    render: function(data, type, row) {
                        if (data && !row.masjid_is_active) return generateBadge('Masjid nonaktif', 'warning', true);
                        return data ? generateBadge('Aktif', 'success', true) : generateBadge('Nonaktif', 'danger', true);
                    }
                }, {
                    data: 'last_login_at',
                    name: 'petugas_masjid.last_login_at',
                    searchable: false,
                    className: 'text-muted'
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

            $('#filter_masjid, #filter_status').on('change', function() {
                if (this.id === 'filter_masjid') initialMasjid = null;
                reloadAjaxDataTable('#tabel_petugas_masjid', true);
            });

            initSimpleModalCrud({
                btnAdd: '#btn_add',
                formModal: '#modal_form',
                formId: '#form_data',
                createUrl: '{{ route("$routePrefix.store") }}',
                showUrlPattern: '{{ route("$routePrefix.show", ':id') }}',
                updateUrlPattern: '{{ route("$routePrefix.update", ':id') }}',
                deleteUrlPattern: '{{ route("$routePrefix.destroy", ':id') }}',
                beforeCreateModalOpen: function() {
                    $(getFormGroupId('password')).show();
                    // Masjid yang sedang difilter langsung terpilih.
                    initSelect2Ajax('#masjid_id', {
                        selectedValue: $('#filter_masjid').val()
                    });
                },
                beforeEditModalOpen: function(data) {
                    $(getFormGroupId('password')).hide();
                    initSelect2Ajax('#masjid_id', {
                        selectedValue: data.masjid_id
                    });
                    $('#name').val(data.name);
                    $('#username').val(data.username);
                    setPhoneValue('#phone', data.phone);
                    $('#is_active').prop('checked', !!data.is_active);
                },
                onSuccessProcess: function() {
                    reloadAjaxDataTable('#tabel_petugas_masjid');
                },
                customActions: [{
                    selector: '.reset-password',
                    handler: function(el, id) {
                        var row = $('#tabel_petugas_masjid').DataTable().row($(el).closest('tr')).data();
                        resetFormById('#form_reset');
                        // Nama dari datatable sudah di-escape server (mis. Nu&#039;man).
                        $('#reset_petugas_name').text(row ? $('<textarea>').html(row.name).text() : '');
                        $('#modal_reset').modal('show');
                        ajaxFormSubmit({
                            formId: 'form_reset',
                            method: 'PUT',
                            url: '{{ route("$routePrefix.reset_password", ':id') }}'.replace(':id', id),
                            onSuccess: function() {
                                $('#modal_reset').modal('hide');
                            }
                        });
                    }
                }],
            });
        </script>
    @endpush
</x-app-layout>
