<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Pembagian zakat ke asnaf: persentase per periode, dan jumlah penerima per masjid. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('periode', function (Blueprint $table) {
            // Terisi = pembagian sudah ditetapkan dan terkunci.
            $table->timestamp('pembagian_ditetapkan_at')->nullable()->after('harga_padi');
        });

        Schema::create('asnaf', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_id')->constrained('periode')->restrictOnDelete();
            $table->string('name', 100);
            // Persentase dari total zakat fitrah dan dari total zakat mal.
            $table->decimal('persen_fitrah', 5, 2)->default(0);
            $table->decimal('persen_mal', 5, 2)->default(0);
            // Bagian jatah yang diberikan sebagai voucher oleh UPZ; sisanya tunai, dibayar masjid.
            $table->decimal('persen_voucher', 5, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('mustahik', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asnaf_id')->constrained('asnaf')->cascadeOnDelete();
            $table->foreignId('masjid_id')->constrained('masjid')->restrictOnDelete();
            $table->unsignedInteger('jumlah');
            $table->timestamps();
            $table->unique(['asnaf_id', 'masjid_id']);
        });

        // Periode yang sudah ada mendapat persentase lembar rekapitulasi 1447 H (sama dengan Asnaf::DEFAULTS).
        foreach (DB::table('periode')->pluck('id') as $periodeId) {
            foreach ([['Fakir', 30, 15, 100], ['Miskin', 70, 49, 100], ['Amil', 0, 8, 0], ['Sabilillah', 0, 8, 0]] as [$name, $fitrah, $mal, $voucher]) {
                DB::table('asnaf')->insert([
                    'periode_id' => $periodeId, 'name' => $name, 'persen_fitrah' => $fitrah, 'persen_mal' => $mal, 'persen_voucher' => $voucher,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mustahik');
        Schema::dropIfExists('asnaf');
        Schema::table('periode', fn(Blueprint $table) => $table->dropColumn('pembagian_ditetapkan_at'));
    }
};
