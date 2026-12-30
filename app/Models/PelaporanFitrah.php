<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Jumlah jiwa zakat fitrah untuk satu ketentuan dalam sebuah laporan: `jiwa_*` dibayar uang, `beras_*` dibayar beras. Harga per jiwanya sama. */
#[Fillable(['ketentuan_zakat_id', 'jiwa_lk', 'jiwa_pr', 'beras_lk', 'beras_pr'])]
class PelaporanFitrah extends Model
{
    protected $table = 'pelaporan_fitrah';

    public $timestamps = false;

    protected function casts(): array
    {
        return ['jiwa_lk' => 'integer', 'jiwa_pr' => 'integer', 'beras_lk' => 'integer', 'beras_pr' => 'integer'];
    }

    public function ketentuan(): BelongsTo
    {
        return $this->belongsTo(KetentuanZakat::class, 'ketentuan_zakat_id');
    }

    /** Jiwa yang dibayar dengan uang. */
    public function jiwaUang(): int
    {
        return $this->jiwa_lk + $this->jiwa_pr;
    }

    /** Jiwa yang dibayar dengan beras. */
    public function jiwaBeras(): int
    {
        return $this->beras_lk + $this->beras_pr;
    }
}
