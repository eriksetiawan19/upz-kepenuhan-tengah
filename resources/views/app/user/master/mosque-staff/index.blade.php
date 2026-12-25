<x-app-layout :web="$web">
    <div class="card">
        <div class="card-body">
            <div class="mb-4">
                @can("$permission.create")
                    <button type="button" class="btn btn-primary btn-sm" id="btn_add"><i class="ph ph-plus"></i>{{ __('app.Add Staff') }}</button>
                @endcan
                <button class="btn btn-light btn-sm" id="datatable_columns">{{ __('app.Columns') }}</button>
            </div>
            <div class="row g-3 align-items-center">
                <div class="col-lg-3">
                    <x-form-input type="search" id="datatable_search" icon="ph ph-magnifying-glass" size="sm" bare placeholder="{{ __('app.Search here...') }}" />
                </div>
                <div class="col-sm-6 col-lg-3">
                    <x-form-select2-ajax id="filter_mosque" :url="route('select2.mosque')" :value="$filterMosque" :placeholder="__('app.All mosques')" size="sm" bare />
                </div>
                <div class="col-sm-6 col-lg-3">
                    <x-form-select id="filter_status" :options="ConstantsHelper::statusActiveOptions()" :placeholder="__('app.All statuses')" size="sm" bare />
                </div>
            </div>
        </div>
        <table class="table table-hover table-row-dashed card-table text-nowrap w-100" id="datatable">
            <thead>
                <tr>
                    <th style="width: 3rem">No</th>
                    <th>{{ __('app.Mosque Staff') }}</th>
                    <th>Username</th>
                    <th>{{ __('app.Mosque') }}</th>
                    <th>{{ __('app.Phone') }}</th>
                    <th>Status</th>
                    <th>{{ __('app.Last Login') }}</th>
                    <th class="text-end">{{ __('app.Actions') }}</th>
                </tr>
            </thead>
        </table>
    </div>

    <x-modal-form modalId="modal_form" formId="form_data" :title="__('app.Mosque Staff')">
        <x-form-select2-ajax name="mosque_id" :label="__('app.Mosque')" :url="route('select2.mosque')" required />
        <x-form-input name="name" :label="__('app.Full Name')" required />
        <x-form-input name="username" label="Username" :help="__('app.Letters, numbers, dot, - and _')" required />
        <x-form-phone name="phone" :label="__('app.Phone')" />
        <x-form-input type="password" name="password" label="Password" :help="__('app.Minimum :count characters', ['count' => ConstantsHelper::PASSWORD_MIN])" autocomplete="new-password" required />
        <x-form-switch name="is_active" :label="__('app.Active staff')" :help="__('app.Inactive staff cannot sign in')" checked />
    </x-modal-form>

    <x-modal-form modalId="modal_reset" formId="form_reset" :title="__('app.Reset Password')" :submitText="__('app.Reset Password')">
        <p class="text-muted">{!! __('app.Reset password for :name.', ['name' => '<strong id="reset_staff_name"></strong>']) !!}</p>
        <x-form-input type="password" name="password" id="reset_password" :label="__('app.New Password')" autocomplete="new-password" required />
        <x-form-input type="password" name="password_confirmation" id="reset_password_confirmation" :label="__('app.Confirm New Password')" autocomplete="new-password" required />
    </x-modal-form>

    @push('css_plugin')
        <link rel="stylesheet" href="{{ asset('assets/plugins/custom/datatables/datatables.bundle.css') }}" />
    @endpush
    @push('js_plugin')
        <script src="{{ asset('assets/plugins/custom/datatables/datatables.bundle.js') }}"></script>
    @endpush
    @push('script')
        <script>
            // Filter dari ?mosque=; dipakai sampai opsi select2 selesai dimuat (lalu diganti nilai #filter_mosque).
            var initialMosque = @json($filterMosque);

            initAjaxDataTable('#datatable', {
                ajax: {
                    url: '{{ route(FunctionHelper::routeDatatable($routePrefix)) }}',
                    data: function(d) {
                        d.mosque = $('#filter_mosque').val() || initialMosque || '';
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
                    name: 'mosque_staff.name',
                    render: function(data, type, row) {
                        return generateUserCell(data, '@' + row.username);
                    }
                }, {
                    // Disembunyikan (sudah tampil di kolom nama), tetap ada agar ikut tercari.
                    data: 'username',
                    name: 'mosque_staff.username',
                    visible: false
                }, {
                    data: 'mosque_name',
                    name: 'mosques.name'
                }, {
                    data: 'phone',
                    name: 'mosque_staff.phone',
                    defaultContent: '-'
                }, {
                    data: 'is_active',
                    name: 'mosque_staff.is_active',
                    searchable: false,
                    render: function(data, type, row) {
                        if (data && !row.mosque_is_active) return generateBadge(__('Mosque inactive'), 'warning', true);
                        return data ? generateBadge(__('Active'), 'success', true) : generateBadge(__('Inactive'), 'danger', true);
                    }
                }, {
                    data: 'last_login_at',
                    name: 'mosque_staff.last_login_at',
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

            $('#filter_mosque, #filter_status').on('change', function() {
                if (this.id === 'filter_mosque') initialMosque = null;
                reloadAjaxDataTable('#datatable', true);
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
                    initSelect2Ajax('#mosque_id', {
                        selectedValue: $('#filter_mosque').val()
                    });
                },
                beforeEditModalOpen: function(data) {
                    $(getFormGroupId('password')).hide();
                    initSelect2Ajax('#mosque_id', {
                        selectedValue: data.mosque_id
                    });
                    $('#name').val(data.name);
                    $('#username').val(data.username);
                    setPhoneValue('#phone', data.phone);
                    $('#is_active').prop('checked', !!data.is_active);
                },
                onSuccessProcess: function() {
                    reloadAjaxDataTable('#datatable');
                },
                customActions: [{
                    selector: '.reset-password',
                    handler: function(el, id) {
                        var row = $('#datatable').DataTable().row($(el).closest('tr')).data();
                        resetFormById('#form_reset');
                        // Nama dari datatable sudah di-escape server (mis. Nu&#039;man).
                        $('#reset_staff_name').text(row ? $('<textarea>').html(row.name).text() : '');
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
