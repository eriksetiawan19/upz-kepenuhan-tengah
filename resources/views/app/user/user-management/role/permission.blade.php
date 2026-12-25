<x-app-layout :web="$web">
    <x-slot:actions>
        <a href="{{ route("$routePrefix.index") }}" class="btn btn-light btn-sm"><i class="ph ph-arrow-left"></i>{{ __('app.Back') }}</a>
    </x-slot:actions>

    <form id="form_permission">
        <div class="card mb-3">
            <div class="card-body d-flex flex-wrap align-items-center gap-3">
                <span class="app-avatar app-avatar-square app-soft-primary"><i class="ph-duotone ph-shield-check"></i></span>
                <div class="flex-grow-1">
                    <div class="fw-semibold text-heading">{{ __('app.Role :name', ['name' => $role->name]) }}</div>
                    <div class="text-muted fs-7">{!! __('app.:selected of :total permissions selected', ['selected' => '<span id="permission_count">0</span>', 'total' => $permissions->flatten()->count()]) !!}</div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-light btn-sm" id="btn_check_all"><i class="ph ph-check-square"></i>{{ __('app.Select all') }}</button>
                    <button type="button" class="btn btn-light btn-sm" id="btn_uncheck_all"><i class="ph ph-square"></i>{{ __('app.Clear') }}</button>
                    <button type="button" class="btn btn-light btn-sm" id="btn_toggle_collapse" data-state="expanded"><i class="ph ph-arrows-in-line-vertical"></i>{{ __('app.Collapse all') }}</button>
                </div>
            </div>
        </div>

        @foreach ($permissions as $groupName => $perms)
            @php $key = \Illuminate\Support\Str::slug($groupName); @endphp
            <div class="card app-permission-group mb-3" data-group="{{ $key }}">
                <div class="card-header" data-bs-toggle="collapse" data-bs-target="#group_{{ $key }}" aria-expanded="true">
                    <div class="d-flex align-items-center gap-2">
                        <i class="ph ph-caret-down app-collapse-icon"></i>
                        <h3 class="card-title mb-0">{{ __('permission.' . $groupName) }}</h3>
                    </div>
                    <div class="form-check mb-0" onclick="event.stopPropagation()">
                        <input class="form-check-input select-all" type="checkbox" id="select_all_{{ $key }}" data-group="{{ $key }}">
                        <label class="form-check-label" for="select_all_{{ $key }}">{{ __('app.Allow all') }}</label>
                    </div>
                </div>
                <div class="collapse show" id="group_{{ $key }}">
                    <div class="card-body">
                        <div class="row g-2">
                            @foreach ($perms as $perm)
                                <div class="col-md-6 col-xl-4">
                                    <label class="app-permission-item">
                                        <input class="form-check-input perm-checkbox" type="checkbox" name="permissions[]" value="{{ $perm->name }}" @checked(in_array($perm->name, $rolePermissions))>
                                        <span class="min-w-0">
                                            <span class="d-block fw-medium text-heading">{{ __('permission.' . $perm->description) }}</span>
                                            <code class="text-muted">{{ $perm->name }}</code>
                                        </span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        @endforeach

        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route("$routePrefix.index") }}" class="btn btn-light">{{ __('app.Cancel') }}</a>
            <button type="submit" class="btn btn-primary"><i class="ph ph-floppy-disk"></i>{{ __('app.Save Permissions') }}</button>
        </div>
    </form>

    @push('script')
        <script>
            function syncGroupState() {
                $('.app-permission-group').each(function() {
                    var $boxes = $(this).find('.perm-checkbox');
                    var checked = $boxes.filter(':checked').length;
                    $(this).find('.select-all')
                        .prop('checked', checked === $boxes.length)
                        .prop('indeterminate', checked > 0 && checked < $boxes.length);
                });
                $('#permission_count').text($('.perm-checkbox:checked').length);
            }

            $('.select-all').on('change', function() {
                $('.app-permission-group[data-group="' + $(this).data('group') + '"] .perm-checkbox').prop('checked', this.checked);
                syncGroupState();
            });
            $('.perm-checkbox').on('change', syncGroupState);
            $('#btn_check_all').on('click', function() {
                $('.perm-checkbox').prop('checked', true);
                syncGroupState();
            });
            $('#btn_uncheck_all').on('click', function() {
                $('.perm-checkbox').prop('checked', false);
                syncGroupState();
            });
            $('#btn_toggle_collapse').on('click', function() {
                var expanded = $(this).data('state') === 'expanded';
                $('.app-permission-group .collapse').collapse(expanded ? 'hide' : 'show');
                $(this).data('state', expanded ? 'collapsed' : 'expanded').html(expanded ?
                    '<i class="ph ph-arrows-out-line-vertical"></i>' + __('Expand all') :
                    '<i class="ph ph-arrows-in-line-vertical"></i>' + __('Collapse all'));
            });
            $('.app-permission-group .collapse').on('show.bs.collapse hide.bs.collapse', function(e) {
                $(this).prev('.card-header').toggleClass('collapsed', e.type === 'hide');
            });
            syncGroupState();

            ajaxFormSubmit({
                formId: 'form_permission',
                method: 'PUT',
                url: '{{ route("$routePrefix.store_permission", $encodedId) }}',
                onSuccess: function() {
                    window.location.href = '{{ route("$routePrefix.index") }}';
                },
            });
        </script>
    @endpush
</x-app-layout>
