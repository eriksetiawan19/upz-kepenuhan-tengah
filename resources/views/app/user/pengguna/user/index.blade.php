<x-app-layout :web="$web">
    <div class="card">
        <div class="card-body">
            <div class="mb-4">
                @can("$permission.create")
                    <button type="button" class="btn btn-primary btn-sm" id="btn_add"><i class="ph ph-plus"></i>Tambah User</button>
                @endcan
                <button class="btn btn-light btn-sm" id="datatable_columns"><i class="ph ph-columns"></i>Kolom</button>
            </div>
            <div class="row g-3 align-items-center">
                <div class="col-lg-3">
                    <x-form-input type="search" id="datatable_search" icon="ph ph-magnifying-glass" size="sm" bare placeholder="Cari di sini..." />
                </div>
                <div class="col-sm-6 col-lg-3">
                    <x-form-select2-ajax id="filter_role" :url="route('select2.role')" placeholder="Semua role" size="sm" bare />
                </div>
                <div class="col-sm-6 col-lg-3">
                    <x-form-select id="filter_status" :options="ConstantsHelper::STATUS_ACTIVE" placeholder="Semua status" size="sm" bare />
                </div>
            </div>
        </div>
        <table class="table table-hover table-row-dashed card-table text-nowrap w-100" id="tabel_user">
            <thead>
                <tr>
                    <th style="width: 3rem">No</th>
                    <th>User</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Login Terakhir</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
        </table>
    </div>

    <x-modal-form modalId="modal_form" formId="form_data" title="User">
        <x-form-input name="name" label="Nama Lengkap" required />
        <div class="row">
            <div class="col-md-6">
                <x-form-input name="username" label="Username" help="Huruf, angka, titik, - dan _" required />
            </div>
            <div class="col-md-6">
                <x-form-input type="email" name="email" label="Email" />
            </div>
        </div>
        <x-form-select2-ajax name="roles[]" label="Role" :url="route('select2.role')" multiple required />
        <x-form-input type="password" name="password" label="Password" :help="'Minimal ' . ConstantsHelper::PASSWORD_MIN . ' karakter'" autocomplete="new-password" required />
        <x-form-switch name="is_active" label="User aktif" help="User nonaktif tidak bisa login" checked />
    </x-modal-form>

    <x-modal-form modalId="modal_reset" formId="form_reset" title="Reset Password" submitText="Reset Password">
        <p class="text-muted">Reset password untuk <strong id="reset_user_name"></strong>.</p>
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
            initAjaxDataTable('#tabel_user', {
                ajax: {
                    url: '{{ route(FunctionHelper::routeDatatable($routePrefix)) }}',
                    data: function(d) {
                        d.role = $('#filter_role').val() || '';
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
                    name: 'users.name',
                    render: function(data, type, row) {
                        return generateUserCell(data, row.email || '-', {
                            meta: row.is_self ? 'Anda' : null
                        });
                    }
                }, {
                    data: 'username',
                    name: 'users.username'
                }, {
                    data: 'email',
                    name: 'users.email',
                    visible: false
                }, {
                    data: 'role',
                    name: 'role',
                    orderable: false,
                    render: function(data, type, row) {
                        return row.roles_list.length ? row.roles_list.map(function(name) {
                            return generateBadge(name, 'primary');
                        }).join(' ') : '-';
                    }
                }, {
                    data: 'is_active',
                    name: 'users.is_active',
                    searchable: false,
                    render: function(data) {
                        return data ? generateBadge('Aktif', 'success', true) : generateBadge('Nonaktif', 'danger', true);
                    }
                }, {
                    data: 'last_login_at',
                    name: 'users.last_login_at',
                    searchable: false,
                    className: 'text-muted'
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

            $('#filter_role, #filter_status').on('change', function() {
                reloadAjaxDataTable('#tabel_user', true);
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
                    $('#email').val(data.email);
                    $('#is_active').prop('checked', !!data.is_active);
                    initSelect2Ajax('#roles', {
                        selectedValue: data.roles
                    });
                },
                onSuccessProcess: function() {
                    reloadAjaxDataTable('#tabel_user');
                },
                customActions: [{
                    selector: '.reset-password',
                    handler: function(el, id) {
                        var row = $('#tabel_user').DataTable().row($(el).closest('tr')).data();
                        resetFormById('#form_reset');
                        $('#reset_user_name').text(row ? row.name : '');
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
