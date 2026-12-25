<?php

namespace App\Models;

use App\Helpers\ConstantsHelper;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'username', 'email', 'password', 'is_active', 'last_login_at', 'last_login_ip'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, SoftDeletes;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    /** Dicek saat login dan di setiap request (middleware `active`). */
    public function canSignIn(): bool
    {
        return $this->is_active;
    }

    public function isRoot(): bool
    {
        return $this->hasRole(ConstantsHelper::ROLE_ROOT);
    }

    /** Nama semua role user, dipisah koma (null bila belum punya role). */
    public function roleNames(): ?string
    {
        return $this->getRoleNames()->join(', ') ?: null;
    }
}
