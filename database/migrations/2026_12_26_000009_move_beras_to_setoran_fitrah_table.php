<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Fitrah beras dicatat per ketentuan (tipe beras) dan dinilai dengan harga ketentuan itu, bukan satu harga untuk semua. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('setoran_fitrah', function (Blueprint $table) {
            // jiwa_lk/jiwa_pr = dibayar uang, beras_lk/beras_pr = dibayar beras.
            $table->unsignedInteger('beras_lk')->default(0);
            $table->unsignedInteger('beras_pr')->default(0);
        });

        // Tipe beras setoran lama tidak diketahui: masukkan ke ketentuan termurah di periodenya.
        foreach (DB::table('setoran')->whereRaw('beras_lk + beras_pr > 0')->get() as $setoran) {
            $ketentuanId = DB::table('ketentuan_zakat')->where('periode_id', $setoran->periode_id)->orderBy('harga_per_kg')->orderBy('id')->value('id');
            DB::table('setoran_fitrah')->updateOrInsert(
                ['setoran_id' => $setoran->id, 'ketentuan_zakat_id' => $ketentuanId],
                ['beras_lk' => $setoran->beras_lk, 'beras_pr' => $setoran->beras_pr],
            );
        }

        Schema::table('setoran', fn(Blueprint $table) => $table->dropColumn(['beras_lk', 'beras_pr']));
        Schema::table('periode', fn(Blueprint $table) => $table->dropColumn('harga_fitrah_beras'));
    }

    /** Harga fitrah beras lama tidak bisa dikembalikan, kembali ke 0 (belum diisi). */
    public function down(): void
    {
        Schema::table('periode', fn(Blueprint $table) => $table->decimal('harga_fitrah_beras', 15, 0)->default(0)->after('takaran_beras'));
        Schema::table('setoran', function (Blueprint $table) {
            $table->unsignedInteger('beras_lk')->default(0)->after('tanggal');
            $table->unsignedInteger('beras_pr')->default(0)->after('beras_lk');
        });

        $jumlah = DB::table('setoran_fitrah')->groupBy('setoran_id')->selectRaw('setoran_id, SUM(beras_lk) AS lk, SUM(beras_pr) AS pr')->get();
        foreach ($jumlah as $baris) {
            DB::table('setoran')->where('id', $baris->setoran_id)->update(['beras_lk' => $baris->lk, 'beras_pr' => $baris->pr]);
        }

        Schema::table('setoran_fitrah', fn(Blueprint $table) => $table->dropColumn(['beras_lk', 'beras_pr']));
    }
};
