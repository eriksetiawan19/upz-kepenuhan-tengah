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
 */
class PermissionGroupSeeder extends Seeder
{
    public static function groups(): array
    {
        return [
            [
                'group_name' => 'Masjid',
                'permissions' => [
                    ['name' => 'mosque.view', 'description' => 'Melihat daftar masjid'],
                    ['name' => 'mosque.create', 'description' => 'Menambah masjid'],
                    ['name' => 'mosque.edit', 'description' => 'Mengedit masjid'],
                    ['name' => 'mosque.delete', 'description' => 'Menghapus masjid'],
                ],
            ],
            [
                'group_name' => 'Petugas Masjid',
                'permissions' => [
                    ['name' => 'mosque_staff.view', 'description' => 'Melihat daftar petugas masjid'],
                    ['name' => 'mosque_staff.create', 'description' => 'Menambah petugas masjid'],
                    ['name' => 'mosque_staff.edit', 'description' => 'Mengedit petugas masjid'],
                    ['name' => 'mosque_staff.delete', 'description' => 'Menghapus petugas masjid'],
                    ['name' => 'mosque_staff.reset_password', 'description' => 'Mereset password petugas masjid'],
                ],
            ],
            [
                'group_name' => 'Role & Hak Akses',
                'permissions' => [
                    ['name' => 'role.view', 'description' => 'Melihat daftar role'],
                    ['name' => 'role.create', 'description' => 'Menambah role'],
                    ['name' => 'role.edit', 'description' => 'Mengedit role'],
                    ['name' => 'role.delete', 'description' => 'Menghapus role'],
                    ['name' => 'role.permission', 'description' => 'Mengelola hak akses role'],
                ],
            ],
            [
                'group_name' => 'User',
                'permissions' => [
                    ['name' => 'user.view', 'description' => 'Melihat daftar user'],
                    ['name' => 'user.create', 'description' => 'Menambah user'],
                    ['name' => 'user.edit', 'description' => 'Mengedit user'],
                    ['name' => 'user.delete', 'description' => 'Menghapus user'],
                    ['name' => 'user.reset_password', 'description' => 'Mereset password user'],
                ],
            ],
            [
                'group_name' => 'Log Aktivitas',
                'permissions' => [
                    ['name' => 'activity_log.view', 'description' => 'Melihat log aktivitas milik sendiri'],
                    ['name' => 'activity_log.view_all', 'description' => 'Melihat log aktivitas semua user dan masjid'],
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
