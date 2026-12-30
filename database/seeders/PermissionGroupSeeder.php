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
                    ['name' => 'masjid.view', 'description' => 'Melihat daftar masjid'],
                    ['name' => 'masjid.create', 'description' => 'Menambah masjid'],
                    ['name' => 'masjid.edit', 'description' => 'Mengedit masjid'],
                    ['name' => 'masjid.delete', 'description' => 'Menghapus masjid'],
                ],
            ],
            [
                'group_name' => 'Petugas Masjid',
                'permissions' => [
                    ['name' => 'petugas_masjid.view', 'description' => 'Melihat daftar petugas masjid'],
                    ['name' => 'petugas_masjid.create', 'description' => 'Menambah petugas masjid'],
                    ['name' => 'petugas_masjid.edit', 'description' => 'Mengedit petugas masjid'],
                    ['name' => 'petugas_masjid.delete', 'description' => 'Menghapus petugas masjid'],
                    ['name' => 'petugas_masjid.reset_password', 'description' => 'Mereset password petugas masjid'],
                ],
            ],
            [
                'group_name' => 'Periode',
                'permissions' => [
                    ['name' => 'periode.view', 'description' => 'Melihat daftar periode zakat fitrah'],
                    ['name' => 'periode.create', 'description' => 'Menambah periode zakat fitrah'],
                    ['name' => 'periode.edit', 'description' => 'Mengedit periode zakat fitrah'],
                    ['name' => 'periode.delete', 'description' => 'Menghapus periode zakat fitrah'],
                ],
            ],
            [
                'group_name' => 'Pelaporan Zakat',
                'permissions' => [
                    ['name' => 'pelaporan.view', 'description' => 'Melihat laporan zakat semua masjid'],
                    ['name' => 'pelaporan.create', 'description' => 'Menginput laporan atas nama masjid'],
                    ['name' => 'pelaporan.edit', 'description' => 'Mengoreksi laporan yang belum diverifikasi'],
                    ['name' => 'pelaporan.delete', 'description' => 'Menghapus laporan yang belum diverifikasi'],
                    ['name' => 'pelaporan.verify', 'description' => 'Memverifikasi dan mengembalikan laporan'],
                ],
            ],
            [
                'group_name' => 'Pembagian Asnaf',
                'permissions' => [
                    ['name' => 'pembagian.view', 'description' => 'Melihat pembagian zakat ke asnaf'],
                    ['name' => 'pembagian.edit', 'description' => 'Mengatur persentase asnaf dan jumlah penerima tiap masjid'],
                    ['name' => 'pembagian.finalize', 'description' => 'Menetapkan pembagian dan membatalkan penetapannya'],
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
                    ['name' => 'log_aktivitas.view', 'description' => 'Melihat log aktivitas milik sendiri'],
                    ['name' => 'log_aktivitas.view_all', 'description' => 'Melihat log aktivitas semua user dan masjid'],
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
