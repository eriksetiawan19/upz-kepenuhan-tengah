{{-- Dari PembagianService::pageData(): $periode (null bila belum ada), $hasil (lihat calculate()). --}}
<x-app-layout :web="$web">
    @if (!$periode)
        <div class="alert app-soft-warning">Belum ada periode. Buat periode dulu di menu Periode.</div>
    @else
        @php
            $rupiah = fn($nilai) => FunctionHelper::moneyFormatter($nilai);
            $angka = fn($nilai) => FunctionHelper::numberFormatter($nilai);
            $ditetapkan = $periode->pembagian_ditetapkan_at;
            $canEdit = !$ditetapkan && auth()->user()->can("$permission.edit");
            $canFinalize = auth()->user()->can("$permission.finalize");
            $periodeId = SecurityHelper::encode($periode->id);
            $belumIsi = $hasil['masjid']->filter(fn($row) => !$ditetapkan && !$row['jumlah']->sum())->pluck('name');
            $asnafForm = $hasil['asnaf']->map(
                fn($row) => ['id' => SecurityHelper::encode($row['id'])] + Arr::only($row, ['name', 'persen_fitrah', 'persen_mal', 'persen_voucher']),
            );
        @endphp
        @include('app.partials.periode.header', ['tab' => 'pembagian'])

        @if ($ditetapkan)
            <div class="alert app-soft-success mb-3">Pembagian <strong>sudah ditetapkan</strong> pada {{ FunctionHelper::dateTimeFormatter($ditetapkan) }} dan bisa dilihat masjid.</div>
        @else
            <div class="alert app-soft-info mb-3">
                Angka di halaman ini <strong>masih sementara</strong>, dihitung dari laporan yang sudah diverifikasi. Masjid baru melihat hasilnya setelah pembagian ditetapkan.
                @if ($hasil['menunggu'])
                    <div class="mt-1"><strong>{{ $hasil['menunggu'] }} laporan</strong> masih menunggu verifikasi.</div>
                @endif
            </div>
            @if ($belumIsi->isNotEmpty())
                <div class="alert app-soft-warning mb-3">
                    <strong>{{ $belumIsi->count() }} masjid belum mengisi jumlah penerima:</strong> {{ $belumIsi->join(', ') }}.
                    <div class="mt-1">Bila pembagian ditetapkan sekarang, penerima di masjid tersebut tidak mendapat bagian.</div>
                </div>
            @endif
        @endif

        <div class="row g-3 mb-3">
            @foreach ([
                ['Total Zakat', $hasil['total'], 'Fitrah ' . $rupiah($hasil['fitrah']) . ' · Mal ' . $rupiah($hasil['mal'])],
                ['Disetor Masjid ke UPZ', $hasil['disetor'], 'Penerimaan dikurangi tunai yang dibayar masjid'],
                ['Voucher dari UPZ', $hasil['voucher'], 'Dibagikan UPZ ke penerima'],
                ['Sisa di UPZ', $hasil['sisa'], 'Belum dialokasikan ke asnaf'],
            ] as [$label, $nilai, $keterangan])
                <div class="col-6 col-xl-3">
                    <div class="card h-100">
                        <div class="card-body p-3">
                            <div class="text-muted small">{{ $label }}</div>
                            <div class="fw-semibold fs-5">{{ $rupiah($nilai) }}</div>
                            <div class="text-muted small">{{ $keterangan }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="card mb-3">
            <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-2">
                <h2 class="h5 mb-0">Jatah per Asnaf</h2>
                <div class="d-flex flex-wrap gap-2">
                    @if ($canEdit)
                        <button type="button" class="btn btn-light btn-sm" id="btn_asnaf"><i class="ph ph-percent"></i>Atur Persentase</button>
                    @endif
                    @if ($canFinalize && $ditetapkan)
                        <button type="button" class="btn btn-light btn-sm text-danger" id="btn_unfinalize"><i class="ph ph-lock-open"></i>Batalkan Penetapan</button>
                    @elseif ($canFinalize)
                        <button type="button" class="btn btn-primary btn-sm" id="btn_finalize"><i class="ph ph-check-circle"></i>Tetapkan Pembagian</button>
                    @endif
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-row-dashed card-table text-nowrap mb-0">
                    <thead>
                        <tr>
                            <th>Asnaf</th>
                            <th class="text-end">Dari Fitrah</th>
                            <th class="text-end">Dari Mal</th>
                            <th class="text-end">Dana</th>
                            <th class="text-end">Penerima</th>
                            <th class="text-end">Per Orang</th>
                            <th class="text-end">Tunai per Orang</th>
                            <th class="text-end">Voucher per Orang</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($hasil['asnaf'] as $row)
                            <tr>
                                <td class="fw-semibold">{{ $row['name'] }}</td>
                                <td class="text-end">{{ $angka($row['persen_fitrah']) }}%</td>
                                <td class="text-end">{{ $angka($row['persen_mal']) }}%</td>
                                <td class="text-end">{{ $rupiah($row['dana']) }}</td>
                                <td class="text-end">{{ $angka($row['jumlah']) }} orang</td>
                                <td class="text-end fw-semibold">{{ $row['jumlah'] ? $rupiah($row['per_orang']) : '-' }}</td>
                                <td class="text-end">{{ $row['tunai'] ? $rupiah($row['tunai']) : '-' }}</td>
                                <td class="text-end">{{ $row['voucher'] ? $rupiah($row['voucher']) : '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="fw-bold">
                            <td>Jumlah</td>
                            <td class="text-end">{{ $angka($hasil['asnaf']->sum('persen_fitrah')) }}%</td>
                            <td class="text-end">{{ $angka($hasil['asnaf']->sum('persen_mal')) }}%</td>
                            <td class="text-end">{{ $rupiah($hasil['asnaf']->sum('dana')) }}</td>
                            <td class="text-end">{{ $angka($hasil['asnaf']->sum('jumlah')) }} orang</td>
                            <td colspan="3"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h2 class="h5 mb-1">Rincian per Masjid</h2>
                <p class="text-muted small mb-0">Masjid membayar bagian tunai dari penerimaannya, lalu menyetor sisanya ke UPZ. Nilai minus berarti UPZ yang menambah dana ke masjid.</p>
            </div>
            <div class="table-responsive">
                <table class="table table-hover table-row-dashed card-table text-nowrap mb-0">
                    <thead>
                        <tr>
                            <th>Masjid</th>
                            @foreach ($hasil['asnaf'] as $row)
                                <th class="text-end">{{ $row['name'] }}</th>
                            @endforeach
                            <th class="text-end">Penerimaan</th>
                            <th class="text-end">Dibayar Tunai</th>
                            <th class="text-end">Disetor ke UPZ</th>
                            <th class="text-end">Voucher</th>
                            @if ($canEdit)
                                <th class="text-end">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($hasil['masjid'] as $row)
                            <tr>
                                <td class="fw-semibold">{{ $row['name'] }}</td>
                                @foreach ($row['jumlah'] as $jumlah)
                                    <td class="text-end">{{ $jumlah ? $angka($jumlah) : '-' }}</td>
                                @endforeach
                                <td class="text-end">{{ $rupiah($row['penerimaan']) }}</td>
                                <td class="text-end">{{ $rupiah($row['tunai']) }}</td>
                                <td @class(['text-end fw-semibold', 'text-danger' => $row['disetor'] < 0])>{{ $rupiah($row['disetor']) }}</td>
                                <td class="text-end">{{ $rupiah($row['voucher']) }}</td>
                                @if ($canEdit)
                                    <td class="text-end">
                                        <button type="button" class="btn btn-icon btn-light btn-sm btn-mustahik" title="Isi jumlah penerima" aria-label="Isi jumlah penerima {{ $row['name'] }}" data-name="{{ $row['name'] }}" data-jumlah="{{ $row['jumlah']->values()->toJson() }}"
                                            data-url="{{ route("$routePrefix.update_mustahik", [$periodeId, SecurityHelper::encode($row['id'])]) }}"><i class="ph ph-users"></i></button>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="fw-bold">
                            <td>Jumlah</td>
                            @foreach ($hasil['asnaf'] as $row)
                                <td class="text-end">{{ $angka($row['jumlah']) }}</td>
                            @endforeach
                            <td class="text-end">{{ $rupiah($hasil['total']) }}</td>
                            <td class="text-end">{{ $rupiah($hasil['masjid']->sum('tunai')) }}</td>
                            <td class="text-end">{{ $rupiah($hasil['disetor']) }}</td>
                            <td class="text-end">{{ $rupiah($hasil['voucher']) }}</td>
                            @if ($canEdit)
                                <td></td>
                            @endif
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        @if ($canEdit)
            <x-modal-form modalId="modal_asnaf" formId="form_asnaf" title="Atur Persentase Asnaf" size="modal-xl modal-dialog-scrollable">
                <p class="text-muted">Dana asnaf = persentase dari total zakat fitrah + persentase dari total zakat mal. Voucher diberikan UPZ, selebihnya dibayar tunai oleh masjid.</p>
                <x-form-group id="asnaf">
                    <div id="asnaf_rows"></div>
                    <button type="button" class="btn btn-light btn-sm" id="btn_add_asnaf"><i class="ph ph-plus"></i>Tambah Asnaf</button>
                </x-form-group>
                <div class="p-3 rounded app-soft-primary">
                    <div class="d-flex justify-content-between"><span>Total dari zakat fitrah</span><strong id="total_persen_fitrah"></strong></div>
                    <div class="d-flex justify-content-between"><span>Total dari zakat mal</span><strong id="total_persen_mal"></strong></div>
                </div>
            </x-modal-form>

            {{-- INDEX diganti nomor baris oleh addAsnafRow(). Gaya .ketentuan-row dipakai bersama form periode (app.css). --}}
            <template id="asnaf_row_template">
                <div class="ketentuan-row">
                    <input type="hidden" name="asnaf[INDEX][id]" class="asnaf-id">
                    <div class="row gx-3">
                        <div class="col-12 col-lg">
                            <x-form-input name="asnaf[INDEX][name]" label="Nama Asnaf" maxlength="100" required />
                        </div>
                        <div class="col-6 col-lg-2">
                            <x-form-input-number name="asnaf[INDEX][persen_fitrah]" label="Dari Fitrah" :decimals="2" append="%" placeholder="0" />
                        </div>
                        <div class="col-6 col-lg-2">
                            <x-form-input-number name="asnaf[INDEX][persen_mal]" label="Dari Mal" :decimals="2" append="%" placeholder="0" />
                        </div>
                        <div class="col col-lg-2">
                            <x-form-input-number name="asnaf[INDEX][persen_voucher]" label="Voucher" :decimals="2" append="%" placeholder="0" />
                        </div>
                        <div class="col-auto">
                            <div class="form-label" aria-hidden="true">&nbsp;</div>
                            <button type="button" class="btn btn-icon btn-light text-danger remove-asnaf" aria-label="Hapus asnaf" title="Hapus asnaf"><i class="ph ph-trash"></i></button>
                        </div>
                    </div>
                </div>
            </template>

            <x-modal-form modalId="modal_mustahik" formId="form_mustahik" title="Jumlah Penerima">
                @include('app.partials.pembagian.mustahik-fields', ['asnaf' => $hasil['asnaf'], 'jumlah' => null])
            </x-modal-form>
        @endif

        @push('script')
            <script>
                function reloadPembagian() {
                    window.location.reload();
                }

                @if ($canEdit)
                    var asnafIndex = 0;

                    function addAsnafRow(asnaf) {
                        var index = asnafIndex++;
                        var $row = $($('#asnaf_row_template').html().replace(/INDEX/g, index).trim());
                        $('#asnaf_rows').append($row);
                        if (asnaf) {
                            $row.find('.asnaf-id').val(asnaf.id);
                            $('#asnaf_' + index + '_name').val(asnaf.name);
                            ['persen_fitrah', 'persen_mal', 'persen_voucher'].forEach(function(field) {
                                // Koma desimal: titik dibaca input numeric sebagai pemisah ribuan.
                                setInputNumeric('asnaf_' + index + '_' + field + '_display', String(asnaf[field]).replace('.', ','));
                            });
                        }
                        updateAsnafRows();
                        return $row;
                    }

                    function updateAsnafRows() {
                        var $buttons = $('#asnaf_rows .remove-asnaf');
                        $buttons.prop('disabled', $buttons.length === 1);
                        ['persen_fitrah', 'persen_mal'].forEach(function(field) {
                            var total = 0;
                            $('#asnaf_rows input[name$="[' + field + ']"]').each(function() {
                                total += Math.round((parseFloat($(this).val()) || 0) * 100);
                            });
                            $('#total_' + field).text((total / 100).toLocaleString('id-ID') + '% dari 100%').toggleClass('text-danger', total > 10000);
                        });
                    }

                    $('#btn_asnaf').on('click', function() {
                        removeInvalidClass('#form_asnaf');
                        $('#asnaf_rows').empty();
                        asnafIndex = 0;
                        var daftar = @json($asnafForm);
                        (daftar.length ? daftar : [null]).forEach(addAsnafRow);
                        $('#modal_asnaf').modal('show');
                    });
                    $('#btn_add_asnaf').on('click', function() {
                        addAsnafRow().find('input[type="text"]').first().trigger('focus');
                    });
                    $('#asnaf_rows').on('click', '.remove-asnaf', function() {
                        $(this).closest('.ketentuan-row').remove();
                        updateAsnafRows();
                    }).on('input', 'input[type="hidden"]', updateAsnafRows);
                    ajaxFormSubmit({
                        formId: 'form_asnaf',
                        method: 'PUT',
                        url: '{{ route("$routePrefix.update_asnaf", $periodeId) }}',
                        onSuccess: reloadPembagian
                    });

                    $('.btn-mustahik').on('click', function() {
                        var $btn = $(this);
                        removeInvalidClass('#form_mustahik');
                        $('#modal_mustahik_title').text('Jumlah Penerima – ' + $btn.data('name'));
                        $btn.data('jumlah').forEach(function(jumlah, i) {
                            setInputNumeric('mustahik_' + i + '_jumlah_display', jumlah || '');
                        });
                        ajaxFormSubmit({
                            formId: 'form_mustahik',
                            method: 'PUT',
                            url: $btn.data('url'),
                            onSuccess: reloadPembagian
                        });
                        $('#modal_mustahik').modal('show');
                    });
                @endif

                @if ($canFinalize)
                    $('#btn_finalize').on('click', function() {
                        ajaxPostData({
                            url: '{{ route("$routePrefix.finalize", $periodeId) }}',
                            method: 'PUT',
                            confirm: {
                                title: 'Tetapkan pembagian?',
                                text: '{{ $belumIsi->isNotEmpty() ? $belumIsi->count() . ' masjid belum mengisi jumlah penerima. ' : '' }}Persentase, jumlah penerima, dan laporan yang sudah diverifikasi akan terkunci, dan masjid bisa melihat hasilnya.',
                                confirmText: 'Ya, tetapkan'
                            },
                            onSuccess: reloadPembagian
                        });
                    });
                    $('#btn_unfinalize').on('click', function() {
                        ajaxPostData({
                            url: '{{ route("$routePrefix.unfinalize", $periodeId) }}',
                            method: 'PUT',
                            confirm: {
                                title: 'Batalkan penetapan?',
                                text: 'Jatah per orang bisa berubah. Pastikan masjid belum membayarkannya.',
                                confirmText: 'Ya, batalkan',
                                danger: true
                            },
                            onSuccess: reloadPembagian
                        });
                    });
                @endif
            </script>
        @endpush
    @endif
</x-app-layout>
