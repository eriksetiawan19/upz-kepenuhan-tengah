{{--
    Halaman laporan zakat, dipakai pengurus (/u/pelaporan) dan petugas masjid (/m/pelaporan).
    $pengurus       → true: kolom & filter masjid, verifikasi, input atas nama masjid
    $datatableRoute → nama route datatable
    Dari controller: $periode (yang dibuka halamannya, null bila belum ada), $tugas (hanya masjid).
--}}
@use('App\Models\Pelaporan')
@use('App\Models\Periode')
@php
    $statuses = $pengurus ? Pelaporan::STATUSES : Pelaporan::STATUSES_MASJID;
    $canCreate = $periode?->status === Periode::STATUS_OPEN && (!$pengurus || auth()->user()->can("$permission.create"));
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
@if (!$periode)
    <div class="alert app-soft-warning mb-3">Belum ada periode yang dibuka, laporan belum bisa diisi.</div>
@else
    @include('app.partials.periode.header', ['tab' => 'pelaporan'])
    @if ($periode->status !== Periode::STATUS_OPEN)
        <div class="alert app-soft-warning mb-3">{{ $periode->status === Periode::STATUS_CLOSED ? 'Periode ini sudah ditutup, laporan tidak bisa diisi atau diedit lagi.' : 'Periode ini belum dibuka, laporan belum bisa diisi.' }}</div>
    @endif
@if ($tugas['perluDiperbaiki'] ?? 0)
    <div class="alert app-soft-danger mb-3"><strong>{{ $tugas['perluDiperbaiki'] }} laporan perlu diperbaiki.</strong> Tekan tombol <strong>Perbaiki</strong> di tabel bawah untuk melihat catatan UPZ dan mengirim ulang.</div>
@endif
@if ($tugas['belumDikirim'] ?? 0)
    <div class="alert app-soft-warning mb-3"><strong>{{ $tugas['belumDikirim'] }} laporan belum dikirim.</strong> Tekan tombol <strong>Kirim ke UPZ</strong> di tabel bawah bila isinya sudah benar.</div>
@endif
@if ($tugas['isiPenerima'] ?? false)
    <div class="alert app-soft-warning mb-3">
        <strong>Jumlah penerima asnaf belum diisi.</strong> Isi di tab <a href="{{ route('masjid.pembagian.index', ['periode' => SecurityHelper::encode($periode->id, false)]) }}" class="fw-semibold text-reset text-decoration-underline">Asnaf</a> agar penerima di masjid ini ikut mendapat bagian.
    </div>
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
                <a href="{{ route("$routePrefix.create") }}" class="btn btn-primary {{ $pengurus ? 'btn-sm' : 'btn-lg' }}"><i class="ph ph-plus"></i>Tambah Laporan</a>
            @endif
            @if ($pengurus)
                <button class="btn btn-light btn-sm" id="datatable_columns"><i class="ph ph-columns"></i>Kolom</button>
            @endif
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
                <x-form-select id="filter_status" :options="$statuses" placeholder="Semua status" size="sm" bare />
            </div>
        </div>
    </div>
    <table class="table table-hover table-row-dashed card-table text-nowrap w-100" id="tabel_pelaporan">
        <thead>
            <tr>
                @if ($pengurus)
                    <th style="width: 3rem">No</th>
                    <th>Masjid</th>
                @endif
                <th>{{ $pengurus ? 'Tahap' : 'Laporan' }}</th>
                @if ($pengurus)
                    <th>Tanggal</th>
                @endif
                <th>Zakat Fitrah</th>
                <th>Zakat Mal</th>
                <th>Total Nilai</th>
                @if ($pengurus)
                    <th>Status</th>
                @endif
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
        var pelaporanStatuses = @json($statuses);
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

        function pelaporanStatus(status) {
            return generateBadge(pelaporanStatuses[status] || status, pelaporanStatusVariants[status], true);
        }

        // Masjid: langkah berikutnya tampil sebagai tombol, tidak tersembunyi di menu titik tiga.
        function pelaporanTombol(row) {
            @if ($pengurus)
                return '';
            @else
                var $menu = $('<div>').html(row.dropdown_item);
                if (!$menu.find('.submit-data').length) return '';
                if (row.status === 'returned') {
                    return '<br><a class="btn btn-primary btn-sm mt-2" href="' + $menu.find('a[href$="/edit"]').attr('href') + '"><i class="ph ph-pencil-simple"></i>Perbaiki</a>';
                }
                return '<br><button type="button" class="btn btn-primary btn-sm mt-2 submit-data" data-id="' + row.id + '"><i class="ph ph-paper-plane-tilt"></i>Kirim ke UPZ</button>';
            @endif
        }

        // Ringkasan mengikuti filter masjid dan status.
        $('#tabel_pelaporan').on('xhr.dt', function(e, settings, json) {
            $.each((json && json.ringkasan) || {}, function(key, value) {
                $('#ringkasan_' + key).text(value);
            });
        });

        initAjaxDataTable('#tabel_pelaporan', {
            ajax: {
                url: '{{ route($datatableRoute) }}',
                data: function(d) {
                    d.periode = '{{ SecurityHelper::encode($periode->id, false) }}';
                    d.status = $('#filter_status').val();
                    d.masjid = $('#filter_masjid').val() || '';
                }
            },
            searchInput: '#datatable_search',
            columnToggle: {{ $pengurus ? 'true' : 'false' }},
            columnToggleTarget: '#datatable_columns',
            columns: [
                @if ($pengurus)
                    {
                        data: 'DT_RowIndex',
                        orderable: false,
                        searchable: false,
                        className: 'text-muted'
                    }, {
                        data: 'masjid_name',
                        orderable: false,
                        className: 'fw-semibold'
                    },
                @endif {
                    data: 'tahap',
                    searchable: false,
                    responsivePriority: 1,
                    render: function(data, type, row) {
                        @if ($pengurus)
                            return 'Tahap ' + data;
                        @else
                            // Tanggal, status, dan tombolnya digabung di sini agar tetap terlihat di layar HP.
                            return '<div class="d-inline-block align-middle"><div class="fw-semibold">Tahap ' + data + '</div><div class="text-muted small">' + row.tanggal + '</div>' + pelaporanStatus(row.status) + pelaporanTombol(row) + '</div>';
                        @endif
                    }
                },
                @if ($pengurus)
                    {
                        data: 'tanggal',
                        searchable: false
                    },
                @endif {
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
                    responsivePriority: 3,
                    className: 'fw-semibold',
                    render: function(data, type, row) {
                        return pelaporanCell(data, 'Tunai ' + row.uang_tunai);
                    }
                },
                @if ($pengurus)
                    {
                        data: 'status',
                        searchable: false,
                        render: pelaporanStatus
                    },
                @endif {
                    data: 'dropdown_item',
                    orderable: false,
                    searchable: false,
                    responsivePriority: 2,
                    className: 'text-end',
                    render: function(data) {
                        return data ? generateDropdown(data) : '';
                    }
                }
            ],
        });

        $('#filter_status, #filter_masjid').on('change', function() {
            reloadAjaxDataTable('#tabel_pelaporan', true);
        });

        // Masjid memuat ulang halaman agar pengingat di atas tabel ikut berubah.
        function reloadPelaporan() {
            @if ($pengurus)
                reloadAjaxDataTable('#tabel_pelaporan');
            @else
                window.location.reload();
            @endif
        }

        function changePelaporanStatus(urlPattern, id, confirm) {
            ajaxPostData({
                url: urlPattern.replace(':id', id),
                method: 'PUT',
                confirm: confirm,
                onSuccess: function() {
                    reloadPelaporan();
                }
            });
        }

        initSimpleModalCrud({
            // Tambah & edit memakai halaman sendiri (form.blade.php).
            editSelector: null,
            deleteUrlPattern: '{{ route("$routePrefix.destroy", ':id') }}',
            onSuccessProcess: function() {
                reloadPelaporan();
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
                                    reloadPelaporan();
                                }
                            });
                        }
                    }
                @else
                    {
                        selector: '.submit-data',
                        handler: function(el, id) {
                            changePelaporanStatus('{{ route("$routePrefix.submit", ':id') }}', id, {
                                title: 'Kirim laporan ke UPZ?',
                                text: 'Setelah dikirim, laporan tidak bisa diubah kecuali dikembalikan oleh UPZ.',
                                confirmText: 'Ya, kirim'
                            });
                        }
                    }
                @endif
            ],
        });
    </script>
@endpush
@endif
