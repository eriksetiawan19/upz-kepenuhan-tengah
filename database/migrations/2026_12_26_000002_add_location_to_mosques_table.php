<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Titik lokasi masjid di peta (opsional; keduanya terisi atau keduanya kosong). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mosques', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable()->after('rt_rw');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
        });
    }

    public function down(): void
    {
        Schema::table('mosques', fn(Blueprint $table) => $table->dropColumn(['latitude', 'longitude']));
    }
};
