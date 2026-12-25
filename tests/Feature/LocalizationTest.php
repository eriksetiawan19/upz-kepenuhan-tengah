<?php

namespace Tests\Feature;

use Database\Seeders\PermissionGroupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Aplikasi hanya Bahasa Indonesia, tetapi teks tetap lewat kunci terjemahan (lang/id).
 * Kunci yang dipakai kode harus ada, agar tidak tampil sebagai "app.Xxx".
 */
class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_use_indonesian(): void
    {
        $this->get('/login')->assertOk()->assertSee('<html lang="id"', false)->assertSee('Selamat datang kembali');
    }

    /** Setiap __('app.X') di kode punya terjemahan di lang/id/app.php. */
    public function test_every_app_key_used_in_code_is_translated(): void
    {
        $translations = require lang_path('id/app.php');
        $missing = [];

        foreach ([app_path(), resource_path('views')] as $dir) {
            foreach (File::allFiles($dir) as $file) {
                preg_match_all("/__\\('app\\.((?:[^'\\\\]|\\\\.)+)'/", $file->getContents(), $matches);
                foreach ($matches[1] as $key) {
                    $key = stripslashes($key);
                    if (!array_key_exists($key, $translations)) {
                        $missing[] = $key . ' (' . $file->getRelativePathname() . ')';
                    }
                }
            }
        }

        $this->assertSame([], array_values(array_unique($missing)), 'Kunci lang/id/app.php belum ada');
    }

    /** Semua permission di seeder punya terjemahan. */
    public function test_every_permission_is_translated(): void
    {
        $translations = require lang_path('id/permission.php');

        foreach (PermissionGroupSeeder::groups() as $group) {
            $this->assertArrayHasKey($group['group_name'], $translations);
            foreach ($group['permissions'] as $permission) {
                $this->assertArrayHasKey($permission['description'], $translations);
            }
        }
    }
}
