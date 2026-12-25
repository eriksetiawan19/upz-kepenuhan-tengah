<?php

namespace Database\Seeders;

use App\Models\Mosque;
use App\Models\MosqueStaff;
use Illuminate\Database\Seeder;

/** Masjid & akun petugas contoh untuk mencoba login petugas di /login. Data sungguhan dibuat pengurus UPZ (modul Masjid). */
class MosqueSeeder extends Seeder
{
    public function run(): void
    {
        $mosque = Mosque::firstOrCreate(
            ['name' => 'Masjid Contoh'],
            ['address' => 'Kelurahan Kepenuhan Tengah', 'is_active' => true]
        );

        MosqueStaff::firstOrCreate(
            ['username' => 'masjid-contoh'],
            [
                'mosque_id' => $mosque->id,
                'name' => 'Petugas Masjid Contoh',
                'password' => env('MOSQUE_SAMPLE_PASSWORD', 'password'),
                'is_active' => true,
            ]
        );
    }
}
