<?php

namespace App\Rules;

use App\Models\PetugasMasjid;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Username unik di antara pengurus (users) dan petugas masjid (petugas_masjid), karena halaman loginnya satu.
 * Termasuk akun yang sudah dihapus (kolomnya unik di DB). $model & $ignoreId = akun yang sedang diedit.
 */
class UniqueUsername implements ValidationRule
{
    public function __construct(private string $model, private string|int|null $ignoreId = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        foreach ([User::class, PetugasMasjid::class] as $model) {
            $taken = $model::withTrashed()
                ->where('username', $value)
                ->when($model === $this->model && $this->ignoreId !== null, fn($q) => $q->whereKeyNot($this->ignoreId))
                ->exists();

            if ($taken) {
                $fail('validation.unique')->translate();

                return;
            }
        }
    }
}
