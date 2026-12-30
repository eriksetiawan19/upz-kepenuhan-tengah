<?php

namespace App\Models;

use Database\Factories\MasjidFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Data masjid. Akun loginnya ada di PetugasMasjid (satu masjid bisa punya beberapa petugas). */
#[Fillable(['name', 'alamat', 'rt_rw', 'latitude', 'longitude', 'ketua_takmir', 'phone', 'is_active'])]
class Masjid extends Model
{
    /** @use HasFactory<MasjidFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'masjid';

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function petugas(): HasMany
    {
        return $this->hasMany(PetugasMasjid::class);
    }

    public function pelaporan(): HasMany
    {
        return $this->hasMany(Pelaporan::class);
    }

    public function mustahik(): HasMany
    {
        return $this->hasMany(Mustahik::class);
    }
}
