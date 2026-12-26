<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Ketentuan zakat per periode (mis. harga per kg menurut jenis beras). Milik periode, agar laporan lama tidak ikut berubah. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ketentuan_zakat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_id')->constrained('periode')->restrictOnDelete();
            $table->string('name', 100);
            $table->string('description')->nullable();
            // Rupiah per kg. Harga per jiwa tidak disimpan, dihitung Periode::pricePerPerson().
            $table->decimal('harga_per_kg', 15, 0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ketentuan_zakat');
    }
};
