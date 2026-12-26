<?php

namespace Tests\Feature;

use App\Models\LogAktivitas;
use App\Models\Masjid;
use App\Models\PetugasMasjid;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Login & area akun masjid (guard masjid), terpisah dari pengurus (guard web). */
class MasjidAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRbac();
    }

    private function petugas(array $attributes = []): PetugasMasjid
    {
        return PetugasMasjid::factory()->create($attributes + ['username' => 'al-ikhlas', 'password' => 'secret123']);
    }

    public function test_old_masjid_login_url_redirects_to_shared_login(): void
    {
        $this->get('/m/login')->assertRedirect('/login');
        $this->get('/m/dashboard')->assertRedirect('/login');
    }

    public function test_masjid_can_login_and_logout(): void
    {
        $petugas = $this->petugas();

        $this->ajax()->post('/login', ['username' => 'al-ikhlas', 'password' => 'secret123'])
            ->assertOk()
            ->assertJsonPath('data.redirect', route('masjid.dashboard.index'));
        $this->assertAuthenticatedAs($petugas, 'masjid');
        $this->assertGuest('web');
        $this->assertNotNull($petugas->fresh()->last_login_at);
        $this->assertDatabaseHas('log_aktivitas', ['petugas_masjid_id' => $petugas->id, 'masjid_id' => $petugas->masjid_id, 'user_id' => null, 'action' => 'LOGIN']);

        $this->get('/m/dashboard')->assertOk()->assertSee($petugas->name)->assertSee($petugas->masjid->name)->assertSee('"page":"petugas_masjid"', false)->assertDontSee('"page":"masjid_profil"', false);
        $this->get('/m/profil')->assertOk()->assertSee($petugas->masjid->name);

        $this->post('/m/logout')->assertRedirect('/login');
        $this->assertGuest('masjid');
        $this->assertTrue(LogAktivitas::where('petugas_masjid_id', $petugas->id)->where('action', 'LOGOUT')->exists());
    }

    public function test_dashboard_shows_only_own_masjid_profile(): void
    {
        $other = Masjid::factory()->create(['name' => 'Masjid Lain', 'latitude' => 1.1, 'longitude' => 100.5]);
        $masjid = Masjid::factory()->create(['name' => 'Masjid Al-Ikhlas', 'alamat' => 'Jalan Melati 7', 'ketua_takmir' => 'Haji Umar']);
        $this->actingAs($this->petugas(['masjid_id' => $masjid->id]), 'masjid');

        $this->get('/m/dashboard?masjid_id=' . $other->id)->assertOk()
            ->assertSee('Masjid Al-Ikhlas')->assertSee('Jalan Melati 7')->assertSee('Haji Umar')
            ->assertSee('Lokasi masjid belum diisi. Hubungi pengurus UPZ untuk menambahkannya.')
            ->assertDontSee('id="masjid_map"', false)
            ->assertDontSee('Masjid Lain');

        $masjid->update(['latitude' => 1.0523, 'longitude' => 100.4611]);
        $this->get('/m/dashboard')->assertOk()->assertSee('id="masjid_map"', false)->assertSee('data-lat="1.0523"', false);
    }

    public function test_intended_url_of_other_area_is_ignored(): void
    {
        $this->petugas();
        $this->get('/u/dashboard')->assertRedirect('/login');

        $this->ajax()->post('/login', ['username' => 'al-ikhlas', 'password' => 'secret123'])
            ->assertJsonPath('data.redirect', route('masjid.dashboard.index'));
    }

    public function test_intended_url_of_masjid_area_is_opened_after_login(): void
    {
        $this->petugas();
        $this->get('/m/petugas')->assertRedirect('/login');

        $this->ajax()->post('/login', ['username' => 'al-ikhlas', 'password' => 'secret123'])
            ->assertJsonPath('data.redirect', route('masjid.petugas.index'));
        $this->get('/m')->assertRedirect('/m/dashboard');
        $this->withHeaders(['X-Requested-With' => '', 'Accept' => 'text/html'])->get('/m/tidak-ada')->assertNotFound()->assertSee('href="' . url('/m') . '"', false);
    }

    public function test_masjid_cannot_open_admin_area(): void
    {
        $this->actingAs($this->petugas(), 'masjid');

        $this->get('/u/dashboard')->assertRedirect('/login');
        $this->ajax()->post('/datatable/pengguna/user')->assertUnauthorized();
    }

    public function test_admin_cannot_open_masjid_area(): void
    {
        $this->actingAs($this->root());

        $this->get('/m/dashboard')->assertRedirect('/login');
        $this->get('/login')->assertRedirect(route('dashboard.index'));
    }

    public function test_inactive_masjid_cannot_login(): void
    {
        $this->petugas(['is_active' => false]);

        $this->ajax()->post('/login', ['username' => 'al-ikhlas', 'password' => 'secret123'])->assertStatus(403);
        $this->assertGuest('masjid');
    }

    public function test_deactivated_masjid_is_logged_out_on_next_request(): void
    {
        $petugas = $this->petugas();
        $this->actingAs($petugas, 'masjid')->get('/m/dashboard')->assertOk();

        $petugas->update(['is_active' => false]);

        $this->get('/m/dashboard')->assertRedirect('/login');
        $this->assertGuest('masjid');
    }

    public function test_locked_after_too_many_failed_attempts(): void
    {
        $this->petugas();

        for ($i = 0; $i < 5; $i++) {
            $this->ajax()->post('/login', ['username' => 'al-ikhlas', 'password' => 'wrong'])->assertStatus(422);
        }
        $this->ajax()->post('/login', ['username' => 'al-ikhlas', 'password' => 'secret123'])->assertStatus(429);
        $this->assertGuest('masjid');
    }

    public function test_logged_in_masjid_cannot_open_masjid_login(): void
    {
        $this->actingAs($this->petugas(), 'masjid')->get('/login')->assertRedirect(route('masjid.dashboard.index'));
    }

    public function test_masjid_can_change_password(): void
    {
        $petugas = $this->petugas();
        $this->actingAs($petugas, 'masjid');

        $this->ajax()->put('/m/profil/password', [
            'current_password' => 'wrong',
            'password' => 'newsecret123',
            'password_confirmation' => 'newsecret123',
        ])->assertStatus(422)->assertJsonValidationErrors('current_password');

        $this->ajax()->put('/m/profil/password', [
            'current_password' => 'secret123',
            'password' => 'newsecret123',
            'password_confirmation' => 'newsecret123',
        ])->assertOk()->assertJsonPath('status', 'success');

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('newsecret123', $petugas->fresh()->password));
        $this->assertDatabaseHas('log_aktivitas', ['petugas_masjid_id' => $petugas->id, 'masjid_id' => $petugas->masjid_id, 'action' => 'UPDATE']);
    }

    public function test_admin_with_view_all_sees_masjid_logs(): void
    {
        $petugas = $this->petugas(['name' => 'Ahmad', 'masjid_id' => Masjid::factory()->create(['name' => 'Masjid Al-Ikhlas'])->id]);
        LogAktivitas::create(['petugas_masjid_id' => $petugas->id, 'masjid_id' => $petugas->masjid_id, 'action' => 'LOGIN', 'description' => 'Login']);

        $json = $this->actingAs($this->makeUser('Admin UPZ'))->ajax()
            ->post('/datatable/pengguna/log-aktivitas', $this->dPayload(['draw' => 1, 'start' => 0, 'length' => 10]))
            ->assertOk()->json();

        $row = collect($json['data'])->firstWhere('name', 'Ahmad');
        $this->assertSame('Masjid Al-Ikhlas · @al-ikhlas', $row['subtitle']);
        foreach (['masjid_id', 'masjid', 'petugas_masjid_id', 'petugas_masjid'] as $key) {
            $this->assertArrayNotHasKey($key, $row);
        }
    }

    public function test_one_masjid_can_have_multiple_petugas_accounts(): void
    {
        $first = $this->petugas();
        $second = PetugasMasjid::factory()->create(['masjid_id' => $first->masjid_id, 'username' => 'budi', 'password' => 'secret456']);
        $this->assertSame(2, $first->masjid->petugas()->count());

        $this->ajax()->post('/login', ['username' => 'budi', 'password' => 'secret456'])->assertOk();
        $this->assertAuthenticatedAs($second, 'masjid');
        $this->assertDatabaseHas('log_aktivitas', ['petugas_masjid_id' => $second->id, 'masjid_id' => $first->masjid_id, 'action' => 'LOGIN']);

        // Menonaktifkan satu petugas tidak memengaruhi petugas lain di masjid yang sama.
        $first->update(['is_active' => false]);
        $this->get('/m/dashboard')->assertOk();
    }

    public function test_petugas_of_inactive_masjid_cannot_login(): void
    {
        $this->petugas()->masjid->update(['is_active' => false]);

        $this->ajax()->post('/login', ['username' => 'al-ikhlas', 'password' => 'secret123'])->assertStatus(403);
        $this->assertGuest('masjid');
    }

    public function test_petugas_is_logged_out_when_masjid_is_deactivated_or_deleted(): void
    {
        foreach ([fn(Masjid $m) => $m->update(['is_active' => false]), fn(Masjid $m) => $m->delete()] as $i => $disable) {
            $petugas = $this->petugas(['username' => "petugas-$i"]);
            $this->actingAs($petugas, 'masjid')->get('/m/dashboard')->assertOk();

            $disable($petugas->masjid);
            // Request sungguhan memuat ulang akun dari DB; actingAs memakai objek yang sama.
            $petugas->unsetRelation('masjid');

            $this->get('/m/dashboard')->assertRedirect('/login');
            $this->assertGuest('masjid');
        }
    }
}
