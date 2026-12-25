<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Akun login masjid dipisah dari data masjid: satu masjid bisa punya beberapa petugas (mosque_staff).
 * Akun lama di `mosques` dipindahkan dengan id yang sama, sehingga session "ingat saya" & log lama tetap cocok.
 */
return new class extends Migration
{
    private const ACCOUNT_COLUMNS = ['username', 'password', 'last_login_at', 'last_login_ip', 'remember_token'];

    public function up(): void
    {
        Schema::create('mosque_staff', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mosque_id')->constrained('mosques')->restrictOnDelete();
            $table->string('name');
            // Unik untuk semua masjid: halaman login tidak meminta pilihan masjid.
            $table->string('username', 50)->unique();
            $table->string('password');
            $table->string('phone', 20)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip', 45)->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('activity_logs', function (Blueprint $table) {
            $table->foreignId('mosque_staff_id')->nullable()->after('mosque_id')->constrained('mosque_staff')->nullOnDelete();
        });

        foreach (DB::table('mosques')->orderBy('id')->get() as $mosque) {
            DB::table('mosque_staff')->insert([
                'id' => $mosque->id,
                'mosque_id' => $mosque->id,
                'name' => $mosque->name,
                'username' => $mosque->username,
                'password' => $mosque->password,
                'phone' => $mosque->phone,
                'is_active' => $mosque->is_active,
                'last_login_at' => $mosque->last_login_at,
                'last_login_ip' => $mosque->last_login_ip,
                'remember_token' => $mosque->remember_token,
                'created_at' => $mosque->created_at,
                'updated_at' => $mosque->updated_at,
                'deleted_at' => $mosque->deleted_at,
            ]);
        }
        DB::table('activity_logs')->whereNotNull('mosque_id')->update(['mosque_staff_id' => DB::raw('mosque_id')]);

        Schema::table('mosques', fn(Blueprint $table) => $table->dropUnique(['username']));
        Schema::table('mosques', fn(Blueprint $table) => $table->dropColumn(self::ACCOUNT_COLUMNS));
    }

    /** Hanya petugas pertama tiap masjid yang bisa dikembalikan menjadi akun masjid. */
    public function down(): void
    {
        Schema::table('mosques', function (Blueprint $table) {
            $table->string('username', 50)->nullable()->unique();
            $table->string('password')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip', 45)->nullable();
            $table->rememberToken();
        });

        foreach (DB::table('mosque_staff')->orderBy('id')->get()->unique('mosque_id') as $staff) {
            DB::table('mosques')->where('id', $staff->mosque_id)
                ->update(collect((array) $staff)->only(self::ACCOUNT_COLUMNS)->all());
        }

        Schema::table('activity_logs', fn(Blueprint $table) => $table->dropConstrainedForeignId('mosque_staff_id'));
        Schema::dropIfExists('mosque_staff');
    }
};
