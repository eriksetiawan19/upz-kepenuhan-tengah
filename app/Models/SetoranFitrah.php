<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Jumlah jiwa zakat fitrah (uang) untuk satu ketentuan dalam sebuah setoran. */
#[Fillable(['ketentuan_zakat_id', 'jiwa_lk', 'jiwa_pr'])]
class SetoranFitrah extends Model
{
    protected $table = 'setoran_fitrah';

    public $timestamps = false;

    protected function casts(): array
    {
        return ['jiwa_lk' => 'integer', 'jiwa_pr' => 'integer'];
    }

    public function ketentuan(): BelongsTo
    {
        return $this->belongsTo(KetentuanZakat::class, 'ketentuan_zakat_id');
    }

    public function jiwa(): int
    {
        return $this->jiwa_lk + $this->jiwa_pr;
    }
}
