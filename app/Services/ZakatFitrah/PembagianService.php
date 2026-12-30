<?php

namespace App\Services\ZakatFitrah;

use App\Exceptions\AppException;
use App\Helpers\LogHelper;
use App\Helpers\SecurityHelper;
use App\Models\Asnaf;
use App\Models\Masjid;
use App\Models\Mustahik;
use App\Models\Periode;
use App\Models\Pelaporan;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Pembagian zakat ke asnaf. Dana tiap asnaf = persentase x total laporan terverifikasi semua masjid, dibagi rata ke
 * jumlah penerimanya. Bagian tunai dibayar masjid dari penerimaannya, bagian voucher dari UPZ.
 * Angka berubah selama laporan masih masuk; setelah ditetapkan, laporan terverifikasi, persentase, dan jumlah orang terkunci.
 */
class PembagianService
{
    /** Periode terpilih (default: yang dibuka, atau yang terbaru) dan pilihannya. Periode yang belum dibuka tidak ditampilkan ke masjid. */
    public function pageData(?string $encodedPeriode, bool $termasukBelumDibuka = true): array
    {
        $semua = Periode::orderByDesc('tahun_hijriah')->get()
            ->reject(fn($row) => !$termasukBelumDibuka && $row->status === Periode::STATUS_UPCOMING);
        $periode = $encodedPeriode
            ? $semua->firstWhere('id', SecurityHelper::decodeOrFail($encodedPeriode)) ?? abort(404)
            : $semua->first(fn($row) => $row->status === Periode::STATUS_OPEN) ?? $semua->first();

        return [
            'periode' => $periode,
            'periodeOptions' => $semua->mapWithKeys(fn($row) => [SecurityHelper::encode($row->id, false) => $row->name])->all(),
            'hasil' => $periode ? $this->calculate($periode) : null,
        ];
    }

    /**
     * Seluruh hitungan pembagian (rupiah bulat). Jatah per orang dibulatkan ke bawah agar yang dibagikan tidak melebihi dana;
     * selisih pembulatannya masuk `sisa`. Dana asnaf yang belum punya penerima tetap dianggap terpakai.
     *
     * @return array{fitrah:int, mal:int, total:int, asnaf:Collection, masjid:Collection, disetor:int, voucher:int, sisa:int, menunggu:int}
     */
    public function calculate(Periode $periode): array
    {
        $semuaPelaporan = $periode->pelaporan()->whereIn('status', [Pelaporan::STATUS_SUBMITTED, Pelaporan::STATUS_VERIFIED])->with('fitrah.ketentuan')->get()
            ->each->setRelation('periode', $periode);
        $pelaporan = $semuaPelaporan->where('status', Pelaporan::STATUS_VERIFIED);
        $fitrah = $pelaporan->sum(fn($row) => $row->nilaiFitrah());
        $mal = $pelaporan->sum(fn($row) => $row->nilaiMal());

        $daftarAsnaf = $periode->asnaf()->with('mustahik')->get();
        $asnaf = $daftarAsnaf->map(function (Asnaf $row) use ($fitrah, $mal) {
            $jumlah = $row->mustahik->sum('jumlah');
            $dana = $this->percentage($fitrah, $row->persen_fitrah) + $this->percentage($mal, $row->persen_mal);
            $perOrang = $jumlah ? intdiv($dana, $jumlah) : 0;
            $voucher = $this->percentage($perOrang, $row->persen_voucher);

            return [
                'id' => $row->id,
                'jumlah' => $jumlah,
                'dana' => $dana,
                'per_orang' => $perOrang,
                'voucher' => $voucher,
                'tunai' => $perOrang - $voucher,
            ] + $row->only(['name', 'persen_fitrah', 'persen_mal', 'persen_voucher']);
        });

        $jumlahPerMasjid = $daftarAsnaf->flatMap->mustahik->groupBy('masjid_id')->map(fn($baris) => $baris->pluck('jumlah', 'asnaf_id'));
        $pelaporanPerMasjid = $pelaporan->groupBy('masjid_id');
        $masjid = Masjid::withTrashed()->orderBy('name')
            ->where(fn($query) => $query->where(fn($aktif) => $aktif->where('is_active', true)->whereNull('deleted_at'))
                ->orWhereIn('id', $jumlahPerMasjid->keys()->merge($pelaporanPerMasjid->keys())))
            ->get()
            ->map(function (Masjid $row) use ($asnaf, $jumlahPerMasjid, $pelaporanPerMasjid) {
                $jumlah = $asnaf->mapWithKeys(fn($baris) => [$baris['id'] => $jumlahPerMasjid->get($row->id)?->get($baris['id']) ?? 0]);
                $penerimaan = ($pelaporanPerMasjid->get($row->id) ?? collect())->sum(fn($pelaporan) => $pelaporan->total());
                $tunai = $asnaf->sum(fn($baris) => $jumlah[$baris['id']] * $baris['tunai']);

                return [
                    'id' => $row->id,
                    'name' => $row->name,
                    'jumlah' => $jumlah,
                    'penerimaan' => $penerimaan,
                    'tunai' => $tunai,
                    'voucher' => $asnaf->sum(fn($baris) => $jumlah[$baris['id']] * $baris['voucher']),
                    // Minus = tunai yang harus dibayar melebihi penerimaan masjid, jadi UPZ yang menambah.
                    'disetor' => $penerimaan - $tunai,
                ];
            })->toBase();

        return [
            'fitrah' => $fitrah,
            'mal' => $mal,
            'total' => $fitrah + $mal,
            'asnaf' => $asnaf->toBase(),
            'masjid' => $masjid,
            'disetor' => $masjid->sum('disetor'),
            'voucher' => $masjid->sum('voucher'),
            'sisa' => $fitrah + $mal - $asnaf->sum(fn($row) => $row['jumlah'] ? $row['per_orang'] * $row['jumlah'] : $row['dana']),
            'menunggu' => $semuaPelaporan->where('status', Pelaporan::STATUS_SUBMITTED)->count(),
        ];
    }

    /** Persentase (maks. 2 desimal) dari nilai rupiah, dibulatkan ke bawah. Dihitung dengan integer agar tidak meleset karena float. */
    private function percentage(int $nilai, float $persen): int
    {
        return intdiv($nilai * (int) round($persen * 100), 10000);
    }

    /** Samakan daftar asnaf dengan isian form: id milik periode ini diperbarui, yang lain dibuat, yang tidak dikirim dihapus. */
    public function updateAsnaf($periodeId, array $daftar): void
    {
        DB::transaction(function () use ($periodeId, $daftar) {
            $periode = $this->lock($periodeId);
            $lama = $this->asnafData($periode);
            $existing = $periode->asnaf()->get()->keyBy('id');

            foreach ($daftar as $data) {
                $asnaf = $existing->pull($data['id'] ?? 0) ?? $periode->asnaf()->make();
                $asnaf->fill(Arr::only($data, ['name', 'persen_fitrah', 'persen_mal', 'persen_voucher']))->save();
            }
            foreach ($existing as $asnaf) {
                if ($asnaf->mustahik()->exists()) {
                    throw new AppException("Asnaf {$asnaf->name} sudah diisi jumlah penerimanya, tidak bisa dihapus. Kosongkan dulu jumlahnya.", 409);
                }
                $asnaf->delete();
            }

            LogHelper::update('Updated zakat distribution percentages of ' . $periode->name, ['asnaf' => $lama], ['asnaf' => $this->asnafData($periode)], $periode->id);
        });
    }

    /** Simpan jumlah penerima satu masjid. $hanyaDibuka: petugas masjid hanya boleh mengisi selama periode dibuka. */
    public function updateMustahik($periodeId, $masjidId, array $daftar, bool $hanyaDibuka = false): void
    {
        DB::transaction(function () use ($periodeId, $masjidId, $daftar, $hanyaDibuka) {
            $periode = $this->lock($periodeId);
            if ($hanyaDibuka && $periode->status !== Periode::STATUS_OPEN) {
                throw new AppException('Periode ini sedang tidak dibuka.', 409);
            }
            $masjid = Masjid::findOrFail($masjidId);
            $asnaf = $periode->asnaf()->get()->keyBy('id');
            $lama = $this->mustahikData($asnaf, $masjid->id);

            foreach ($daftar as $data) {
                if (!$asnaf->has($data['asnaf_id'])) {
                    throw new AppException('Daftar asnaf sudah berubah. Muat ulang halaman lalu isi kembali.', 409);
                }
                $kunci = ['asnaf_id' => (int) $data['asnaf_id'], 'masjid_id' => $masjid->id];
                if ((int) ($data['jumlah'] ?? 0) > 0) {
                    Mustahik::updateOrCreate($kunci, ['jumlah' => (int) $data['jumlah']]);
                } else {
                    Mustahik::where($kunci)->delete();
                }
            }

            LogHelper::update("Updated zakat recipients of {$masjid->name} ({$periode->name})", $lama, $this->mustahikData($asnaf, $masjid->id), $masjid->id);
        });
    }

    /** Kunci pembagian. Setelah ini masjid melihat jatah per orang dan jumlah yang disetor. */
    public function finalize($periodeId): void
    {
        DB::transaction(function () use ($periodeId) {
            $periode = $this->lock($periodeId);
            $hasil = $this->calculate($periode);
            if (!$hasil['total']) {
                throw new AppException('Belum ada laporan yang diverifikasi di periode ini.', 409);
            }
            if ($hasil['menunggu']) {
                throw new AppException("Masih ada {$hasil['menunggu']} laporan yang belum diverifikasi atau dikembalikan.", 409);
            }
            $kosong = $hasil['asnaf']->filter(fn($row) => $row['dana'] && !$row['jumlah'])->pluck('name');
            if ($kosong->isNotEmpty()) {
                throw new AppException('Belum ada jumlah penerima untuk asnaf: ' . $kosong->join(', ') . '.', 409);
            }

            $periode->forceFill(['pembagian_ditetapkan_at' => now()])->save();
            LogHelper::update('Finalized zakat distribution of ' . $periode->name, [], Arr::except($hasil, 'menunggu'), $periode->id);
        });
    }

    public function unfinalize($periodeId): void
    {
        DB::transaction(function () use ($periodeId) {
            $periode = Periode::lockForUpdate()->findOrFail($periodeId);
            if (!$periode->pembagian_ditetapkan_at) {
                throw new AppException('Pembagian periode ini belum ditetapkan.', 409);
            }
            $old = $periode->attributesToArray();
            $periode->forceFill(['pembagian_ditetapkan_at' => null])->save();
            LogHelper::update('Reopened zakat distribution of ' . $periode->name, $old, $periode);
        });
    }

    /** Baris periode dikunci, sama seperti PelaporanService, agar hitungan tidak berubah di tengah penetapan. */
    private function lock($periodeId): Periode
    {
        $periode = Periode::lockForUpdate()->findOrFail($periodeId);
        $periode->guardPembagian();

        return $periode;
    }

    private function asnafData(Periode $periode): array
    {
        return $periode->asnaf()->get()->map->only(['name', 'persen_fitrah', 'persen_mal', 'persen_voucher'])->all();
    }

    /** [nama asnaf => jumlah] satu masjid, untuk log. */
    private function mustahikData(Collection $asnaf, int $masjidId): array
    {
        $jumlah = Mustahik::where('masjid_id', $masjidId)->whereIn('asnaf_id', $asnaf->keys())->pluck('jumlah', 'asnaf_id');

        return $asnaf->mapWithKeys(fn($row) => [$row->name => $jumlah[$row->id] ?? 0])->all();
    }
}
