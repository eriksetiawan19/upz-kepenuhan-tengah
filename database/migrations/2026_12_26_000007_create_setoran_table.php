<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Setoran zakat masjid ke UPZ: satu masjid boleh beberapa kali setor (tahap) dalam satu periode. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('periode', function (Blueprint $table) {
            // Rupiah. 0 = belum diisi pengurus, setoran beras/padi ditolak sampai diisi.
            $table->decimal('harga_fitrah_beras', 15, 0)->default(0)->after('takaran_beras');
            $table->decimal('harga_padi', 15, 0)->default(0)->after('harga_fitrah_beras');
        });

        Schema::create('setoran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_id')->constrained('periode')->restrictOnDelete();
            $table->foreignId('masjid_id')->constrained('masjid')->restrictOnDelete();
            // Nomor urut setoran masjid di periode itu, diisi SetoranService.
            $table->unsignedSmallInteger('tahap');
            $table->date('tanggal');
            // Fitrah berupa beras dicatat per jiwa. Fitrah berupa uang ada di setoran_fitrah.
            $table->unsignedInteger('beras_lk')->default(0);
            $table->unsignedInteger('beras_pr')->default(0);
            $table->unsignedInteger('padi_orang')->default(0);
            $table->decimal('padi_gantang', 10, 2)->default(0);
            // Zakat mal lainnya: tijarah, perhiasan, ternak, dll.
            $table->unsignedInteger('mal_orang')->default(0);
            $table->decimal('mal_nominal', 15, 0)->default(0);
            $table->string('catatan', 500)->nullable();
            $table->string('status', 20)->index();
            $table->string('catatan_verifikasi', 500)->nullable();
            $table->timestamp('diajukan_at')->nullable();
            $table->timestamp('diverifikasi_at')->nullable();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['periode_id', 'masjid_id']);
        });

        Schema::create('setoran_fitrah', function (Blueprint $table) {
            $table->id();
            $table->foreignId('setoran_id')->constrained('setoran')->cascadeOnDelete();
            $table->foreignId('ketentuan_zakat_id')->constrained('ketentuan_zakat')->restrictOnDelete();
            $table->unsignedInteger('jiwa_lk')->default(0);
            $table->unsignedInteger('jiwa_pr')->default(0);
            $table->unique(['setoran_id', 'ketentuan_zakat_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('setoran_fitrah');
        Schema::dropIfExists('setoran');
        Schema::table('periode', fn(Blueprint $table) => $table->dropColumn(['harga_fitrah_beras', 'harga_padi']));
    }
};
