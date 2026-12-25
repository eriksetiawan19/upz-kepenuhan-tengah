<x-app-layout :web="$web">
    <div class="card">
        <div class="card-body">
            <div class="mb-4">
                @can("$permission.create")
                    <button type="button" class="btn btn-primary btn-sm" id="btn_add"><i class="ph ph-plus"></i>{{ __('app.Add Mosque') }}</button>
                @endcan
                <a href="{{ route("$routePrefix.map") }}" class="btn btn-light btn-sm"><i class="ph ph-map-trifold"></i>{{ __('app.Mosque Map') }}</a>
                <button class="btn btn-light btn-sm" id="datatable_columns">{{ __('app.Columns') }}</button>
            </div>
            <div class="row g-3 align-items-center">
                <div class="col-lg-3">
                    <x-form-input type="search" id="datatable_search" icon="ph ph-magnifying-glass" size="sm" bare placeholder="{{ __('app.Search here...') }}" />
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
                    <th>{{ __('app.Mosque') }}</th>
                    <th>{{ __('app.Address') }}</th>
                    <th>RT/RW</th>
                    <th>{{ __('app.Mosque Chairman') }}</th>
                    <th>{{ __('app.Phone') }}</th>
                    <th>{{ __('app.Staff Count') }}</th>
                    <th>Status</th>
                    <th class="text-end">{{ __('app.Actions') }}</th>
                </tr>
            </thead>
        </table>
    </div>

    <x-modal-form modalId="modal_form" formId="form_data" :title="__('app.Mosque')" size="modal-lg">
        <x-form-input name="name" :label="__('app.Mosque Name')" required />
        <div class="row">
            <div class="col-md-8">
                <x-form-input name="address" :label="__('app.Address')" />
            </div>
            <div class="col-md-4">
                <x-form-input name="rt_rw" label="RT/RW" placeholder="001/002" />
            </div>
        </div>
        <x-form-input name="chairman_name" :label="__('app.Mosque Chairman')" />
        <x-form-phone name="phone" :label="__('app.Phone')" />
        <x-form-map :label="__('app.Location on map')" :help="__('app.Optional. Click the map to place the marker, or paste coordinates from Google Maps.')" />
        <x-form-switch name="is_active" :label="__('app.Active mosque')" :help="__('app.Staff of inactive mosques cannot sign in')" checked />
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
            initAjaxDataTable('#datatable', {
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
                    data: 'address',
                    defaultContent: '-'
                }, {
                    data: 'rt_rw',
                    defaultContent: '-'
                }, {
                    data: 'chairman_name',
                    defaultContent: '-'
                }, {
                    data: 'phone',
                    defaultContent: '-'
                }, {
                    data: 'staff_count',
                    searchable: false
                }, {
                    data: 'is_active',
                    searchable: false,
                    render: function(data) {
                        return data ? generateBadge(__('Active'), 'success', true) : generateBadge(__('Inactive'), 'danger', true);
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
                beforeEditModalOpen: function(data) {
                    $('#name').val(data.name);
                    $('#address').val(data.address);
                    $('#rt_rw').val(data.rt_rw);
                    setMapPickerValue('#map', data.latitude, data.longitude);
                    $('#chairman_name').val(data.chairman_name);
                    setPhoneValue('#phone', data.phone);
                    $('#is_active').prop('checked', !!data.is_active);
                },
                onSuccessProcess: function() {
                    reloadAjaxDataTable('#datatable');
                },
            });
        </script>
    @endpush
</x-app-layout>
