<x-app-layout :web="$web">
    <div class="card">
        <div class="card-body">
            <div class="mb-4">
                <button type="button" class="btn btn-primary btn-sm" id="btn_add"><i class="ph ph-plus"></i>Tambah Petugas</button>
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
        <table class="table table-hover table-row-dashed card-table text-nowrap w-100" id="tabel_petugas">
            <thead>
                <tr>
                    <th style="width: 3rem">No</th>
                    <th>Petugas Masjid</th>
                    <th>Username</th>
                    <th>No. HP</th>
                    <th>Status</th>
                    <th>Login Terakhir</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
        </table>
    </div>

    <x-modal-form modalId="modal_form" formId="form_data" title="Petugas Masjid">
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
            initAjaxDataTable('#tabel_petugas', {
                ajax: {
                    url: '{{ route("$routePrefix.datatable") }}',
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
                    render: function(data, type, row) {
                        return generateUserCell(data, '@' + row.username, {
                            meta: row.is_self ? 'Anda' : null
                        });
                    }
                }, {
                    // Disembunyikan (sudah tampil di kolom nama), tetap ada agar ikut tercari.
                    data: 'username',
                    visible: false
                }, {
                    data: 'phone',
                    defaultContent: '-'
                }, {
                    data: 'is_active',
                    searchable: false,
                    render: function(data) {
                        return data ? generateBadge('Aktif', 'success', true) : generateBadge('Nonaktif', 'danger', true);
                    }
                }, {
                    data: 'last_login_at',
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

            $('#filter_status').on('change', function() {
                reloadAjaxDataTable('#tabel_petugas', true);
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
                },
                beforeEditModalOpen: function(data) {
                    $(getFormGroupId('password')).hide();
                    $('#name').val(data.name);
                    $('#username').val(data.username);
                    setPhoneValue('#phone', data.phone);
                    $('#is_active').prop('checked', !!data.is_active);
                },
                onSuccessProcess: function() {
                    reloadAjaxDataTable('#tabel_petugas');
                },
                customActions: [{
                    selector: '.reset-password',
                    handler: function(el, id) {
                        var row = $('#tabel_petugas').DataTable().row($(el).closest('tr')).data();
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
