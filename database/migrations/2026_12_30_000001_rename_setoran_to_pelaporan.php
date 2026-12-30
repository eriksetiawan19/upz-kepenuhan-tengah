<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

/**
 * Istilah "setoran" diganti "pelaporan": isinya rekap penerimaan masjid, bukan penyerahan uang ke UPZ.
 * Permission diganti namanya (bukan dibuat baru) agar hak akses role tetap. Nama index & foreign key tetap memakai nama lama.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('setoran', 'pelaporan');
        Schema::rename('setoran_fitrah', 'pelaporan_fitrah');
        Schema::table('pelaporan_fitrah', fn(Blueprint $table) => $table->renameColumn('setoran_id', 'pelaporan_id'));
        $this->renamePermission('setoran', 'pelaporan');
    }

    public function down(): void
    {
        Schema::table('pelaporan_fitrah', fn(Blueprint $table) => $table->renameColumn('pelaporan_id', 'setoran_id'));
        Schema::rename('pelaporan_fitrah', 'setoran_fitrah');
        Schema::rename('pelaporan', 'setoran');
        $this->renamePermission('pelaporan', 'setoran');
    }

    private function renamePermission(string $from, string $to): void
    {
        foreach (['view', 'create', 'edit', 'delete', 'verify'] as $aksi) {
            DB::table('permissions')->where('name', "$from.$aksi")->update(['name' => "$to.$aksi"]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
