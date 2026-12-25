<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pelaku log: user_id (pengurus, guard web) atau mosque_staff_id beserta mosque_id-nya (petugas masjid, guard mosque). */
#[Fillable(['user_id', 'mosque_id', 'mosque_staff_id', 'action', 'description', 'data', 'platform', 'device', 'browser', 'ip'])]
class ActivityLog extends Model
{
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

    public function mosque(): BelongsTo
    {
        return $this->belongsTo(Mosque::class)->withTrashed();
    }

    public function mosqueStaff(): BelongsTo
    {
        return $this->belongsTo(MosqueStaff::class)->withTrashed();
    }

    /** Nama pelaku dan keterangan di bawahnya ("@username" atau "Nama Masjid · @username"). */
    public function actorName(): string
    {
        return $this->user->name ?? $this->mosqueStaff->name ?? $this->mosque->name ?? '-';
    }

    public function actorSubtitle(): string
    {
        if ($this->mosque_id) {
            return ($this->mosque->name ?? __('app.Mosque')) . ' · @' . ($this->mosqueStaff->username ?? '-');
        }

        return '@' . ($this->user->username ?? '-');
    }
}
