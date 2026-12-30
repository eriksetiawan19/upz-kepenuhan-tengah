{{-- Dari Masjid\PembagianService::pageData(): $periode (null bila belum ada), $asnaf, $masjid (hitungan masjid ini). --}}
@use('App\Models\Periode')
<x-app-layout :web="$web">
    @if (!$periode || !$masjid)
        <div class="alert app-soft-warning">Belum ada periode yang dibuka, pembagian zakat belum bisa diisi.</div>
    @else
        @php
            $rupiah = fn($nilai) => FunctionHelper::moneyFormatter($nilai);
            $ditetapkan = $periode->pembagian_ditetapkan_at;
            $canEdit = !$ditetapkan && $periode->status === Periode::STATUS_OPEN;
        @endphp
        @include('app.partials.periode.header', ['tab' => 'pembagian'])

        @if ($ditetapkan)
            <div class="alert app-soft-success mb-3">Pembagian <strong>sudah ditetapkan</strong> UPZ. {{ $masjid['disetor'] < 0 ? 'Bagian tunai melebihi penerimaan masjid, kekurangannya ditambah oleh UPZ.' : 'Bayarkan bagian tunai ke penerima, lalu setor sisanya ke UPZ.' }}</div>
            <div class="card mb-3">
                <div class="card-body">
                    @foreach (['Penerimaan zakat yang diverifikasi' => $masjid['penerimaan'], 'Dibayar tunai oleh masjid' => $masjid['tunai']] as $label => $nilai)
                        <div class="d-flex justify-content-between gap-3 mb-2">
                            <span>{{ $label }}</span>
                            <span class="text-end text-nowrap">{{ $rupiah($nilai) }}</span>
                        </div>
                    @endforeach
                    <div class="d-flex justify-content-between gap-3 fw-bold fs-6 pt-2 border-top">
                        <span>{{ $masjid['disetor'] < 0 ? 'Ditambah oleh UPZ' : 'Disetor ke UPZ' }}</span>
                        <span class="text-end text-nowrap">{{ $rupiah(abs($masjid['disetor'])) }}</span>
                    </div>
                    @if ($masjid['voucher'])
                        <div class="d-flex justify-content-between gap-3 mt-2 text-muted">
                            <span>Voucher dari UPZ untuk penerima</span>
                            <span class="text-end text-nowrap">{{ $rupiah($masjid['voucher']) }}</span>
                        </div>
                    @endif
                </div>
            </div>
        @else
            <div class="alert app-soft-info mb-3">Jatah per orang <strong>belum ditetapkan</strong> UPZ. Hasilnya muncul di sini setelah laporan semua masjid diverifikasi.</div>
        @endif

        @if ($canEdit)
            <div class="card">
                <form class="card-body" id="form_mustahik" novalidate autocomplete="off">
                    <h2 class="h5 mb-1">Jumlah Penerima Zakat</h2>
                    <p class="text-muted small mb-3">Isi jumlah orang yang berhak menerima di masjid ini. Yang tidak ada boleh dikosongkan.</p>
                    @include('app.partials.pembagian.mustahik-fields', ['asnaf' => $asnaf, 'jumlah' => $masjid['jumlah']])
                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary btn-lg"><i class="ph ph-floppy-disk"></i>Simpan</button>
                    </div>
                </form>
            </div>
            @push('script')
                <script>
                    ajaxFormSubmit({
                        formId: 'form_mustahik',
                        method: 'PUT',
                        url: '{{ route("$routePrefix.update_mustahik", SecurityHelper::encode($periode->id)) }}'
                    });
                </script>
            @endpush
        @else
            <div class="card">
                <div class="table-responsive">
                    <table class="table table-row-dashed card-table text-nowrap mb-0">
                        <thead>
                            <tr>
                                <th>Asnaf</th>
                                <th class="text-end">Penerima</th>
                                @if ($ditetapkan)
                                    <th class="text-end">Tunai per Orang</th>
                                    <th class="text-end">Voucher per Orang</th>
                                    <th class="text-end">Jumlah Tunai</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($asnaf as $row)
                                @php $jumlah = $masjid['jumlah'][$row['id']]; @endphp
                                <tr>
                                    <td class="fw-semibold">{{ $row['name'] }}</td>
                                    <td class="text-end">{{ FunctionHelper::numberFormatter($jumlah) }} orang</td>
                                    @if ($ditetapkan)
                                        <td class="text-end">{{ $row['tunai'] ? $rupiah($row['tunai']) : '-' }}</td>
                                        <td class="text-end">{{ $row['voucher'] ? $rupiah($row['voucher']) : '-' }}</td>
                                        <td class="text-end">{{ $rupiah($jumlah * $row['tunai']) }}</td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    @endif
</x-app-layout>
