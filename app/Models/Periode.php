<?php

namespace App\Models;

use Database\Factories\PeriodeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Periode zakat fitrah (satu Ramadan). `status` hanya diubah lewat PeriodeService::open() / close(). */
#[Fillable(['tahun_hijriah', 'tanggal_buka', 'tanggal_tutup', 'takaran_beras'])]
class Periode extends Model
{
    /** @use HasFactory<PeriodeFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'periode';

    const STATUS_DRAFT = 'draft';
    const STATUS_OPEN = 'open';
    const STATUS_CLOSED = 'closed';

    /** Status [nilai => label], untuk opsi select/filter. */
    const STATUSES = [
        self::STATUS_DRAFT => 'Draf',
        self::STATUS_OPEN => 'Dibuka',
        self::STATUS_CLOSED => 'Ditutup',
    ];

    protected $attributes = ['status' => self::STATUS_DRAFT];

    protected function casts(): array
    {
        return [
            'tahun_hijriah' => 'integer',
            'tanggal_buka' => 'date:Y-m-d',
            'tanggal_tutup' => 'date:Y-m-d',
            'takaran_beras' => 'float',
        ];
    }

    /** Ketentuan zakat periode ini, sesuai urutan input. */
    public function ketentuan(): HasMany
    {
        return $this->hasMany(KetentuanZakat::class)->orderBy('id');
    }

    /** Harga per jiwa (rupiah bulat) = harga per kg x takaran beras. Takaran dihitung per 0,01 kg agar pembulatan tidak meleset karena float. */
    public function pricePerPerson(KetentuanZakat $ketentuan): int
    {
        return (int) round($ketentuan->harga_per_kg * round($this->takaran_beras * 100) / 100);
    }

    /** Nama periode dibentuk dari tahun Hijriah, mis. "Ramadan 1448 H / 2027". */
    protected function name(): Attribute
    {
        return Attribute::get(fn() => "Ramadan {$this->tahun_hijriah} H / " . self::gregorianYear($this->tahun_hijriah));
    }

    /** Tahun Masehi saat awal Ramadan (bulan ke-9) tahun Hijriah itu, hasil perhitungan (bukan sidang isbat). */
    public static function gregorianYear(int $hijriYear): int
    {
        return (int) floor(($hijriYear + 8 / 12) * 0.970224 + 621.577);
    }

    /** Perkiraan tahun Hijriah hari ini (kebalikan rumus gregorianYear). */
    public static function currentHijriYear(): int
    {
        $now = now();

        return (int) floor(($now->year + ($now->dayOfYear - 1) / $now->daysInYear - 621.577) / 0.970224);
    }
}
