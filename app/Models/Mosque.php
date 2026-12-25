<?php

namespace App\Models;

use Database\Factories\MosqueFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Data masjid. Akun loginnya ada di MosqueStaff (satu masjid bisa punya beberapa petugas). */
#[Fillable(['name', 'address', 'rt_rw', 'latitude', 'longitude', 'chairman_name', 'phone', 'is_active'])]
class Mosque extends Model
{
    /** @use HasFactory<MosqueFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function staff(): HasMany
    {
        return $this->hasMany(MosqueStaff::class);
    }
}
