{{-- Isi modal detail setoran ($setoran beserta relasinya), dirender server lewat endpoint detail. --}}
@use('App\Models\Setoran')
@php
    $periode = $setoran->periode;
    // Judul kelompok => [baris [penerimaan, jumlah, nilai], subtotal]
    $kelompok = [
        'Zakat Fitrah' => [
            $setoran->fitrah
                ->map(fn($row) => ["Uang – {$row->ketentuan->name}", "{$row->jiwa_lk} LK + {$row->jiwa_pr} PR = {$row->jiwa()} jiwa", $row->jiwa() * $periode->pricePerPerson($row->ketentuan)])
                ->push(['Beras', "{$setoran->beras_lk} LK + {$setoran->beras_pr} PR = " . ($setoran->beras_lk + $setoran->beras_pr) . ' jiwa (± ' . FunctionHelper::numberFormatter($setoran->beratBeras()) . ' kg)', $setoran->nilaiFitrahBeras()]),
            $setoran->nilaiFitrah(),
        ],
        'Zakat Mal' => [
            collect([
                ['Padi', "{$setoran->padi_orang} orang, " . FunctionHelper::numberFormatter($setoran->padi_gantang) . ' gantang', $setoran->nilaiPadi()],
                ['Tijarah, Perhiasan, Ternak, dll.', "{$setoran->mal_orang} orang", $setoran->mal_nominal],
            ]),
            $setoran->nilaiMal(),
        ],
    ];
    $info = [
        'Masjid' => $setoran->masjid?->name,
        'Periode' => $periode->name,
        'Tahap' => $setoran->tahap,
        'Tanggal Setor' => FunctionHelper::dateFormatter($setoran->tanggal),
        'Status' => Setoran::STATUSES[$setoran->status],
        'Diajukan' => FunctionHelper::dateTimeFormatter($setoran->diajukan_at),
        'Diverifikasi' => $setoran->diverifikasi_at ? FunctionHelper::dateTimeFormatter($setoran->diverifikasi_at) . ' oleh ' . $setoran->verifikator?->name : null,
        'Catatan' => $setoran->catatan,
    ];
@endphp
@if ($setoran->status === Setoran::STATUS_RETURNED && $setoran->catatan_verifikasi)
    <div class="alert app-soft-danger"><strong>Perlu diperbaiki:</strong> {{ $setoran->catatan_verifikasi }}</div>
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
            @if ($setoran->total() !== $setoran->uangTunai())
                <tr>
                    <td colspan="2">Uang tunai yang diserahkan</td>
                    <td class="text-end fw-semibold">{{ FunctionHelper::moneyFormatter($setoran->uangTunai()) }}</td>
                </tr>
                <tr>
                    <td colspan="2">Nilai beras dan padi</td>
                    <td class="text-end fw-semibold">{{ FunctionHelper::moneyFormatter($setoran->total() - $setoran->uangTunai()) }}</td>
                </tr>
            @endif
            <tr class="fw-bold">
                <td>Total nilai</td>
                <td>{{ $setoran->totalJiwa() }} jiwa fitrah</td>
                <td class="text-end">{{ FunctionHelper::moneyFormatter($setoran->total()) }}</td>
            </tr>
        </tfoot>
    </table>
</div>
