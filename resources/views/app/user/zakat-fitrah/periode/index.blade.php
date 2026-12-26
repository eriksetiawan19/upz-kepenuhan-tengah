@use('App\Models\Periode')
<x-app-layout :web="$web">
    <div class="card">
        <div class="card-body">
            <div class="mb-4">
                @can("$permission.create")
                    <button type="button" class="btn btn-primary btn-sm" id="btn_add"><i class="ph ph-plus"></i>Tambah Periode</button>
                @endcan
                <button class="btn btn-light btn-sm" id="datatable_columns">Kolom</button>
            </div>
            <div class="row g-3 align-items-center">
                <div class="col-lg-3">
                    <x-form-input type="search" id="datatable_search" icon="ph ph-magnifying-glass" size="sm" bare placeholder="Cari di sini..." />
                </div>
                <div class="col-sm-6 col-lg-3">
                    <x-form-select id="filter_status" :options="Periode::STATUSES" placeholder="Semua status" size="sm" bare />
                </div>
            </div>
        </div>
        <table class="table table-hover table-row-dashed card-table text-nowrap w-100" id="datatable">
            <thead>
                <tr>
                    <th style="width: 3rem">No</th>
                    <th>Periode</th>
                    <th>Buka Input</th>
                    <th>Tutup Input</th>
                    <th>Takaran Beras</th>
                    <th>Ketentuan Zakat</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
        </table>
    </div>

    <x-modal-form modalId="modal_form" formId="form_data" title="Periode" size="modal-xl modal-dialog-scrollable">
        <div class="row gx-5">
            <div class="col-xl-4">
                <div class="row">
                    <div class="col-md-6 col-xl-12">
                        <x-form-select2 name="tahun_hijriah" label="Tahun Hijriah" :options="$yearOptions" required />
                    </div>
                    <div class="col-md-6 col-xl-12">
                        <x-form-input-number name="takaran_beras" label="Takaran Beras per Jiwa" :decimals="2" append="kg" required />
                    </div>
                    <div class="col-md-6 col-xl-12">
                        <x-form-date name="tanggal_buka" label="Tanggal Buka Input" required />
                    </div>
                    <div class="col-md-6 col-xl-12">
                        <x-form-date name="tanggal_tutup" label="Tanggal Tutup Input" required />
                    </div>
                </div>
            </div>
            <div class="col-xl-8">
                <h6 class="mb-3">Ketentuan Zakat</h6>
                <x-form-group id="ketentuan">
                    <div id="ketentuan_rows"></div>
                    <button type="button" class="btn btn-light btn-sm" id="btn_add_ketentuan"><i class="ph ph-plus"></i>Tambah Ketentuan</button>
                </x-form-group>
            </div>
        </div>
    </x-modal-form>

    {{-- Satu ketentuan = satu baris (layar lg ke atas; label hanya di baris pertama, lihat .ketentuan-row di app.css).
         INDEX diganti nomor baris oleh addKetentuanRow(). --}}
    <template id="ketentuan_row_template">
        <div class="ketentuan-row">
            <input type="hidden" name="ketentuan[INDEX][id]" class="ketentuan-id">
            <div class="row gx-3">
                <div class="col-md-6 col-lg-4">
                    <x-form-input name="ketentuan[INDEX][name]" label="Nama" placeholder="Beras premium" maxlength="100" required />
                </div>
                <div class="col-md-6 col-lg-4">
                    <x-form-input-number name="ketentuan[INDEX][harga_per_kg]" label="Harga per Kg" prepend="Rp" help="Harga per jiwa: -" required />
                </div>
                <div class="col">
                    <x-form-input name="ketentuan[INDEX][description]" label="Keterangan" placeholder="Opsional" maxlength="255" />
                </div>
                <div class="col-auto">
                    {{-- Label kosong: tombol sejajar dengan input, bukan dengan label. --}}
                    <div class="form-label" aria-hidden="true">&nbsp;</div>
                    <button type="button" class="btn btn-icon btn-light text-danger remove-ketentuan" aria-label="Hapus ketentuan" title="Hapus ketentuan"><i class="ph ph-trash"></i></button>
                </div>
            </div>
        </div>
    </template>

    @push('css_plugin')
        <link rel="stylesheet" href="{{ asset('assets/plugins/custom/datatables/datatables.bundle.css') }}" />
    @endpush
    @push('js_plugin')
        <script src="{{ asset('assets/plugins/custom/datatables/datatables.bundle.js') }}"></script>
    @endpush
    @push('script')
        <script>
            var periodeStatuses = @json(Periode::STATUSES);
            var periodeStatusVariants = {
                draft: 'warning',
                open: 'success',
                closed: 'danger'
            };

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
                    // Cari & urut memakai tahun Hijriah; yang tampil nama periode.
                    data: 'tahun_hijriah',
                    className: 'fw-semibold',
                    render: function(data, type, row) {
                        return row.name;
                    }
                }, {
                    data: 'tanggal_buka',
                    searchable: false
                }, {
                    data: 'tanggal_tutup',
                    searchable: false
                }, {
                    data: 'takaran_beras',
                    searchable: false
                }, {
                    data: 'ketentuan_list',
                    orderable: false,
                    searchable: false
                }, {
                    data: 'status',
                    searchable: false,
                    render: function(data) {
                        return generateBadge(periodeStatuses[data] || data, periodeStatusVariants[data], true);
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

            function fillPeriodeForm(data) {
                $('#tahun_hijriah').val(data.tahun_hijriah).trigger('change');
                setInputNumeric('takaran_beras_display', data.takaran_beras);
                fillKetentuanRows(data.ketentuan);
            }

            var ketentuanIndex = 0;

            function addKetentuanRow(ketentuan) {
                var index = ketentuanIndex++;
                var $row = $($('#ketentuan_row_template').html().replace(/INDEX/g, index).trim());
                $('#ketentuan_rows').append($row);
                if (ketentuan) {
                    $row.find('.ketentuan-id').val(ketentuan.id || '');
                    $('#ketentuan_' + index + '_name').val(ketentuan.name);
                    $('#ketentuan_' + index + '_description').val(ketentuan.description);
                    setInputNumeric('ketentuan_' + index + '_harga_per_kg_display', ketentuan.harga_per_kg);
                }
                toggleRemoveKetentuan();
                return $row;
            }

            // Harga per jiwa = harga per kg x takaran beras. Hanya tampilan, rumusnya sama dengan Periode::pricePerPerson().
            function updatePricePerPerson() {
                var rice = Math.round(parseFloat($('#takaran_beras').val()) * 100);
                $('#ketentuan_rows .ketentuan-row').each(function() {
                    var $price = $(this).find('input[name$="[harga_per_kg]"]');
                    var total = Math.round(parseFloat($price.val()) * rice / 100);
                    $price.closest('.form-group').find('.form-text')
                        .toggleClass('ketentuan-total', total > 0)
                        .text(total > 0 ? 'Rp ' + total.toLocaleString('id-ID') + ' / jiwa' : 'Harga per jiwa: -');
                });
            }
            $('#form_data').on('input', '#takaran_beras, input[name$="[harga_per_kg]"]', updatePricePerPerson);

            // Minimal satu ketentuan: baris terakhir tidak bisa dihapus.
            function toggleRemoveKetentuan() {
                var $buttons = $('#ketentuan_rows .remove-ketentuan');
                $buttons.prop('disabled', $buttons.length === 1);
            }

            function fillKetentuanRows(ketentuan) {
                $('#ketentuan_rows').empty();
                ketentuanIndex = 0;
                (ketentuan && ketentuan.length ? ketentuan : [null]).forEach(function(ketentuan) {
                    addKetentuanRow(ketentuan);
                });
            }

            $('#btn_add_ketentuan').on('click', function() {
                addKetentuanRow().find('input[type="text"]').first().trigger('focus');
            });
            $('#ketentuan_rows').on('click', '.remove-ketentuan', function() {
                $(this).closest('.ketentuan-row').remove();
                toggleRemoveKetentuan();
            });

            function changePeriodeStatus(urlPattern, id, confirm) {
                ajaxPostData({
                    url: urlPattern.replace(':id', id),
                    method: 'PUT',
                    confirm: confirm,
                    onSuccess: function() {
                        reloadAjaxDataTable('#datatable');
                    }
                });
            }

            initSimpleModalCrud({
                btnAdd: '#btn_add',
                formModal: '#modal_form',
                formId: '#form_data',
                createUrl: '{{ route("$routePrefix.store") }}',
                showUrlPattern: '{{ route("$routePrefix.show", ':id') }}',
                updateUrlPattern: '{{ route("$routePrefix.update", ':id') }}',
                deleteUrlPattern: '{{ route("$routePrefix.destroy", ':id') }}',
                beforeCreateModalOpen: function() {
                    fillKetentuanRows([]);
                    // Tahun +1 dan salinan ketentuan zakat dari periode terakhir.
                    ajaxGetData({
                        url: '{{ route("$routePrefix.defaults") }}',
                        onSuccess: function(res) {
                            fillPeriodeForm(res.data);
                        }
                    });
                },
                beforeEditModalOpen: function(data) {
                    fillPeriodeForm(data);
                    setDateValue('#tanggal_buka', data.tanggal_buka);
                    setDateValue('#tanggal_tutup', data.tanggal_tutup);
                },
                onSuccessProcess: function() {
                    reloadAjaxDataTable('#datatable');
                },
                customActions: [{
                    selector: '.open-periode',
                    handler: function(el, id) {
                        changePeriodeStatus('{{ route("$routePrefix.open", ':id') }}', id, {
                            title: 'Buka periode?',
                            text: 'Hanya satu periode yang bisa dibuka pada satu waktu.',
                            confirmText: 'Ya, buka'
                        });
                    }
                }, {
                    selector: '.close-periode',
                    handler: function(el, id) {
                        changePeriodeStatus('{{ route("$routePrefix.close", ':id') }}', id, {
                            title: 'Tutup periode?',
                            text: 'Periode yang ditutup tidak bisa diedit, kecuali dibuka kembali.',
                            confirmText: 'Ya, tutup',
                            danger: true
                        });
                    }
                }],
            });
        </script>
    @endpush
</x-app-layout>
