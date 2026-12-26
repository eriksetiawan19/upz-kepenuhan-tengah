<?php

namespace App\Services\ZakatFitrah;

use App\Exceptions\AppException;
use App\Helpers\FunctionHelper;
use App\Helpers\LogHelper;
use App\Helpers\SecurityHelper;
use App\Models\Periode;
use App\Models\Setoran;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

/**
 * Setoran zakat masjid. Alur: draf → diajukan → diverifikasi, atau dikembalikan (dengan catatan) → diajukan ulang.
 * Dipakai pengurus UPZ; petugas masjid lewat App\Services\Masjid\SetoranService yang membatasi ke masjidnya sendiri.
 */
class SetoranService
{
    const MSG_NO_OPEN_PERIODE = 'Belum ada periode yang dibuka, setoran belum bisa diisi.';

    /** Data halaman daftar: periode yang sedang dibuka (null bila tidak ada) dan pilihan periode. */
    public function pageData(): array
    {
        $aktif = Periode::withStatus(Periode::STATUS_OPEN)->first();
        $semua = Periode::orderByDesc('tahun_hijriah')->get();
        $terpilih = $aktif ?? $semua->first();

        return [
            'periode' => $aktif,
            'periodeOptions' => $semua->mapWithKeys(fn($row) => [SecurityHelper::encode($row->id, false) => $row->name])->all(),
            'filterPeriode' => $terpilih ? SecurityHelper::encode($terpilih->id, false) : null,
        ];
    }

    /** Data halaman isian. $id null = setoran baru. Ditolak bila setoran tidak boleh diedit atau tidak ada periode yang dibuka. */
    public function formData($id = null, array $editable = Setoran::EDITABLE_PENGURUS): array
    {
        $setoran = $id === null ? null : Setoran::with('masjid', 'periode', 'fitrah')->findOrFail($id);
        if ($setoran) {
            $this->guardStatus($setoran, $editable, 'diedit');
            $this->guardOpen($setoran);
        }

        return [
            'setoran' => $setoran,
            'periode' => Periode::withStatus(Periode::STATUS_OPEN)->with('ketentuan')->first()
                ?? throw new AppException(self::MSG_NO_OPEN_PERIODE, 409),
        ];
    }

    /** Setoran beserta relasinya, untuk tampilan detail. */
    public function detail($id): Setoran
    {
        return Setoran::with('masjid', 'periode', 'fitrah.ketentuan', 'verifikator')->findOrFail($id);
    }

    public function create(int $masjidId, array $data, string $status): Setoran
    {
        return DB::transaction(function () use ($masjidId, $data, $status) {
            // Baris periode dikunci, jadi dua setoran bersamaan tidak mendapat nomor tahap yang sama.
            $periode = Periode::withStatus(Periode::STATUS_OPEN)->lockForUpdate()->first()
                ?? throw new AppException(self::MSG_NO_OPEN_PERIODE, 409);

            $setoran = new Setoran($this->attributes($data));
            $setoran->forceFill([
                'periode_id' => $periode->id,
                'masjid_id' => $masjidId,
                'tahap' => Setoran::where('periode_id', $periode->id)->where('masjid_id', $masjidId)->max('tahap') + 1,
                'status' => $status,
                'diajukan_at' => $status === Setoran::STATUS_SUBMITTED ? now() : null,
            ])->save();
            $this->syncFitrah($setoran, $data['fitrah'] ?? []);
            LogHelper::insert('Created deposit ' . $this->label($setoran), $this->logData($setoran));

            return $setoran;
        });
    }

    /** $editable: status yang boleh diedit pemanggil. $status: status baru setelah disimpan (null = tetap). */
    public function update($id, array $data, array $editable = Setoran::EDITABLE_PENGURUS, ?string $status = Setoran::STATUS_SUBMITTED): void
    {
        DB::transaction(function () use ($id, $data, $editable, $status) {
            $setoran = $this->lock($id);
            $this->guardStatus($setoran, $editable, 'diedit');
            $this->guardOpen($setoran);

            $old = $this->logData($setoran);
            $setoran->fill($this->attributes($data));
            if ($status !== null && $setoran->status !== $status) {
                $setoran->forceFill(['status' => $status, 'diajukan_at' => now()]);
            }
            $setoran->save();
            $this->syncFitrah($setoran, $data['fitrah'] ?? []);
            LogHelper::update('Updated deposit ' . $this->label($setoran), $old, $this->logData($setoran), $setoran->id);
        });
    }

    public function submit($id): void
    {
        $this->changeStatus($id, Setoran::EDITABLE_MASJID, 'diajukan', 'Submitted', function (Setoran $setoran) {
            $this->guardOpen($setoran);

            return ['status' => Setoran::STATUS_SUBMITTED, 'diajukan_at' => now()];
        });
    }

    /** Verifikasi tetap bisa dilakukan setelah periode ditutup. */
    public function verify($id): void
    {
        $this->changeStatus($id, [Setoran::STATUS_SUBMITTED], 'diverifikasi', 'Verified', function (Setoran $setoran) {
            $setoran->periode->guardPembagian();

            return [
                'status' => Setoran::STATUS_VERIFIED,
                'catatan_verifikasi' => null,
                'diverifikasi_at' => now(),
                'diverifikasi_oleh' => auth('web')->id(),
            ];
        });
    }

    /** Kembalikan ke masjid untuk diperbaiki; juga dipakai membatalkan verifikasi yang keliru. */
    public function return($id, string $catatan): void
    {
        $this->changeStatus($id, [Setoran::STATUS_SUBMITTED, Setoran::STATUS_VERIFIED], 'dikembalikan', 'Returned', function (Setoran $setoran) use ($catatan) {
            if ($setoran->status === Setoran::STATUS_VERIFIED) {
                $setoran->periode->guardPembagian();
            }

            return [
                'status' => Setoran::STATUS_RETURNED,
                'catatan_verifikasi' => $catatan,
                'diverifikasi_at' => null,
                'diverifikasi_oleh' => null,
            ];
        });
    }

    public function delete($id, array $editable = Setoran::EDITABLE_PENGURUS): void
    {
        DB::transaction(function () use ($id, $editable) {
            $setoran = $this->lock($id);
            $this->guardStatus($setoran, $editable, 'dihapus');

            $old = $this->logData($setoran);
            $setoran->delete();
            LogHelper::delete('Deleted deposit ' . $this->label($setoran), $old);
        });
    }

    private function changeStatus($id, array $allowed, string $aksi, string $verb, callable $attributes): void
    {
        DB::transaction(function () use ($id, $allowed, $aksi, $verb, $attributes) {
            $setoran = $this->lock($id);
            $this->guardStatus($setoran, $allowed, $aksi);

            $old = $setoran->attributesToArray();
            $setoran->forceFill($attributes($setoran))->save();
            LogHelper::update("$verb deposit " . $this->label($setoran), $old, $setoran);
        });
    }

    /** Periode ikut dikunci: PeriodeService mengecek setoran terverifikasi sebelum mengubah harga, PembagianService saat menetapkan. */
    private function lock($id): Setoran
    {
        $periode = Periode::lockForUpdate()->find(Setoran::findOrFail($id)->periode_id);

        // Pakai baris periode yang baru dikunci, bukan hasil baca ulang yang bisa berasal dari snapshot transaksi.
        return Setoran::with('masjid')->lockForUpdate()->findOrFail($id)->setRelation('periode', $periode);
    }

    private function guardStatus(Setoran $setoran, array $allowed, string $aksi): void
    {
        if (!in_array($setoran->status, $allowed, true)) {
            throw new AppException('Setoran berstatus ' . Setoran::STATUSES[$setoran->status] . " tidak bisa $aksi.", 409);
        }
    }

    private function guardOpen(Setoran $setoran): void
    {
        if ($setoran->periode?->status !== Periode::STATUS_OPEN) {
            throw new AppException('Periode setoran ini sedang tidak dibuka.', 409);
        }
    }

    /** Isian yang dikosongkan disimpan sebagai 0. */
    private function attributes(array $data): array
    {
        $jumlah = ['padi_orang', 'padi_gantang', 'mal_orang', 'mal_nominal'];

        return Arr::only($data, ['tanggal']) + ['catatan' => $data['catatan'] ?? null]
            + array_map(fn($value) => $value ?? 0, array_replace(array_fill_keys($jumlah, 0), Arr::only($data, $jumlah)));
    }

    /** Hanya ketentuan yang ada jiwanya yang disimpan. */
    private function syncFitrah(Setoran $setoran, array $daftar): void
    {
        $setoran->fitrah()->delete();
        foreach ($daftar as $baris) {
            $jiwa = [];
            foreach (['jiwa_lk', 'jiwa_pr', 'beras_lk', 'beras_pr'] as $kolom) {
                $jiwa[$kolom] = (int) ($baris[$kolom] ?? 0);
            }
            if (array_sum($jiwa) > 0) {
                $setoran->fitrah()->create(['ketentuan_zakat_id' => $baris['ketentuan_id']] + $jiwa);
            }
        }
    }

    /** Untuk keterangan log, mis. "stage 2 of Masjid Al-Majid (Ramadan 1448 H / 2027)". */
    private function label(Setoran $setoran): string
    {
        return "stage {$setoran->tahap} of {$setoran->masjid?->name} ({$setoran->periode?->name})";
    }

    private function logData(Setoran $setoran): array
    {
        return $setoran->attributesToArray() + ['fitrah' => $setoran->fitrah()->with('ketentuan')->get()
            ->map(fn($baris) => ['name' => $baris->ketentuan->name] + $baris->only(['jiwa_lk', 'jiwa_pr', 'beras_lk', 'beras_pr']))->all()];
    }

    /** Datatable untuk pengurus. */
    public function datatable(Request $request)
    {
        $query = Setoran::query();
        if ($request->filled('masjid')) {
            $query->where('masjid_id', SecurityHelper::decode($request->input('masjid')));
        }

        $auth = auth('web')->user();
        [$canEdit, $canDelete, $canVerify] = [$auth->can('setoran.edit'), $auth->can('setoran.delete'), $auth->can('setoran.verify')];

        return $this->buildDatatable($request, $query, function (Setoran $row) use ($canEdit, $canDelete, $canVerify) {
            $html = '';
            $editable = in_array($row->status, Setoran::EDITABLE_PENGURUS, true);
            if ($canVerify && $row->status === Setoran::STATUS_SUBMITTED) {
                $html .= FunctionHelper::renderDropdownMenuItem('verify-data', '<i class="ph-duotone ph-check-circle"></i>Verifikasi');
            }
            if ($canVerify && in_array($row->status, [Setoran::STATUS_SUBMITTED, Setoran::STATUS_VERIFIED], true)) {
                $html .= FunctionHelper::renderDropdownMenuItem('return-data', '<i class="ph-duotone ph-arrow-u-up-left"></i>Kembalikan');
            }
            if ($canEdit && $editable && $row->periode->status === Periode::STATUS_OPEN) {
                $html .= $this->editItem($row, 'zakat_fitrah.setoran.edit');
            }
            if ($canDelete && $editable) {
                $html .= FunctionHelper::renderDropdownMenuItem('delete-data');
            }

            return $html;
        });
    }

    /** Item dropdown Edit menuju halaman isian. */
    public function editItem(Setoran $setoran, string $route): string
    {
        return FunctionHelper::renderDropdownMenuItem(
            slot: '<i class="ph-duotone ph-pencil-simple"></i>Edit',
            href: route($route, SecurityHelper::encode($setoran->id))
        );
    }

    /** $actions(Setoran): item dropdown selain Detail. Ringkasan dihitung dari semua baris hasil filter, bukan hanya halaman yang tampil. */
    public function buildDatatable(Request $request, Builder $query, callable $actions)
    {
        $query->with('periode', 'masjid', 'fitrah.ketentuan');
        if ($request->filled('periode')) {
            $query->where('periode_id', SecurityHelper::decode($request->input('periode')));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $semua = (clone $query)->get();
        if (empty($request->input('order'))) {
            $query->orderByDesc('tanggal')->orderByDesc('id');
        }

        return DataTables::eloquent($query)
            ->addColumn('masjid_name', fn($row) => $row->masjid?->name)
            ->filterColumn('masjid_name', fn($q, $term) => $q->whereHas('masjid', fn($masjid) => $masjid->where('name', 'like', "%$term%")))
            ->addColumn('jiwa', fn($row) => FunctionHelper::numberFormatter($row->totalJiwa()))
            ->addColumn('fitrah_nilai', fn($row) => FunctionHelper::moneyFormatter($row->nilaiFitrah()))
            ->addColumn('mal_nilai', fn($row) => FunctionHelper::moneyFormatter($row->nilaiMal()))
            ->addColumn('uang_tunai', fn($row) => FunctionHelper::moneyFormatter($row->uangTunai()))
            ->addColumn('total', fn($row) => FunctionHelper::moneyFormatter($row->total()))
            ->addColumn('dropdown_item', fn($row) => FunctionHelper::renderDropdownMenuItem('detail-data', '<i class="ph-duotone ph-eye"></i>Detail') . $actions($row))
            ->editColumn('tanggal', fn($row) => FunctionHelper::dateFormatter($row->tanggal))
            ->editColumn('id', fn($row) => SecurityHelper::encode($row->id))
            ->setRowAttr(['data-id' => fn($row) => SecurityHelper::encode($row->id)])
            ->addIndexColumn()
            ->rawColumns(['dropdown_item'])
            ->only(['DT_RowIndex', 'DT_RowAttr', 'id', 'tahap', 'tanggal', 'masjid_name', 'jiwa', 'fitrah_nilai', 'mal_nilai', 'uang_tunai', 'total', 'status', 'catatan_verifikasi', 'dropdown_item'])
            ->with('ringkasan', [
                'setoran' => $semua->where('status', Setoran::STATUS_VERIFIED)->count() . ' dari ' . $semua->count() . ' setoran',
                'fitrah' => FunctionHelper::moneyFormatter($semua->sum(fn($row) => $row->nilaiFitrah())),
                'jiwa' => FunctionHelper::numberFormatter($semua->sum(fn($row) => $row->totalJiwa())) . ' jiwa',
                'mal' => FunctionHelper::moneyFormatter($semua->sum(fn($row) => $row->nilaiMal())),
                'orang' => FunctionHelper::numberFormatter($semua->sum(fn($row) => $row->padi_orang + $row->mal_orang)) . ' orang',
                'total' => FunctionHelper::moneyFormatter($semua->sum(fn($row) => $row->total())),
                'uang_tunai' => FunctionHelper::moneyFormatter($semua->sum(fn($row) => $row->uangTunai())),
                'beras' => FunctionHelper::numberFormatter($semua->sum(fn($row) => $row->beratBeras())) . ' kg',
                'padi' => FunctionHelper::numberFormatter($semua->sum('padi_gantang')) . ' gantang',
                'terverifikasi' => FunctionHelper::moneyFormatter($semua->where('status', Setoran::STATUS_VERIFIED)->sum(fn($row) => $row->total())),
            ])
            ->make(true);
    }
}
