<?php

namespace App\Models;

use App\Exceptions\AppException;
use Database\Factories\PeriodeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Periode zakat fitrah (satu Ramadan). `status` tidak disimpan: dihitung dari tanggal hari ini. */
#[Fillable(['tahun_hijriah', 'tanggal_buka', 'tanggal_tutup', 'takaran_beras', 'harga_fitrah_beras', 'harga_padi'])]
class Periode extends Model
{
    /** @use HasFactory<PeriodeFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'periode';

    const STATUS_UPCOMING = 'upcoming';
    const STATUS_OPEN = 'open';
    const STATUS_CLOSED = 'closed';

    /** Status [nilai => label], untuk opsi select/filter. */
    const STATUSES = [
        self::STATUS_UPCOMING => 'Belum Dibuka',
        self::STATUS_OPEN => 'Dibuka',
        self::STATUS_CLOSED => 'Ditutup',
    ];

    protected function casts(): array
    {
        return [
            'tahun_hijriah' => 'integer',
            'tanggal_buka' => 'date:Y-m-d',
            'tanggal_tutup' => 'date:Y-m-d',
            'takaran_beras' => 'float',
            'harga_fitrah_beras' => 'integer',
            'harga_padi' => 'integer',
            'pembagian_ditetapkan_at' => 'datetime',
        ];
    }

    /** Ketentuan zakat periode ini, sesuai urutan input. */
    public function ketentuan(): HasMany
    {
        return $this->hasMany(KetentuanZakat::class)->orderBy('id');
    }

    public function setoran(): HasMany
    {
        return $this->hasMany(Setoran::class);
    }

    /** Asnaf penerima zakat periode ini, sesuai urutan input. */
    public function asnaf(): HasMany
    {
        return $this->hasMany(Asnaf::class)->orderBy('id');
    }

    /** Tolak perubahan yang memengaruhi hitungan pembagian setelah pembagian ditetapkan. */
    public function guardPembagian(): void
    {
        if ($this->pembagian_ditetapkan_at) {
            throw new AppException('Pembagian asnaf periode ini sudah ditetapkan. Batalkan penetapannya dulu.', 409);
        }
    }

    /** Harga per jiwa (rupiah bulat) = harga per kg x takaran beras. Takaran dihitung per 0,01 kg agar pembulatan tidak meleset karena float. */
    public function pricePerPerson(KetentuanZakat $ketentuan): int
    {
        return (int) round($ketentuan->harga_per_kg * round($this->takaran_beras * 100) / 100);
    }

    /** Status hari ini: dibuka sejak tanggal buka sampai dengan tanggal tutup (keduanya termasuk). */
    protected function status(): Attribute
    {
        return Attribute::get(fn() => match (true) {
            today()->lt($this->tanggal_buka) => self::STATUS_UPCOMING,
            today()->gt($this->tanggal_tutup) => self::STATUS_CLOSED,
            default => self::STATUS_OPEN,
        })->withoutObjectCaching();
    }

    /** Filter status, aturannya sama dengan atribut `status`. */
    #[Scope]
    protected function withStatus(Builder $query, string $status): void
    {
        match ($status) {
            self::STATUS_UPCOMING => $query->whereDate('tanggal_buka', '>', today()),
            self::STATUS_OPEN => $query->whereDate('tanggal_buka', '<=', today())->whereDate('tanggal_tutup', '>=', today()),
            self::STATUS_CLOSED => $query->whereDate('tanggal_tutup', '<', today()),
            default => $query->whereRaw('1 = 0'),
        };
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
