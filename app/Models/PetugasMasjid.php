<?php

namespace App\Models;

use Database\Factories\PetugasMasjidFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Petugas masjid = akun login guard `masjid`. Tidak memakai RBAC: semua petugas punya hak yang sama
 * dan hanya mengelola data masjidnya sendiri (`masjid_id`).
 */
#[Fillable(['masjid_id', 'name', 'username', 'password', 'phone', 'is_active', 'last_login_at', 'last_login_ip'])]
#[Hidden(['password', 'remember_token'])]
class PetugasMasjid extends Authenticatable
{
    /** @use HasFactory<PetugasMasjidFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'petugas_masjid';

    protected function casts(): array
    {
        return [
            'last_login_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function masjid(): BelongsTo
    {
        return $this->belongsTo(Masjid::class);
    }

    /** Akun boleh dipakai bila petugas dan masjidnya aktif (masjid yang dihapus dianggap nonaktif). */
    public function canSignIn(): bool
    {
        return $this->is_active && (bool) $this->masjid?->is_active;
    }

    /** Keterangan singkat di header (pengganti nama role pada akun pengurus). */
    public function roleNames(): string
    {
        return $this->masjid->name ?? 'Masjid';
    }
}
