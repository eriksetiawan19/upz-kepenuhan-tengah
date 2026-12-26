<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Golongan penerima zakat di sebuah periode beserta persentasenya. Rupiahnya dihitung PembagianService, tidak disimpan. */
#[Fillable(['name', 'persen_fitrah', 'persen_mal', 'persen_voucher'])]
class Asnaf extends Model
{
    protected $table = 'asnaf';

    /** Isian awal bila belum ada periode sebelumnya, dari lembar rekapitulasi UPZ 1447 H. 20% zakat mal sengaja tersisa. */
    const DEFAULTS = [
        ['name' => 'Fakir', 'persen_fitrah' => 30, 'persen_mal' => 15, 'persen_voucher' => 100],
        ['name' => 'Miskin', 'persen_fitrah' => 70, 'persen_mal' => 49, 'persen_voucher' => 100],
        ['name' => 'Amil', 'persen_fitrah' => 0, 'persen_mal' => 8, 'persen_voucher' => 0],
        ['name' => 'Sabilillah', 'persen_fitrah' => 0, 'persen_mal' => 8, 'persen_voucher' => 0],
    ];

    protected function casts(): array
    {
        return ['persen_fitrah' => 'float', 'persen_mal' => 'float', 'persen_voucher' => 'float'];
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class);
    }

    public function mustahik(): HasMany
    {
        return $this->hasMany(Mustahik::class);
    }
}
