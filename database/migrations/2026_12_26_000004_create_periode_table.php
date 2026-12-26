<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Periode zakat fitrah: satu baris = satu Ramadan. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('periode', function (Blueprint $table) {
            $table->id();
            // Keunikan (di antara periode yang belum dihapus) dijaga PeriodeRequest.
            $table->unsignedSmallInteger('tahun_hijriah')->index();
            $table->date('tanggal_buka');
            $table->date('tanggal_tutup');
            // Takaran beras (kg) per jiwa. Ketentuan berupa uang ada di ketentuan_zakat.
            $table->decimal('takaran_beras', 10, 2)->default(2.5);
            $table->string('status', 20)->default('draft')->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('periode');
    }
};
