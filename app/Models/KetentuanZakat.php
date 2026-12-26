<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu ketentuan zakat di sebuah periode: nama, keterangan, dan harga beras (rupiah per kg). */
#[Fillable(['name', 'description', 'harga_per_kg'])]
class KetentuanZakat extends Model
{
    protected $table = 'ketentuan_zakat';

    protected function casts(): array
    {
        return ['harga_per_kg' => 'integer'];
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class);
    }
}
