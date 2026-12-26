{{--
    Halaman isian setoran untuk periode yang sedang dibuka, dipakai pengurus dan petugas masjid.
    Dari controller: $periode, $setoran (null = setoran baru), $encodedId, $pengurus.
    data-harga di tiap baris hanya untuk menampilkan hitungan; nilai sebenarnya dihitung server (model Setoran).
--}}
@php
    $jiwa = $setoran?->fitrah->keyBy('ketentuan_zakat_id');
    $fitrah = $periode->ketentuan
        ->values()
        ->map(
            fn($ketentuan, $i) => [
                'label' => $ketentuan->name,
                'help' => $ketentuan->description,
                'harga' => $periode->pricePerPerson($ketentuan),
                'lk' => "fitrah[$i][jiwa_lk]",
                'pr' => "fitrah[$i][jiwa_pr]",
                'ketentuan' => SecurityHelper::encode($ketentuan->id, false),
                'index' => $i,
                'jiwa_lk' => $jiwa?->get($ketentuan->id)?->jiwa_lk,
                'jiwa_pr' => $jiwa?->get($ketentuan->id)?->jiwa_pr,
            ],
        )
        ->push([
            'label' => 'Fitrah Beras',
            'help' => 'Dibayar dengan beras, ' . FunctionHelper::numberFormatter($periode->takaran_beras) . ' kg/jiwa',
            'harga' => $periode->harga_fitrah_beras,
            'lk' => 'beras_lk',
            'pr' => 'beras_pr',
            'ketentuan' => null,
            'jiwa_lk' => $setoran?->beras_lk,
            'jiwa_pr' => $setoran?->beras_pr,
        ]);
@endphp
<x-app-layout :web="$web">
    <x-slot:actions>
        <a href="{{ route("$routePrefix.index") }}" class="btn btn-light btn-sm"><i class="ph ph-arrow-left"></i>Kembali</a>
    </x-slot:actions>

    <form id="form_data" novalidate autocomplete="off">
        <div class="row g-3">
            <div class="col-xxl-8">
                @if ($setoran?->catatan_verifikasi)
                    <div class="alert app-soft-danger mb-3"><strong>Perlu diperbaiki:</strong> {{ $setoran->catatan_verifikasi }}</div>
                @endif
                <div class="alert app-soft-info mb-3">Isi <strong>penerimaan baru saja</strong>, yaitu yang belum masuk di setoran sebelumnya. Yang tidak ada boleh dikosongkan.</div>

                <div class="card mb-3">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <div class="form-label">Periode</div>
                                <div class="fw-semibold">{{ $periode->name }}</div>
                            </div>
                            @if ($setoran)
                                <div class="col-md-4 mb-3">
                                    <div class="form-label">Setoran</div>
                                    <div class="fw-semibold">{{ $pengurus ? $setoran->masjid?->name . ' · ' : '' }}Tahap {{ $setoran->tahap }}</div>
                                </div>
                            @elseif ($pengurus)
                                <div class="col-md-4">
                                    <x-form-select2-ajax name="masjid_id" label="Masjid" :url="route('select2.masjid')" required />
                                </div>
                            @endif
                            <div class="col-md-4">
                                <x-form-date name="tanggal" label="Tanggal Setor" :value="($setoran?->tanggal ?? today())->format('Y-m-d')" :minDate="$periode->tanggal_buka->format('Y-m-d')" maxDate="today" required />
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-body">
                        <h2 class="h5 mb-1">A. Zakat Fitrah</h2>
                        <p class="text-muted small mb-3">Dihitung per jiwa, dibayar dengan uang atau beras.</p>
                        <div>
                            @foreach ($fitrah as $baris)
                                {{-- .ketentuan-row: kotak bertumpuk di HP, seperti tabel di layar lebar (app.css) --}}
                                <div class="ketentuan-row" data-harga="{{ $baris['harga'] }}">
                                    @if ($baris['ketentuan'])
                                        <input type="hidden" name="fitrah[{{ $baris['index'] }}][ketentuan_id]" value="{{ $baris['ketentuan'] }}" data-ketentuan="{{ $baris['index'] }}">
                                    @endif
                                    <div class="row gx-3">
                                        <div class="col-12 col-lg-4 mb-3">
                                            <div class="form-label">Tipe</div>
                                            <div class="fw-semibold">{{ $baris['label'] }} <span class="text-muted fw-normal">· {{ FunctionHelper::moneyFormatter($baris['harga']) }}/jiwa</span></div>
                                            @if ($baris['help'])
                                                <div class="text-muted small">{{ $baris['help'] }}</div>
                                            @endif
                                        </div>
                                        <div class="col-6 col-lg-3">
                                            <x-form-input-number :name="$baris['lk']" :value="$baris['jiwa_lk'] ?: null" label="Laki-laki" append="jiwa" placeholder="0" class="setoran-jiwa" />
                                        </div>
                                        <div class="col-6 col-lg-3">
                                            <x-form-input-number :name="$baris['pr']" :value="$baris['jiwa_pr'] ?: null" label="Perempuan" append="jiwa" placeholder="0" class="setoran-jiwa" />
                                        </div>
                                        <div class="col-12 col-lg-2 mb-3 text-lg-end">
                                            <div class="form-label">Jumlah</div>
                                            <div class="fw-semibold setoran-subtotal">Rp 0</div>
                                            @if (!$baris['ketentuan'])
                                                <div class="text-muted small" id="setoran_berat_beras">0 kg</div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-body">
                        <h2 class="h5 mb-1">B. Zakat Mal</h2>
                        <p class="text-muted small mb-3">Zakat atas hasil panen dan harta.</p>
                        <div class="row gx-5">
                            <div class="col-lg-6">
                                <h3 class="h6 mb-3">Padi <span class="text-muted fw-normal">· {{ FunctionHelper::moneyFormatter($periode->harga_padi) }}/gantang</span></h3>
                                <div class="row gx-3">
                                    <div class="col-6">
                                        <x-form-input-number name="padi_orang" :value="$setoran?->padi_orang ?: null" label="Jumlah Orang" append="orang" placeholder="0" />
                                    </div>
                                    <div class="col-6">
                                        <x-form-input-number name="padi_gantang" :value="$setoran?->padi_gantang ?: null" label="Jumlah Padi" :decimals="2" append="gantang" placeholder="0" />
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <h3 class="h6 mb-3">Tijarah, Perhiasan, Ternak, dll.</h3>
                                <div class="row gx-3">
                                    <div class="col-5">
                                        <x-form-input-number name="mal_orang" :value="$setoran?->mal_orang ?: null" label="Jumlah Orang" append="orang" placeholder="0" />
                                    </div>
                                    <div class="col-7">
                                        <x-form-input-number name="mal_nominal" :value="$setoran?->mal_nominal ?: null" label="Jumlah Uang" prepend="Rp" placeholder="0" />
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <x-form-textarea name="catatan" label="Catatan" :value="$setoran?->catatan" rows="2" maxlength="500" placeholder="Opsional" />
                    </div>
                </div>
            </div>

            <div class="col-xxl-4">
                <div class="card setoran-ringkasan">
                    <div class="card-body">
                        <h2 class="h5 mb-3">Ringkasan</h2>
                        <div class="p-3 mb-3 rounded app-soft-primary">
                            @foreach (['fitrah' => 'Zakat fitrah', 'mal' => 'Zakat mal'] as $key => $label)
                                <div class="d-flex justify-content-between gap-3 fw-semibold">
                                    <span>{{ $label }}</span>
                                    <span class="text-end" id="setoran_rincian_{{ $key }}">-</span>
                                </div>
                            @endforeach
                            <div class="d-flex justify-content-between gap-3 fw-bold fs-6 my-2 py-2 border-top border-bottom">
                                <span>Total nilai</span>
                                <span class="text-end" id="setoran_total">Rp 0</span>
                            </div>
                            @foreach (['tunai' => 'Uang tunai', 'beras' => 'Beras', 'padi' => 'Padi'] as $key => $label)
                                <div class="d-flex justify-content-between gap-3">
                                    <span>{{ $label }}</span>
                                    <span class="text-end" id="setoran_rincian_{{ $key }}">-</span>
                                </div>
                            @endforeach
                        </div>
                        <x-form-group id="isian"></x-form-group>
                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route("$routePrefix.index") }}" class="btn btn-light">Batal</a>
                            <button type="submit" class="btn btn-primary"><i class="ph ph-floppy-disk"></i>{{ $pengurus ? 'Simpan' : 'Simpan Draf' }}</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>

    @push('script')
        <script>
            var setoranHargaPadi = {{ $periode->harga_padi }};
            var setoranTakaranBeras = {{ $periode->takaran_beras }};

            function setoranAngka(id) {
                return parseFloat($('#' + id).val()) || 0;
            }

            function setoranRupiah(nilai) {
                return 'Rp ' + nilai.toLocaleString('id-ID');
            }

            // Mis. "72,5 kg (senilai Rp 957.000)".
            function setoranBarang(jumlah, satuan, nilai) {
                return jumlah ? jumlah.toLocaleString('id-ID', { maximumFractionDigits: 2 }) + ' ' + satuan + ' (senilai ' + setoranRupiah(nilai) + ')' : '-';
            }

            // Hanya tampilan, rumusnya sama dengan model Setoran (uangTunai, beratBeras, total).
            function updateSetoranTotal() {
                var jiwa = 0;
                var total = 0;
                $('#form_data .ketentuan-row').each(function() {
                    var jumlah = 0;
                    $(this).find('.setoran-jiwa').each(function() {
                        jumlah += setoranAngka($(this).data('target'));
                    });
                    var subtotal = jumlah * $(this).data('harga');
                    $(this).find('.setoran-subtotal').text(setoranRupiah(subtotal));
                    jiwa += jumlah;
                    total += subtotal;
                });
                var gantang = setoranAngka('padi_gantang');
                var nilaiPadi = Math.round(Math.round(gantang * 100) * setoranHargaPadi / 100);
                var jiwaBeras = setoranAngka('beras_lk') + setoranAngka('beras_pr');
                $('#setoran_berat_beras').text((jiwaBeras * setoranTakaranBeras).toLocaleString('id-ID', { maximumFractionDigits: 2 }) + ' kg');
                var nilaiBeras = jiwaBeras * {{ $periode->harga_fitrah_beras }};
                var nilaiMal = nilaiPadi + setoranAngka('mal_nominal');
                $('#setoran_rincian_fitrah').text(jiwa.toLocaleString('id-ID') + ' jiwa · ' + setoranRupiah(total));
                $('#setoran_rincian_mal').text(setoranRupiah(nilaiMal));
                total += nilaiMal;
                $('#setoran_rincian_tunai').text(setoranRupiah(total - nilaiBeras - nilaiPadi));
                $('#setoran_rincian_beras').text(setoranBarang(jiwaBeras * setoranTakaranBeras, 'kg', nilaiBeras));
                $('#setoran_rincian_padi').text(setoranBarang(gantang, 'gantang', nilaiPadi));
                $('#setoran_total').text(setoranRupiah(total));
            }
            $('#form_data').on('input', 'input[type="hidden"]', updateSetoranTotal);

            updateSetoranTotal();

            ajaxFormSubmit({
                formId: 'form_data',
                method: '{{ $setoran ? 'PUT' : 'POST' }}',
                url: '{{ $setoran ? route("$routePrefix.update", $encodedId) : route("$routePrefix.store") }}',
                onSuccess: function() {
                    window.location.href = '{{ route("$routePrefix.index") }}';
                }
            });
        </script>
    @endpush
</x-app-layout>
