<?php

namespace Database\Seeders;

use App\Models\Masjid;
use App\Models\PetugasMasjid;
use Illuminate\Database\Seeder;

/** Masjid & akun petugas contoh untuk mencoba login petugas di /login. Data sungguhan dibuat pengurus UPZ (modul Masjid). */
class MasjidSeeder extends Seeder
{
    public function run(): void
    {
        $masjid = Masjid::firstOrCreate(
            ['name' => 'Masjid Contoh'],
            ['alamat' => 'Kelurahan Kepenuhan Tengah', 'is_active' => true]
        );

        PetugasMasjid::firstOrCreate(
            ['username' => 'masjid-contoh'],
            [
                'masjid_id' => $masjid->id,
                'name' => 'Petugas Masjid Contoh',
                'password' => env('MASJID_SAMPLE_PASSWORD', 'password'),
                'is_active' => true,
            ]
        );
    }
}
