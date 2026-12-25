<?php

namespace Database\Seeders;

use App\Helpers\ConstantsHelper;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Sumber tunggal daftar permission. Idempoten: aman dijalankan ulang setiap ada modul baru.
 * Permission baru otomatis disinkronkan ke role Root.
 * group_name & description = kunci lang/id/permission.php (ditampilkan lewat __('permission.' . ...)).
 */
class PermissionGroupSeeder extends Seeder
{
    public static function groups(): array
    {
        return [
            [
                'group_name' => 'Mosques',
                'permissions' => [
                    ['name' => 'mosque.view', 'description' => 'View mosques'],
                    ['name' => 'mosque.create', 'description' => 'Create mosques'],
                    ['name' => 'mosque.edit', 'description' => 'Edit mosques'],
                    ['name' => 'mosque.delete', 'description' => 'Delete mosques'],
                ],
            ],
            [
                'group_name' => 'Mosque Staff',
                'permissions' => [
                    ['name' => 'mosque_staff.view', 'description' => 'View mosque staff'],
                    ['name' => 'mosque_staff.create', 'description' => 'Create mosque staff'],
                    ['name' => 'mosque_staff.edit', 'description' => 'Edit mosque staff'],
                    ['name' => 'mosque_staff.delete', 'description' => 'Delete mosque staff'],
                    ['name' => 'mosque_staff.reset_password', 'description' => 'Reset mosque staff passwords'],
                ],
            ],
            [
                'group_name' => 'Roles & Permissions',
                'permissions' => [
                    ['name' => 'role.view', 'description' => 'View roles'],
                    ['name' => 'role.create', 'description' => 'Create roles'],
                    ['name' => 'role.edit', 'description' => 'Edit roles'],
                    ['name' => 'role.delete', 'description' => 'Delete roles'],
                    ['name' => 'role.permission', 'description' => 'Manage role permissions'],
                ],
            ],
            [
                'group_name' => 'Users',
                'permissions' => [
                    ['name' => 'user.view', 'description' => 'View users'],
                    ['name' => 'user.create', 'description' => 'Create users'],
                    ['name' => 'user.edit', 'description' => 'Edit users'],
                    ['name' => 'user.delete', 'description' => 'Delete users'],
                    ['name' => 'user.reset_password', 'description' => 'Reset user passwords'],
                ],
            ],
            [
                'group_name' => 'Activity Log',
                'permissions' => [
                    ['name' => 'activity_log.view', 'description' => 'View own activity log'],
                    ['name' => 'activity_log.view_all', 'description' => 'View activity log of all users'],
                ],
            ],
        ];
    }

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::groups() as $groupIndex => $group) {
            foreach ($group['permissions'] as $index => $permission) {
                Permission::updateOrCreate(
                    ['name' => $permission['name'], 'guard_name' => 'web'],
                    [
                        'group_name' => $group['group_name'],
                        'group_order' => $groupIndex + 1,
                        'order' => $index + 1,
                        'description' => $permission['description'],
                    ]
                );
            }
        }

        $root = Role::firstOrCreate(['name' => ConstantsHelper::ROLE_ROOT, 'guard_name' => 'web']);
        $root->syncPermissions(Permission::all());

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
