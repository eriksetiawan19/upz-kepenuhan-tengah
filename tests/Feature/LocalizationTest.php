<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Aplikasi hanya Bahasa Indonesia; hanya pesan validasi Laravel yang memakai file bahasa (lang/id/validation.php). */
class LocalizationTest extends TestCase
{
    public function test_pages_and_validation_messages_use_indonesian(): void
    {
        $this->get('/login')->assertOk()->assertSee('<html lang="id"', false)->assertSee('Selamat datang kembali');

        $this->ajax()->post('/login', [])->assertStatus(422)
            ->assertJsonValidationErrors(['username' => 'Username/email wajib diisi.']);
    }
}
