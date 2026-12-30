<?php

namespace Database\Seeders;

use App\Helpers\ConstantsHelper;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

/** Role contoh awal. Hanya dibuat bila belum ada, hak akses yang sudah diubah lewat UI tidak ditimpa. */
class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            // Ketua / sekretaris UPZ.
            ConstantsHelper::ROLE_ADMIN => [
                'masjid.view', 'masjid.create', 'masjid.edit', 'masjid.delete',
                'petugas_masjid.view', 'petugas_masjid.create', 'petugas_masjid.edit', 'petugas_masjid.delete', 'petugas_masjid.reset_password',
                'periode.view', 'periode.create', 'periode.edit', 'periode.delete',
                'pelaporan.view', 'pelaporan.create', 'pelaporan.edit', 'pelaporan.delete', 'pelaporan.verify',
                'pembagian.view', 'pembagian.edit', 'pembagian.finalize',
                'role.view', 'role.create', 'role.edit', 'role.delete', 'role.permission',
                'user.view', 'user.create', 'user.edit', 'user.delete', 'user.reset_password',
                'log_aktivitas.view', 'log_aktivitas.view_all',
            ],
            // Bendahara / petugas input.
            ConstantsHelper::ROLE_OPERATOR => [
                'pelaporan.view', 'pelaporan.create', 'pelaporan.edit',
                'pembagian.view',
                'log_aktivitas.view',
            ],
        ];

        foreach ($roles as $name => $permissions) {
            $role = Role::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
            if ($role->wasRecentlyCreated) {
                $role->syncPermissions($permissions);
            }
        }
    }
}
