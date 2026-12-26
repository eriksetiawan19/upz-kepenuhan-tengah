<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

/**
 * Tabel, kolom khas domain, dan awalan permission diganti ke Bahasa Indonesia; datanya tetap.
 * Kolom umum (name, phone, is_active, ...) dan tabel bawaan Laravel/Spatie tidak berubah.
 */
return new class extends Migration
{
    private const PERMISSIONS = [
        'mosque' => 'masjid',
        'mosque_staff' => 'petugas_masjid',
        'period' => 'periode',
        'activity_log' => 'log_aktivitas',
    ];

    public function up(): void
    {
        // Foreign key dilepas dulu, lalu dibuat ulang agar namanya mengikuti tabel & kolom baru.
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['mosque_id']);
            $table->dropForeign(['mosque_staff_id']);
        });
        Schema::table('mosque_staff', fn(Blueprint $table) => $table->dropForeign(['mosque_id']));

        Schema::rename('mosques', 'masjid');
        Schema::rename('mosque_staff', 'petugas_masjid');
        Schema::rename('activity_logs', 'log_aktivitas');

        Schema::table('masjid', function (Blueprint $table) {
            $table->renameColumn('address', 'alamat');
            $table->renameColumn('chairman_name', 'ketua_takmir');
        });
        Schema::table('petugas_masjid', function (Blueprint $table) {
            $table->renameColumn('mosque_id', 'masjid_id');
            $table->renameIndex('mosque_staff_username_unique', 'petugas_masjid_username_unique');
        });
        Schema::table('log_aktivitas', function (Blueprint $table) {
            $table->renameColumn('mosque_id', 'masjid_id');
            $table->renameColumn('mosque_staff_id', 'petugas_masjid_id');
            $table->renameIndex('activity_logs_action_index', 'log_aktivitas_action_index');
            $table->renameIndex('activity_logs_created_at_index', 'log_aktivitas_created_at_index');
        });

        Schema::table('petugas_masjid', fn(Blueprint $table) => $table->foreign('masjid_id')->references('id')->on('masjid')->restrictOnDelete());
        Schema::table('log_aktivitas', function (Blueprint $table) {
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('masjid_id')->references('id')->on('masjid')->nullOnDelete();
            $table->foreign('petugas_masjid_id')->references('id')->on('petugas_masjid')->nullOnDelete();
        });

        $this->renamePermissions(self::PERMISSIONS);
    }

    public function down(): void
    {
        Schema::table('log_aktivitas', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['masjid_id']);
            $table->dropForeign(['petugas_masjid_id']);
        });
        Schema::table('petugas_masjid', fn(Blueprint $table) => $table->dropForeign(['masjid_id']));

        Schema::rename('masjid', 'mosques');
        Schema::rename('petugas_masjid', 'mosque_staff');
        Schema::rename('log_aktivitas', 'activity_logs');

        Schema::table('mosques', function (Blueprint $table) {
            $table->renameColumn('alamat', 'address');
            $table->renameColumn('ketua_takmir', 'chairman_name');
        });
        Schema::table('mosque_staff', function (Blueprint $table) {
            $table->renameColumn('masjid_id', 'mosque_id');
            $table->renameIndex('petugas_masjid_username_unique', 'mosque_staff_username_unique');
        });
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->renameColumn('masjid_id', 'mosque_id');
            $table->renameColumn('petugas_masjid_id', 'mosque_staff_id');
            $table->renameIndex('log_aktivitas_action_index', 'activity_logs_action_index');
            $table->renameIndex('log_aktivitas_created_at_index', 'activity_logs_created_at_index');
        });

        Schema::table('mosque_staff', fn(Blueprint $table) => $table->foreign('mosque_id')->references('id')->on('mosques')->restrictOnDelete());
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('mosque_id')->references('id')->on('mosques')->nullOnDelete();
            $table->foreign('mosque_staff_id')->references('id')->on('mosque_staff')->nullOnDelete();
        });

        $this->renamePermissions(array_flip(self::PERMISSIONS));
    }

    /** Baris permission diganti namanya (bukan dibuat ulang), jadi hak akses setiap role tetap. */
    private function renamePermissions(array $prefixes): void
    {
        foreach (DB::table('permissions')->get(['id', 'name']) as $permission) {
            [$prefix, $action] = explode('.', $permission->name, 2) + [1 => ''];
            if (isset($prefixes[$prefix])) {
                DB::table('permissions')->where('id', $permission->id)->update(['name' => "{$prefixes[$prefix]}.$action"]);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
