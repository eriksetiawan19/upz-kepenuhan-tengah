<?php

namespace App\Services\ZakatFitrah;

use App\Exceptions\AppException;
use App\Helpers\LogHelper;
use App\Helpers\SecurityHelper;
use App\Models\Asnaf;
use App\Models\Periode;
use App\Models\KetentuanZakat;
use App\Models\Pelaporan;
use App\Models\PelaporanFitrah;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/** Periode zakat fitrah. Status (belum dibuka / dibuka / ditutup) otomatis dari tanggal buka & tutup. */
class PeriodeService
{
    const DEFAULT_RICE_PER_PERSON = 2.5;

    /** Periode dari ?periode= (404 bila tidak ada); kosong = yang sedang dibuka, atau yang terbaru. Null bila belum ada periode. */
    public function selected(?string $encoded, bool $termasukBelumDibuka = true): ?Periode
    {
        $semua = $this->visible(Periode::orderByDesc('tahun_hijriah')->get(), $termasukBelumDibuka);

        return $encoded
            ? $semua->firstWhere('id', SecurityHelper::decodeOrFail($encoded)) ?? abort(404)
            : $semua->first(fn($row) => $row->status === Periode::STATUS_OPEN) ?? $semua->first();
    }

    /** Daftar periode untuk kartu beserta jumlah laporannya. $masjidId diisi = hanya laporan masjid itu, tanpa periode yang belum dibuka. */
    public function cards(?int $masjidId = null): Collection
    {
        $jumlah = fn(?string $status = null) => fn($query) => $query
            ->when($masjidId, fn($q) => $q->where('masjid_id', $masjidId))
            ->when($status, fn($q) => $q->where('status', $status));

        return $this->visible(Periode::with('ketentuan')->withCount([
            'pelaporan' => $jumlah(),
            'pelaporan as menunggu_count' => $jumlah(Pelaporan::STATUS_SUBMITTED),
            'pelaporan as terverifikasi_count' => $jumlah(Pelaporan::STATUS_VERIFIED),
        ])->orderByDesc('tahun_hijriah')->get(), $masjidId === null);
    }

    private function visible(Collection $daftar, bool $termasukBelumDibuka): Collection
    {
        return $termasukBelumDibuka ? $daftar : $daftar->reject(fn($row) => $row->status === Periode::STATUS_UPCOMING);
    }

    public function formData($id): array
    {
        $periode = Periode::findOrFail($id);

        return [
            'tanggal_buka' => $periode->tanggal_buka->format('Y-m-d'),
            'tanggal_tutup' => $periode->tanggal_tutup->format('Y-m-d'),
            'ketentuan' => $periode->ketentuan->map(fn($ketentuan) => ['id' => SecurityHelper::encode($ketentuan->id)] + $this->ketentuanData($ketentuan))->all(),
        ] + $periode->only(['tahun_hijriah', 'takaran_beras', 'harga_padi']);
    }

    /** Isian awal form tambah: tahun +1 dan salinan harga & ketentuan zakat dari periode terakhir. */
    public function defaults(): array
    {
        $last = Periode::orderByDesc('tahun_hijriah')->first();

        return [
            'tahun_hijriah' => $last ? $last->tahun_hijriah + 1 : Periode::currentHijriYear(),
            'takaran_beras' => self::DEFAULT_RICE_PER_PERSON,
            'harga_padi' => $last?->harga_padi ?: null,
            // Tanpa id: disimpan sebagai ketentuan baru, periode lama tidak berubah.
            'ketentuan' => $last ? $last->ketentuan->map(fn($ketentuan) => $this->ketentuanData($ketentuan))->all() : [],
        ];
    }

    private function ketentuanData(KetentuanZakat $ketentuan): array
    {
        return $ketentuan->only(['name', 'description', 'harga_per_kg']);
    }

    /** Atribut periode beserta ketentuannya untuk log. */
    private function logData(Periode $periode): array
    {
        return $periode->attributesToArray()
            + ['ketentuan' => $periode->ketentuan()->get()->map(fn($ketentuan) => $this->ketentuanData($ketentuan))->all()];
    }

    /** Samakan ketentuan dengan isian form: id milik periode ini diperbarui, yang lain dibuat, yang tidak dikirim dihapus. */
    private function syncKetentuan(Periode $periode, array $daftarKetentuan): void
    {
        $existing = $periode->ketentuan()->get()->keyBy('id');

        foreach ($daftarKetentuan as $data) {
            $ketentuan = $existing->pull($data['id'] ?? 0) ?? $periode->ketentuan()->make();
            $ketentuan->fill(Arr::only($data, ['name', 'description', 'harga_per_kg']))->save();
        }

        $existing->each->delete();
    }

    /** Pilihan tahun Hijriah [tahun => label]: tahun lalu s.d. 5 tahun ke depan, diperluas agar mencakup semua periode yang ada. */
    public function yearOptions(): array
    {
        $current = Periode::currentHijriYear();
        $first = min($current - 1, Periode::min('tahun_hijriah') ?? $current);
        $last = max($current, Periode::max('tahun_hijriah') ?? $current) + 5;

        return collect(range($first, $last))
            ->mapWithKeys(fn($year) => [$year => "$year H / " . Periode::gregorianYear($year)])
            ->all();
    }

    public function create(array $data): Periode
    {
        return DB::transaction(function () use ($data) {
            $last = Periode::orderByDesc('tahun_hijriah')->first();
            $periode = Periode::create(Arr::except($data, 'ketentuan'));
            $this->syncKetentuan($periode, $data['ketentuan']);
            // Persentase asnaf disalin dari periode terakhir, bisa diubah di halaman Pembagian Asnaf.
            $asnaf = $last?->asnaf()->get()->map->only(['name', 'persen_fitrah', 'persen_mal', 'persen_voucher'])->all();
            $periode->asnaf()->createMany($asnaf ?: Asnaf::DEFAULTS);
            LogHelper::insert('Created period ' . $periode->name, $this->logData($periode));

            return $periode;
        });
    }

    /** Periode yang ditutup terkunci (acuan laporan yang sudah selesai), kecuali tanggalnya diubah sehingga tidak lagi ditutup. */
    public function update($id, array $data): Periode
    {
        return DB::transaction(function () use ($id, $data) {
            $periode = Periode::lockForUpdate()->findOrFail($id);
            $old = $this->logData($periode);
            $wasClosed = $periode->status === Periode::STATUS_CLOSED;
            $periode->fill(Arr::except($data, 'ketentuan'));
            if ($wasClosed && $periode->status === Periode::STATUS_CLOSED) {
                throw new AppException('Periode sudah ditutup. Perpanjang tanggal tutup input untuk membukanya kembali.', 409);
            }

            $this->guardHarga($periode, $data['ketentuan']);
            $periode->save();
            $this->syncKetentuan($periode, $data['ketentuan']);
            LogHelper::update('Updated period ' . $periode->name, $old, $this->logData($periode), $periode->id);

            return $periode;
        });
    }

    /**
     * Nilai laporan dihitung dari harga periode, jadi harga tidak boleh berubah setelah ada laporan yang diverifikasi.
     * Ketentuan yang sudah dipakai laporan (status apa pun) tidak boleh dihapus.
     */
    private function guardHarga(Periode $periode, array $daftarKetentuan): void
    {
        $isian = collect($daftarKetentuan)->filter(fn($data) => !empty($data['id']))->keyBy('id');
        $lama = $periode->ketentuan()->get();

        $dihapus = $lama->whereNotIn('id', $isian->keys())->pluck('id');
        if (PelaporanFitrah::whereIn('ketentuan_zakat_id', $dihapus)->exists()) {
            throw new AppException('Ketentuan zakat yang sudah dipakai di laporan tidak bisa dihapus.', 409);
        }

        // Harga yang semula kosong (0) boleh diisi: belum ada laporan yang memakainya.
        $berubah = $periode->isDirty('takaran_beras')
            || ($periode->isDirty('harga_padi') && $periode->getOriginal('harga_padi'))
            || $lama->contains(fn($ketentuan) => $isian->has($ketentuan->id) && (int) $isian[$ketentuan->id]['harga_per_kg'] !== $ketentuan->harga_per_kg);
        if ($berubah && $periode->pelaporan()->where('status', Pelaporan::STATUS_VERIFIED)->exists()) {
            throw new AppException('Harga dan takaran tidak bisa diubah karena sudah ada laporan yang diverifikasi.', 409);
        }
    }

    /** Periode yang pernah dibuka bisa sudah dipakai masjid, jadi hanya yang belum dibuka yang boleh dihapus. */
    public function delete($id): void
    {
        DB::transaction(function () use ($id) {
            $periode = Periode::lockForUpdate()->findOrFail($id);
            if ($periode->status !== Periode::STATUS_UPCOMING) {
                throw new AppException('Hanya periode yang belum dibuka yang bisa dihapus.', 409);
            }
            if ($periode->pelaporan()->exists()) {
                throw new AppException('Periode sudah memiliki laporan, tidak bisa dihapus.', 409);
            }

            $old = $this->logData($periode);
            $periode->delete();
            LogHelper::delete('Deleted period ' . $periode->name, $old);
        });
    }
}
