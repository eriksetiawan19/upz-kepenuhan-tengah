<?php

namespace App\Models;

use Database\Factories\PelaporanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Satu kali laporan (tahap) zakat dari masjid ke UPZ, berisi penerimaan baru sejak laporan sebelumnya (bukan kumulatif).
 * Hanya jumlah jiwa/orang/gantang/nominal yang disimpan; nilai rupiah dihitung dari harga di periodenya.
 * `status`, `tahap`, dan data verifikasi hanya diubah lewat PelaporanService.
 */
#[Fillable(['tanggal', 'padi_orang', 'padi_gantang', 'mal_orang', 'mal_nominal', 'catatan'])]
class Pelaporan extends Model
{
    /** @use HasFactory<PelaporanFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'pelaporan';

    const STATUS_DRAFT = 'draft';
    const STATUS_SUBMITTED = 'submitted';
    const STATUS_VERIFIED = 'verified';
    const STATUS_RETURNED = 'returned';

    /** Status [nilai => label], untuk opsi select/filter. */
    const STATUSES = [
        self::STATUS_DRAFT => 'Belum Dikirim',
        self::STATUS_SUBMITTED => 'Perlu Diperiksa',
        self::STATUS_VERIFIED => 'Diterima',
        self::STATUS_RETURNED => 'Dikembalikan',
    ];

    /** Label status di halaman masjid: bahasa sehari-hari, menjawab "laporan saya sudah sampai mana?". */
    const STATUSES_MASJID = [
        self::STATUS_DRAFT => 'Belum Dikirim',
        self::STATUS_SUBMITTED => 'Sedang Diperiksa UPZ',
        self::STATUS_VERIFIED => 'Diterima UPZ',
        self::STATUS_RETURNED => 'Perlu Diperbaiki',
    ];

    /** Status yang boleh diedit/dihapus, per pihak. Laporan terverifikasi terkunci untuk keduanya. */
    const EDITABLE_MASJID = [self::STATUS_DRAFT, self::STATUS_RETURNED];
    const EDITABLE_PENGURUS = [self::STATUS_SUBMITTED, self::STATUS_RETURNED];

    protected function casts(): array
    {
        return [
            'tahap' => 'integer',
            'tanggal' => 'date:Y-m-d',
            'padi_orang' => 'integer',
            'padi_gantang' => 'float',
            'mal_orang' => 'integer',
            'mal_nominal' => 'integer',
            'diajukan_at' => 'datetime',
            'diverifikasi_at' => 'datetime',
        ];
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class);
    }

    public function masjid(): BelongsTo
    {
        return $this->belongsTo(Masjid::class);
    }

    /** Pengurus yang memverifikasi (tetap tampil walau akunnya sudah dihapus). */
    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh')->withTrashed();
    }

    /** Zakat fitrah (uang & beras), satu baris per ketentuan. */
    public function fitrah(): HasMany
    {
        return $this->hasMany(PelaporanFitrah::class)->orderBy('ketentuan_zakat_id');
    }

    /** Jumlah jiwa zakat fitrah (uang + beras). */
    public function totalJiwa(): int
    {
        return $this->fitrah->sum(fn($baris) => $baris->jiwaUang() + $baris->jiwaBeras());
    }

    public function nilaiFitrahUang(): int
    {
        return $this->fitrah->sum(fn($baris) => $baris->jiwaUang() * $this->periode->pricePerPerson($baris->ketentuan));
    }

    /** Beras dinilai dengan harga per jiwa ketentuannya, sama seperti yang dibayar uang. */
    public function nilaiFitrahBeras(): int
    {
        return $this->fitrah->sum(fn($baris) => $baris->jiwaBeras() * $this->periode->pricePerPerson($baris->ketentuan));
    }

    /** Gantang dihitung per 0,01 agar pembulatan tidak meleset karena float. */
    public function nilaiPadi(): int
    {
        return (int) round(round($this->padi_gantang * 100) * $this->periode->harga_padi / 100);
    }

    /** Zakat fitrah: uang + beras. */
    public function nilaiFitrah(): int
    {
        return $this->nilaiFitrahUang() + $this->nilaiFitrahBeras();
    }

    /** Zakat mal: padi + tijarah, perhiasan, ternak, dll. */
    public function nilaiMal(): int
    {
        return $this->nilaiPadi() + $this->mal_nominal;
    }

    /** Uang yang benar-benar diserahkan, tanpa nilai beras & padi. */
    public function uangTunai(): int
    {
        return $this->nilaiFitrahUang() + $this->mal_nominal;
    }

    /** Perkiraan berat beras (kg) dari takaran per jiwa, bukan hasil timbangan. */
    public function beratBeras(): float
    {
        return round($this->fitrah->sum(fn($baris) => $baris->jiwaBeras()) * $this->periode->takaran_beras, 2);
    }

    /** Total nilai laporan (rupiah), termasuk beras & padi yang dinilai dengan uang. */
    public function total(): int
    {
        return $this->nilaiFitrah() + $this->nilaiMal();
    }
}
