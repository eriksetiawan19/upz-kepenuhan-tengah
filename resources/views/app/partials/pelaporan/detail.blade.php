{{-- Isi modal detail laporan ($pelaporan beserta relasinya), dirender server lewat endpoint detail. --}}
@use('App\Models\Pelaporan')
@php
    $periode = $pelaporan->periode;
    // Judul kelompok => [baris [penerimaan, jumlah, nilai], subtotal]
    $kelompok = [
        'Zakat Fitrah' => [
            $pelaporan->fitrah->flatMap(
                fn($row) => [
                    ["{$row->ketentuan->name} – uang", "{$row->jiwa_lk} LK + {$row->jiwa_pr} PR = {$row->jiwaUang()} jiwa", $row->jiwaUang() * $periode->pricePerPerson($row->ketentuan)],
                    ["{$row->ketentuan->name} – beras", "{$row->beras_lk} LK + {$row->beras_pr} PR = {$row->jiwaBeras()} jiwa (± " . FunctionHelper::numberFormatter($row->jiwaBeras() * $periode->takaran_beras) . ' kg)', $row->jiwaBeras() * $periode->pricePerPerson($row->ketentuan)],
                ],
            ),
            $pelaporan->nilaiFitrah(),
        ],
        'Zakat Mal' => [
            collect([
                ['Padi', "{$pelaporan->padi_orang} orang, " . FunctionHelper::numberFormatter($pelaporan->padi_gantang) . ' gantang', $pelaporan->nilaiPadi()],
                ['Tijarah, Perhiasan, Ternak, dll.', "{$pelaporan->mal_orang} orang", $pelaporan->mal_nominal],
            ]),
            $pelaporan->nilaiMal(),
        ],
    ];
    $info = [
        'Masjid' => $pelaporan->masjid?->name,
        'Periode' => $periode->name,
        'Tahap' => $pelaporan->tahap,
        'Tanggal Laporan' => FunctionHelper::dateFormatter($pelaporan->tanggal),
        'Status' => ($module === 'masjid' ? Pelaporan::STATUSES_MASJID : Pelaporan::STATUSES)[$pelaporan->status],
        'Diajukan' => FunctionHelper::dateTimeFormatter($pelaporan->diajukan_at),
        'Diverifikasi' => $pelaporan->diverifikasi_at ? FunctionHelper::dateTimeFormatter($pelaporan->diverifikasi_at) . ' oleh ' . $pelaporan->verifikator?->name : null,
        'Catatan' => $pelaporan->catatan,
    ];
@endphp
@if ($pelaporan->status === Pelaporan::STATUS_RETURNED && $pelaporan->catatan_verifikasi)
    <div class="alert app-soft-danger"><strong>Perlu diperbaiki:</strong> {{ $pelaporan->catatan_verifikasi }}</div>
@endif
<div class="row g-3 mb-4">
    @foreach (array_filter($info) as $label => $value)
        <div class="col-6 col-md-4">
            <div class="text-muted small">{{ $label }}</div>
            <div class="fw-semibold">{{ $value }}</div>
        </div>
    @endforeach
</div>
<div class="table-responsive">
    <table class="table table-row-dashed mb-0">
        <thead>
            <tr>
                <th>Penerimaan</th>
                <th>Jumlah</th>
                <th class="text-end">Nilai</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($kelompok as $judul => [$baris, $subtotal])
                @continue(!$subtotal)
                <tr class="fw-bold">
                    <td colspan="2">{{ $judul }}</td>
                    <td class="text-end">{{ FunctionHelper::moneyFormatter($subtotal) }}</td>
                </tr>
                @foreach ($baris->filter(fn($row) => $row[2] > 0) as [$label, $jumlah, $nilai])
                    <tr>
                        <td class="ps-4">{{ $label }}</td>
                        <td class="text-muted">{{ $jumlah }}</td>
                        <td class="text-end">{{ FunctionHelper::moneyFormatter($nilai) }}</td>
                    </tr>
                @endforeach
            @endforeach
        </tbody>
        <tfoot>
            @if ($pelaporan->total() !== $pelaporan->uangTunai())
                <tr>
                    <td colspan="2">Uang tunai yang diserahkan</td>
                    <td class="text-end fw-semibold">{{ FunctionHelper::moneyFormatter($pelaporan->uangTunai()) }}</td>
                </tr>
                <tr>
                    <td colspan="2">Nilai beras dan padi</td>
                    <td class="text-end fw-semibold">{{ FunctionHelper::moneyFormatter($pelaporan->total() - $pelaporan->uangTunai()) }}</td>
                </tr>
            @endif
            <tr class="fw-bold">
                <td>Total nilai</td>
                <td>{{ $pelaporan->totalJiwa() }} jiwa fitrah</td>
                <td class="text-end">{{ FunctionHelper::moneyFormatter($pelaporan->total()) }}</td>
            </tr>
        </tfoot>
    </table>
</div>
