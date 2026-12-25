<?php

namespace App\Services;

use App\Helpers\FunctionHelper;
use App\Helpers\LogHelper;
use App\Models\User;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ProfileService
{
    public function update(User $user, array $data): void
    {
        DB::transaction(function () use ($user, $data) {
            $old = $user->attributesToArray();
            $user->update($data);
            LogHelper::update('Updated own profile', $old, $user);
        });
    }

    /** Ganti password akun yang sedang login (pengurus atau masjid, sesuai guard area request). */
    public function updatePassword(Authenticatable $account, string $password): void
    {
        DB::transaction(function () use ($account, $password) {
            $account->forceFill(['password' => $password])->save();
            LogHelper::write(LogHelper::UPDATE, 'Changed own password', ['id' => $account->id]);
        });

        // Putus session di perangkat lain.
        Auth::guard(FunctionHelper::guard())->logoutOtherDevices($password);
    }
}
