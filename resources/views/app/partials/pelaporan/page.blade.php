{{--
    Halaman laporan zakat, dipakai pengurus (/u/pelaporan) dan petugas masjid (/m/pelaporan).
    $pengurus       → true: kolom & filter masjid, verifikasi, input atas nama masjid
    $datatableRoute → nama route datatable
    Dari controller: $periode (yang sedang dibuka, atau null), $periodeOptions, $filterPeriode.
--}}
@use('App\Models\Pelaporan')
@php
    $canCreate = $periode && (!$pengurus || auth()->user()->can("$permission.create"));
// Kartu ringkasan: [kunci nilai, judul, [keterangan => kunci]]; kunci = isi `ringkasan` dari datatable.
    $ringkasan = [
        ['fitrah', 'Zakat Fitrah', ['' => 'jiwa']],
        ['mal', 'Zakat Mal', ['' => 'orang']],
        ['total', 'Total Nilai', ['Uang tunai' => 'uang_tunai', 'Beras' => 'beras', 'Padi' => 'padi']],
        ['terverifikasi', 'Sudah Diverifikasi', ['' => 'pelaporan']],
    ];
@endphp
@if (session('error'))
    <div class="alert app-soft-danger mb-3">{{ session('error') }}</div>
@endif
@if ($periode)
    <div class="alert app-soft-success mb-3">
        <strong>{{ $periode->name }}</strong> sedang dibuka sampai {{ FunctionHelper::dateFormatter($periode->tanggal_tutup) }}.
    </div>
@else
    <div class="alert app-soft-warning mb-3">Belum ada periode yang dibuka, laporan belum bisa diisi.</div>
@endif

<div class="row g-3 mb-3">
    @foreach ($ringkasan as [$key, $label, $rincian])
        <div class="col-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body p-3">
                    <div class="text-muted small">{{ $label }}</div>
                    <div class="fw-semibold fs-5" id="ringkasan_{{ $key }}">-</div>
                    @foreach ($rincian as $teks => $kunci)
                        <div class="text-muted small">{{ $teks }} <span id="ringkasan_{{ $kunci }}"></span></div>
                    @endforeach
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="card">
    <div class="card-body">
        <div class="mb-4">
            @if ($canCreate)
                <a href="{{ route("$routePrefix.create") }}" class="btn btn-primary btn-sm"><i class="ph ph-plus"></i>Tambah Laporan</a>
            @endif
            <button class="btn btn-light btn-sm" id="datatable_columns"><i class="ph ph-columns"></i>Kolom</button>
        </div>
        <div class="row g-3 align-items-center">
            @if ($pengurus)
                <div class="col-lg-3">
                    <x-form-input type="search" id="datatable_search" icon="ph ph-magnifying-glass" size="sm" bare placeholder="Cari masjid..." />
                </div>
                <div class="col-sm-6 col-lg-3">
                    <x-form-select2-ajax id="filter_masjid" :url="route('select2.masjid')" placeholder="Semua masjid" size="sm" bare />
                </div>
            @endif
            <div class="col-sm-6 col-lg-3">
                <x-form-select id="filter_periode" :options="$periodeOptions" :value="$filterPeriode" placeholder="Semua periode" size="sm" bare />
            </div>
            <div class="col-sm-6 col-lg-3">
                <x-form-select id="filter_status" :options="Pelaporan::STATUSES" placeholder="Semua status" size="sm" bare />
            </div>
        </div>
    </div>
    <table class="table table-hover table-row-dashed card-table text-nowrap w-100" id="tabel_pelaporan">
        <thead>
            <tr>
                <th style="width: 3rem">No</th>
                @if ($pengurus)
                    <th>Masjid</th>
                @endif
                <th>Tahap</th>
                <th>Tanggal</th>
                <th>Zakat Fitrah</th>
                <th>Zakat Mal</th>
                <th>Total Nilai</th>
                <th>Status</th>
                <th class="text-end">Aksi</th>
            </tr>
        </thead>
    </table>
</div>

<div class="modal fade" id="modal_detail" tabindex="-1" aria-labelledby="modal_detail_title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modal_detail_title">Detail Laporan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body" id="detail_content"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

@if ($pengurus)
    <x-modal-form modalId="modal_return" formId="form_return" title="Kembalikan Laporan" submitText="Kembalikan">
        <p class="text-muted">Laporan dikembalikan ke masjid untuk diperbaiki dan diajukan ulang.</p>
        <x-form-textarea name="catatan_verifikasi" label="Yang perlu diperbaiki" maxlength="500" required />
    </x-modal-form>
@endif

@push('css_plugin')
    <link rel="stylesheet" href="{{ asset('assets/plugins/custom/datatables/datatables.bundle.css') }}" />
@endpush
@push('js_plugin')
    <script src="{{ asset('assets/plugins/custom/datatables/datatables.bundle.js') }}"></script>
@endpush
@push('script')
    <script>
        var pelaporanStatuses = @json(Pelaporan::STATUSES);
        var pelaporanStatusVariants = {
            draft: 'gray',
            submitted: 'warning',
            verified: 'success',
            returned: 'danger'
        };

        // Nilai dengan keterangan kecil di bawahnya.
        function pelaporanCell(nilai, keterangan) {
            return nilai + '<div class="text-muted small fw-normal">' + keterangan + '</div>';
        }

        // Ringkasan mengikuti filter periode, masjid, dan status.
        $('#tabel_pelaporan').on('xhr.dt', function(e, settings, json) {
            $.each((json && json.ringkasan) || {}, function(key, value) {
                $('#ringkasan_' + key).text(value);
            });
        });

        initAjaxDataTable('#tabel_pelaporan', {
            ajax: {
                url: '{{ route($datatableRoute) }}',
                data: function(d) {
                    d.periode = $('#filter_periode').val();
                    d.status = $('#filter_status').val();
                    d.masjid = $('#filter_masjid').val() || '';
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
                },
                @if ($pengurus)
                    {
                        data: 'masjid_name',
                        orderable: false,
                        className: 'fw-semibold'
                    },
                @endif {
                    data: 'tahap',
                    searchable: false,
                    render: function(data) {
                        return 'Tahap ' + data;
                    }
                }, {
                    data: 'tanggal',
                    searchable: false
                }, {
                    data: 'fitrah_nilai',
                    orderable: false,
                    searchable: false,
                    render: function(data, type, row) {
                        return pelaporanCell(data, row.jiwa + ' jiwa');
                    }
                }, {
                    data: 'mal_nilai',
                    orderable: false,
                    searchable: false
                }, {
                    data: 'total',
                    orderable: false,
                    searchable: false,
                    className: 'fw-semibold',
                    render: function(data, type, row) {
                        return pelaporanCell(data, 'Tunai ' + row.uang_tunai);
                    }
                }, {
                    data: 'status',
                    searchable: false,
                    render: function(data) {
                        return generateBadge(pelaporanStatuses[data] || data, pelaporanStatusVariants[data], true);
                    }
                }, {
                    data: 'dropdown_item',
                    orderable: false,
                    searchable: false,
                    className: 'text-end',
                    render: function(data) {
                        return data ? generateDropdown(data) : '';
                    }
                }
            ],
        });

        $('#filter_periode, #filter_status, #filter_masjid').on('change', function() {
            reloadAjaxDataTable('#tabel_pelaporan', true);
        });

        function changePelaporanStatus(urlPattern, id, confirm) {
            ajaxPostData({
                url: urlPattern.replace(':id', id),
                method: 'PUT',
                confirm: confirm,
                onSuccess: function() {
                    reloadAjaxDataTable('#tabel_pelaporan');
                }
            });
        }

        initSimpleModalCrud({
            // Tambah & edit memakai halaman sendiri (form.blade.php).
            editSelector: null,
            deleteUrlPattern: '{{ route("$routePrefix.destroy", ':id') }}',
            onSuccessProcess: function() {
                reloadAjaxDataTable('#tabel_pelaporan');
            },
            customActions: [{
                    selector: '.detail-data',
                    handler: function(el, id) {
                        ajaxGetData({
                            url: '{{ route("$routePrefix.detail", ':id') }}'.replace(':id', id),
                            onSuccess: function(res) {
                                $('#detail_content').html(res.data.html);
                                $('#modal_detail').modal('show');
                            }
                        });
                    }
                },
                @if ($pengurus)
                    {
                        selector: '.verify-data',
                        handler: function(el, id) {
                            changePelaporanStatus('{{ route("$routePrefix.verify", ':id') }}', id, {
                                title: 'Verifikasi laporan?',
                                text: 'Pastikan uang dan barang yang diterima sesuai dengan rinciannya. Setelah ini laporan terkunci.',
                                confirmText: 'Ya, verifikasi'
                            });
                        }
                    }, {
                        selector: '.return-data',
                        handler: function(el, id) {
                            resetFormById('#form_return');
                            $('#modal_return').modal('show');
                            ajaxFormSubmit({
                                formId: 'form_return',
                                method: 'PUT',
                                url: '{{ route("$routePrefix.return", ':id') }}'.replace(':id', id),
                                onSuccess: function() {
                                    $('#modal_return').modal('hide');
                                    reloadAjaxDataTable('#tabel_pelaporan');
                                }
                            });
                        }
                    }
                @else
                    {
                        selector: '.submit-data',
                        handler: function(el, id) {
                            changePelaporanStatus('{{ route("$routePrefix.submit", ':id') }}', id, {
                                title: 'Ajukan laporan?',
                                text: 'Setelah diajukan, laporan tidak bisa diubah kecuali dikembalikan oleh UPZ.',
                                confirmText: 'Ya, ajukan'
                            });
                        }
                    }
                @endif
            ],
        });
    </script>
@endpush
