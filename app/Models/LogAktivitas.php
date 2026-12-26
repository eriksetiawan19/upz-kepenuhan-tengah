<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pelaku log: user_id (pengurus, guard web) atau petugas_masjid_id beserta masjid_id-nya (petugas masjid, guard masjid). */
#[Fillable(['user_id', 'masjid_id', 'petugas_masjid_id', 'action', 'description', 'data', 'platform', 'device', 'browser', 'ip'])]
class LogAktivitas extends Model
{
    protected $table = 'log_aktivitas';

    protected function casts(): array
    {
        return [
            'data' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function masjid(): BelongsTo
    {
        return $this->belongsTo(Masjid::class)->withTrashed();
    }

    public function petugasMasjid(): BelongsTo
    {
        return $this->belongsTo(PetugasMasjid::class)->withTrashed();
    }

    /** Nama pelaku dan keterangan di bawahnya ("@username" atau "Nama Masjid · @username"). */
    public function actorName(): string
    {
        return $this->user->name ?? $this->petugasMasjid->name ?? $this->masjid->name ?? '-';
    }

    public function actorSubtitle(): string
    {
        if ($this->masjid_id) {
            return ($this->masjid->name ?? 'Masjid') . ' · @' . ($this->petugasMasjid->username ?? '-');
        }

        return '@' . ($this->user->username ?? '-');
    }
}
