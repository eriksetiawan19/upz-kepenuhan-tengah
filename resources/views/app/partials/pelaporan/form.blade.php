{{--
    Halaman isian laporan untuk periode yang sedang dibuka, dipakai pengurus dan petugas masjid.
    Dari controller: $periode, $pelaporan (null = laporan baru), $encodedId, $pengurus.
    data-harga di tiap baris hanya untuk menampilkan hitungan; nilai sebenarnya dihitung server (model Pelaporan).
--}}
@php
    $jiwa = $pelaporan?->fitrah->keyBy('ketentuan_zakat_id');
    // Isian per ketentuan: kolom => [label, kelas untuk hitungan].
    $kolomJiwa = [
        'jiwa_lk' => ['Uang · Laki-laki', 'pelaporan-uang'],
        'jiwa_pr' => ['Uang · Perempuan', 'pelaporan-uang'],
        'beras_lk' => ['Beras · Laki-laki', 'pelaporan-beras'],
        'beras_pr' => ['Beras · Perempuan', 'pelaporan-beras'],
    ];
@endphp
<x-app-layout :web="$web">
    <x-slot:actions>
        <a href="{{ route("$routePrefix.index") }}" class="btn btn-light btn-sm"><i class="ph ph-arrow-left"></i>Kembali</a>
    </x-slot:actions>

    <form id="form_data" novalidate autocomplete="off">
        <div class="row g-3">
            <div class="col-xxl-8">
                @if ($pelaporan?->catatan_verifikasi)
                    <div class="alert app-soft-danger mb-3"><strong>Perlu diperbaiki:</strong> {{ $pelaporan->catatan_verifikasi }}</div>
                @endif
                <div class="alert app-soft-info mb-3">Isi <strong>penerimaan baru saja</strong>, yaitu yang belum masuk di laporan sebelumnya. Yang tidak ada boleh dikosongkan.</div>

                <div class="card mb-3">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <div class="form-label">Periode</div>
                                <div class="fw-semibold">{{ $periode->name }}</div>
                            </div>
                            @if ($pelaporan)
                                <div class="col-md-4 mb-3">
                                    <div class="form-label">Laporan</div>
                                    <div class="fw-semibold">{{ $pengurus ? $pelaporan->masjid?->name . ' · ' : '' }}Tahap {{ $pelaporan->tahap }}</div>
                                </div>
                            @elseif ($pengurus)
                                <div class="col-md-4">
                                    <x-form-select2-ajax name="masjid_id" label="Masjid" :url="route('select2.masjid')" required />
                                </div>
                            @endif
                            <div class="col-md-4">
                                <x-form-date name="tanggal" label="Tanggal Laporan" :value="($pelaporan?->tanggal ?? today())->format('Y-m-d')" :minDate="$periode->tanggal_buka->format('Y-m-d')" maxDate="today" required />
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-body">
                        <h2 class="h5 mb-1">A. Zakat Fitrah</h2>
                        <p class="text-muted small mb-3">Isi jumlah jiwa menurut tipe beras dan cara bayarnya. Yang dibayar beras dihitung {{ FunctionHelper::numberFormatter($periode->takaran_beras) }} kg/jiwa dan dinilai sesuai harga tipenya.</p>
                        <div>
                            @foreach ($periode->ketentuan->values() as $i => $ketentuan)
                                {{-- .ketentuan-row: kotak bertumpuk di HP, seperti tabel di layar lebar (app.css) --}}
                                <div class="ketentuan-row" data-harga="{{ $periode->pricePerPerson($ketentuan) }}">
                                    <input type="hidden" name="fitrah[{{ $i }}][ketentuan_id]" value="{{ SecurityHelper::encode($ketentuan->id, false) }}">
                                    <div class="row gx-3">
                                        <div class="col-12 col-lg-3 mb-3">
                                            <div class="form-label">Tipe</div>
                                            <div><span class="fw-semibold">{{ $ketentuan->name }}</span> <span class="text-muted text-nowrap">· {{ FunctionHelper::moneyFormatter($periode->pricePerPerson($ketentuan)) }}/jiwa</span></div>
                                            @if ($ketentuan->description)
                                                <div class="text-muted small">{{ $ketentuan->description }}</div>
                                            @endif
                                        </div>
                                        @foreach ($kolomJiwa as $kolom => [$label, $kelas])
                                            <div class="col-6 col-lg">
                                                <x-form-input-number name="fitrah[{{ $i }}][{{ $kolom }}]" :value="$jiwa?->get($ketentuan->id)?->$kolom ?: null" :label="$label" placeholder="0" :class="$kelas" />
                                            </div>
                                        @endforeach
                                        <div class="col-12 col-lg-2 mb-3 text-lg-end">
                                            <div class="form-label">Jumlah</div>
                                            <div class="fw-semibold text-nowrap pelaporan-subtotal">Rp 0</div>
                                            <div class="text-muted small pelaporan-berat"></div>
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
                                        <x-form-input-number name="padi_orang" :value="$pelaporan?->padi_orang ?: null" label="Jumlah Orang" append="orang" placeholder="0" />
                                    </div>
                                    <div class="col-6">
                                        <x-form-input-number name="padi_gantang" :value="$pelaporan?->padi_gantang ?: null" label="Jumlah Padi" :decimals="2" append="gantang" placeholder="0" />
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <h3 class="h6 mb-3">Tijarah, Perhiasan, Ternak, dll.</h3>
                                <div class="row gx-3">
                                    <div class="col-5">
                                        <x-form-input-number name="mal_orang" :value="$pelaporan?->mal_orang ?: null" label="Jumlah Orang" append="orang" placeholder="0" />
                                    </div>
                                    <div class="col-7">
                                        <x-form-input-number name="mal_nominal" :value="$pelaporan?->mal_nominal ?: null" label="Jumlah Uang" prepend="Rp" placeholder="0" />
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <x-form-textarea name="catatan" label="Catatan" :value="$pelaporan?->catatan" rows="2" maxlength="500" placeholder="Opsional" />
                    </div>
                </div>
            </div>

            <div class="col-xxl-4">
                <div class="card pelaporan-ringkasan">
                    <div class="card-body">
                        <h2 class="h5 mb-3">Ringkasan</h2>
                        <div class="p-3 mb-3 rounded app-soft-primary">
                            @foreach (['fitrah' => 'Zakat fitrah', 'mal' => 'Zakat mal'] as $key => $label)
                                <div class="d-flex justify-content-between gap-3 fw-semibold">
                                    <span>{{ $label }}</span>
                                    <span class="text-end" id="pelaporan_rincian_{{ $key }}">-</span>
                                </div>
                            @endforeach
                            <div class="d-flex justify-content-between gap-3 fw-bold fs-6 my-2 py-2 border-top border-bottom">
                                <span>Total nilai</span>
                                <span class="text-end" id="pelaporan_total">Rp 0</span>
                            </div>
                            @foreach (['tunai' => 'Uang tunai', 'beras' => 'Beras', 'padi' => 'Padi'] as $key => $label)
                                <div class="d-flex justify-content-between gap-3">
                                    <span>{{ $label }}</span>
                                    <span class="text-end" id="pelaporan_rincian_{{ $key }}">-</span>
                                </div>
                            @endforeach
                        </div>
                        <x-form-group id="isian"></x-form-group>
                        @if ($pengurus)
                            <div class="d-flex justify-content-end gap-2">
                                <a href="{{ route("$routePrefix.index") }}" class="btn btn-light">Batal</a>
                                <button type="submit" class="btn btn-primary"><i class="ph ph-floppy-disk"></i>Simpan</button>
                            </div>
                        @else
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary btn-lg"><i class="ph ph-paper-plane-tilt"></i>Kirim ke UPZ</button>
                                <button type="button" class="btn btn-light btn-lg" id="btn_draft"><i class="ph ph-floppy-disk"></i>Simpan Dulu</button>
                            </div>
                            <p class="text-muted small mt-3 mb-0">Pilih <strong>Simpan Dulu</strong> bila belum selesai atau masih ingin memeriksa. Laporan baru sampai ke UPZ setelah <strong>dikirim</strong>.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </form>

    @push('script')
        <script>
            var pelaporanHargaPadi = {{ $periode->harga_padi }};
            var pelaporanTakaranBeras = {{ $periode->takaran_beras }};

            function pelaporanAngka(id) {
                return parseFloat($('#' + id).val()) || 0;
            }

            function pelaporanRupiah(nilai) {
                return 'Rp ' + nilai.toLocaleString('id-ID');
            }

            function pelaporanDesimal(nilai) {
                return nilai.toLocaleString('id-ID', { maximumFractionDigits: 2 });
            }

            // Jumlah isian dari beberapa input tampilan x-form-input-number.
            function pelaporanJumlah($input) {
                return $input.get().reduce(function(jumlah, el) {
                    return jumlah + pelaporanAngka($(el).data('target'));
                }, 0);
            }

            // Mis. "72,5 kg (senilai Rp 957.000)".
            function pelaporanBarang(jumlah, satuan, nilai) {
                return jumlah ? pelaporanDesimal(jumlah) + ' ' + satuan + ' (senilai ' + pelaporanRupiah(nilai) + ')' : '-';
            }

            // Hanya tampilan, rumusnya sama dengan model Pelaporan (uangTunai, beratBeras, total).
            function updatePelaporanTotal() {
                var jiwa = 0;
                var total = 0;
                var jiwaBeras = 0;
                var nilaiBeras = 0;
                $('#form_data .ketentuan-row').each(function() {
                    var harga = $(this).data('harga');
                    var uang = pelaporanJumlah($(this).find('.pelaporan-uang'));
                    var beras = pelaporanJumlah($(this).find('.pelaporan-beras'));
                    $(this).find('.pelaporan-subtotal').text(pelaporanRupiah((uang + beras) * harga));
                    $(this).find('.pelaporan-berat').text(beras ? 'Beras ' + pelaporanDesimal(beras * pelaporanTakaranBeras) + ' kg' : '');
                    jiwa += uang + beras;
                    total += (uang + beras) * harga;
                    jiwaBeras += beras;
                    nilaiBeras += beras * harga;
                });
                var gantang = pelaporanAngka('padi_gantang');
                var nilaiPadi = Math.round(Math.round(gantang * 100) * pelaporanHargaPadi / 100);
                var nilaiMal = nilaiPadi + pelaporanAngka('mal_nominal');
                $('#pelaporan_rincian_fitrah').text(jiwa.toLocaleString('id-ID') + ' jiwa · ' + pelaporanRupiah(total));
                $('#pelaporan_rincian_mal').text(pelaporanRupiah(nilaiMal));
                total += nilaiMal;
                $('#pelaporan_rincian_tunai').text(pelaporanRupiah(total - nilaiBeras - nilaiPadi));
                $('#pelaporan_rincian_beras').text(pelaporanBarang(jiwaBeras * pelaporanTakaranBeras, 'kg', nilaiBeras));
                $('#pelaporan_rincian_padi').text(pelaporanBarang(gantang, 'gantang', nilaiPadi));
                $('#pelaporan_total').text(pelaporanRupiah(total));
            }
            $('#form_data').on('input', 'input[type="hidden"]', updatePelaporanTotal);

            updatePelaporanTotal();

            function bindPelaporanForm(opsi) {
                ajaxFormSubmit($.extend({
                    formId: 'form_data',
                    method: '{{ $pelaporan ? 'PUT' : 'POST' }}',
                    url: '{{ $pelaporan ? route("$routePrefix.update", $encodedId) : route("$routePrefix.store") }}',
                    onSuccess: function() {
                        window.location.href = '{{ route("$routePrefix.index") }}';
                    }
                }, opsi));
            }

            @if ($pengurus)
                bindPelaporanForm();
            @else
                // Tombol utama (atau Enter) mengirim ke UPZ; "Simpan Dulu" menyimpan draf tanpa konfirmasi.
                var pelaporanUrl = '{{ $pelaporan ? route("$routePrefix.update", $encodedId) : route("$routePrefix.store") }}';
                $('#form_data [type="submit"]').on('click', function() {
                    bindPelaporanForm({
                        url: pelaporanUrl + '?kirim=1',
                        confirm: {
                            title: 'Kirim laporan ke UPZ?',
                            text: 'Total ' + $('#pelaporan_total').text() + '. Setelah dikirim, laporan tidak bisa diubah kecuali dikembalikan oleh UPZ.',
                            confirmText: 'Ya, kirim'
                        }
                    });
                });
                $('#btn_draft').on('click', function() {
                    bindPelaporanForm();
                    $('#form_data').trigger('submit');
                });
            @endif
        </script>
    @endpush
</x-app-layout>
