<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Jumlah orang penerima zakat satu asnaf di satu masjid (bukan daftar nama). */
#[Fillable(['asnaf_id', 'masjid_id', 'jumlah'])]
class Mustahik extends Model
{
    protected $table = 'mustahik';

    protected function casts(): array
    {
        return ['jumlah' => 'integer'];
    }

    public function asnaf(): BelongsTo
    {
        return $this->belongsTo(Asnaf::class);
    }

    public function masjid(): BelongsTo
    {
        return $this->belongsTo(Masjid::class);
    }
}
