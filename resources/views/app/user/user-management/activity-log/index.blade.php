<x-app-layout :web="$web">
    <div class="card">
        <div class="card-body">
            <div class="mb-4">
                <button class="btn btn-light btn-sm" id="datatable_columns">{{ __('app.Columns') }}</button>
            </div>
            <div class="row g-3 align-items-center">
                <div class="col-lg-3">
                    <x-form-input type="search" id="datatable_search" icon="ph ph-magnifying-glass" size="sm" bare placeholder="{{ __('app.Search description...') }}" />
                </div>
                <div class="col-sm-4 col-lg-3">
                    <x-form-date id="filter_date" mode="range" :placeholder="__('app.Date range')" size="sm" bare />
                </div>
                <div class="col-sm-4 col-lg-3">
                    <x-form-select id="filter_action" :options="\App\Helpers\LogHelper::ACTIONS" :placeholder="__('app.All actions')" size="sm" bare />
                </div>
                @can("$permission.view_all")
                    <div class="col-sm-4 col-lg-3">
                        <x-form-select2-ajax id="filter_user" :url="route('select2.user')" :placeholder="__('app.All users')" size="sm" bare />
                    </div>
                @endcan
            </div>
        </div>
        <table class="table table-hover table-row-dashed card-table text-nowrap w-100" id="datatable">
            <thead>
                <tr>
                    <th style="width: 3rem">No</th>
                    <th>{{ __('app.Time') }}</th>
                    <th>{{ __('app.User') }}</th>
                    <th>{{ __('app.Action') }}</th>
                    <th>{{ __('app.Description') }}</th>
                    <th>{{ __('app.Device') }}</th>
                    <th>IP</th>
                    <th class="text-end">{{ __('app.Detail') }}</th>
                </tr>
            </thead>
        </table>
    </div>

    <div class="modal fade" id="modal_detail" tabindex="-1" aria-labelledby="modal_detail_title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modal_detail_title">{{ __('app.Activity Detail') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('app.Close') }}"></button>
                </div>
                <div class="modal-body">
                    <table class="table table-sm mb-3">
                        <tbody>
                            <tr><td class="text-muted" style="width: 9rem">{{ __('app.Time') }}</td><td id="detail_created_at"></td></tr>
                            <tr><td class="text-muted">{{ __('app.User') }}</td><td id="detail_user"></td></tr>
                            <tr><td class="text-muted">{{ __('app.Action') }}</td><td id="detail_action"></td></tr>
                            <tr><td class="text-muted">{{ __('app.Description') }}</td><td id="detail_description"></td></tr>
                            <tr><td class="text-muted">{{ __('app.Device') }}</td><td id="detail_device"></td></tr>
                            <tr><td class="text-muted">IP</td><td id="detail_ip"></td></tr>
                        </tbody>
                    </table>
                    <label class="form-label">Data</label>
                    <pre class="bg-body-tertiary rounded p-3 mb-0 fs-7" style="max-height: 360px; overflow: auto; white-space: pre-wrap; word-break: break-all;" id="detail_data"></pre>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('app.Close') }}</button>
                </div>
            </div>
        </div>
    </div>

    @push('css_plugin')
        <link rel="stylesheet" href="{{ asset('assets/plugins/custom/datatables/datatables.bundle.css') }}" />
    @endpush
    @push('js_plugin')
        <script src="{{ asset('assets/plugins/custom/datatables/datatables.bundle.js') }}"></script>
    @endpush
    @push('script')
        <script>
            var actionColors = {
                INSERT: 'success',
                UPDATE: 'warning',
                DELETE: 'danger',
                EXPORT: 'info',
                LOGIN: 'primary',
                LOGOUT: 'gray'
            };

            function dateRange() {
                var fp = document.getElementById('filter_date')._flatpickr;
                var dates = fp ? fp.selectedDates : [];
                var fmt = function(d) { return d ? fp.formatDate(d, 'Y-m-d') : ''; };
                return { start: fmt(dates[0]), end: fmt(dates[1] || dates[0]) };
            }

            initAjaxDataTable('#datatable', {
                ajax: {
                    url: '{{ route(FunctionHelper::routeDatatable($routePrefix)) }}',
                    data: function(d) {
                        var r = dateRange();
                        d.start_date = r.start;
                        d.end_date = r.end;
                        d.action = $('#filter_action').val();
                        d.user = $('#filter_user').val() || '';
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
                    data: 'created_at',
                    name: 'id',
                    searchable: false
                }, {
                    data: 'name',
                    orderable: false,
                    searchable: false,
                    render: function(data, type, row) {
                        return generateUserCell(data, row.subtitle);
                    }
                }, {
                    data: 'action',
                    name: 'action',
                    searchable: false,
                    render: function(data) {
                        return generateBadge(data, actionColors[data] || 'gray');
                    }
                }, {
                    data: 'description',
                    name: 'description',
                    className: 'text-wrap'
                }, {
                    data: 'device_info',
                    orderable: false,
                    searchable: false,
                    className: 'text-muted'
                }, {
                    data: 'ip',
                    name: 'ip',
                    orderable: false,
                    searchable: false,
                    className: 'text-muted'
                }, {
                    data: 'id',
                    orderable: false,
                    searchable: false,
                    className: 'text-end',
                    render: function() {
                        return '<button type="button" class="btn btn-icon btn-sm btn-light show-detail" aria-label="' + __('View detail') + '"><i class="ph ph-eye"></i></button>';
                    }
                }],
            });

            $('#filter_date, #filter_action, #filter_user').on('change', function() {
                reloadAjaxDataTable('#datatable', true);
            });

            $(document).on('click', '.show-detail', function() {
                var id = $(this).closest('tr').data('id');
                ajaxGetData({
                    url: '{{ route("$routePrefix.show", ':id') }}'.replace(':id', id),
                    onSuccess: function(res) {
                        var d = res.data;
                        $('#detail_created_at').text(d.created_at);
                        $('#detail_user').text(d.name + ' (' + d.subtitle + ')');
                        $('#detail_action').html(generateBadge(d.action, actionColors[d.action] || 'gray'));
                        $('#detail_description').text(d.description);
                        $('#detail_device').text(d.device);
                        $('#detail_ip').text(d.ip || '-');
                        $('#detail_data').text(d.data && Object.keys(d.data).length ? JSON.stringify(d.data, null, 2) : '-');
                        $('#modal_detail').modal('show');
                    }
                });
            });
        </script>
    @endpush
</x-app-layout>
