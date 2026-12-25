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
                'mosque.view', 'mosque.create', 'mosque.edit', 'mosque.delete',
                'mosque_staff.view', 'mosque_staff.create', 'mosque_staff.edit', 'mosque_staff.delete', 'mosque_staff.reset_password',
                'role.view', 'role.create', 'role.edit', 'role.delete', 'role.permission',
                'user.view', 'user.create', 'user.edit', 'user.delete', 'user.reset_password',
                'activity_log.view', 'activity_log.view_all',
            ],
            // Bendahara / petugas input.
            ConstantsHelper::ROLE_OPERATOR => [
                'activity_log.view',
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
