<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Mosque;
use App\Models\MosqueStaff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Login & area akun masjid (guard mosque), terpisah dari pengurus (guard web). */
class MosqueAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRbac();
    }

    private function staff(array $attributes = []): MosqueStaff
    {
        return MosqueStaff::factory()->create($attributes + ['username' => 'al-ikhlas', 'password' => 'secret123']);
    }

    public function test_old_mosque_login_url_redirects_to_shared_login(): void
    {
        $this->get('/m/login')->assertRedirect('/login');
        $this->get('/m/dashboard')->assertRedirect('/login');
    }

    public function test_mosque_can_login_and_logout(): void
    {
        $staff = $this->staff();

        $this->ajax()->post('/login', ['username' => 'al-ikhlas', 'password' => 'secret123'])
            ->assertOk()
            ->assertJsonPath('data.redirect', route('mosque.dashboard.index'));
        $this->assertAuthenticatedAs($staff, 'mosque');
        $this->assertGuest('web');
        $this->assertNotNull($staff->fresh()->last_login_at);
        $this->assertDatabaseHas('activity_logs', ['mosque_staff_id' => $staff->id, 'mosque_id' => $staff->mosque_id, 'user_id' => null, 'action' => 'LOGIN']);

        $this->get('/m/dashboard')->assertOk()->assertSee($staff->name)->assertSee($staff->mosque->name)->assertSee('"page":"mosque_staff"', false)->assertDontSee('"page":"mosque_profile"', false);
        $this->get('/m/profile')->assertOk()->assertSee($staff->mosque->name);

        $this->post('/m/logout')->assertRedirect('/login');
        $this->assertGuest('mosque');
        $this->assertTrue(ActivityLog::where('mosque_staff_id', $staff->id)->where('action', 'LOGOUT')->exists());
    }

    public function test_dashboard_shows_only_own_mosque_profile(): void
    {
        $other = Mosque::factory()->create(['name' => 'Masjid Lain', 'latitude' => 1.1, 'longitude' => 100.5]);
        $mosque = Mosque::factory()->create(['name' => 'Masjid Al-Ikhlas', 'address' => 'Jalan Melati 7', 'chairman_name' => 'Haji Umar']);
        $this->actingAs($this->staff(['mosque_id' => $mosque->id]), 'mosque');

        $this->get('/m/dashboard?mosque_id=' . $other->id)->assertOk()
            ->assertSee('Masjid Al-Ikhlas')->assertSee('Jalan Melati 7')->assertSee('Haji Umar')
            ->assertSee('Lokasi masjid belum diisi. Hubungi pengurus UPZ untuk menambahkannya.')
            ->assertDontSee('id="mosque_map"', false)
            ->assertDontSee('Masjid Lain');

        $mosque->update(['latitude' => 1.0523, 'longitude' => 100.4611]);
        $this->get('/m/dashboard')->assertOk()->assertSee('id="mosque_map"', false)->assertSee('data-lat="1.0523"', false);
    }

    public function test_intended_url_of_other_area_is_ignored(): void
    {
        $this->staff();
        $this->get('/u/dashboard')->assertRedirect('/login');

        $this->ajax()->post('/login', ['username' => 'al-ikhlas', 'password' => 'secret123'])
            ->assertJsonPath('data.redirect', route('mosque.dashboard.index'));
    }

    public function test_intended_url_of_mosque_area_is_opened_after_login(): void
    {
        $this->staff();
        $this->get('/m/staff')->assertRedirect('/login');

        $this->ajax()->post('/login', ['username' => 'al-ikhlas', 'password' => 'secret123'])
            ->assertJsonPath('data.redirect', route('mosque.staff.index'));
        $this->get('/m')->assertRedirect('/m/dashboard');
        $this->withHeaders(['X-Requested-With' => '', 'Accept' => 'text/html'])->get('/m/tidak-ada')->assertNotFound()->assertSee('href="' . url('/m') . '"', false);
    }

    public function test_mosque_cannot_open_admin_area(): void
    {
        $this->actingAs($this->staff(), 'mosque');

        $this->get('/u/dashboard')->assertRedirect('/login');
        $this->ajax()->post('/datatable/user-management/user')->assertUnauthorized();
    }

    public function test_admin_cannot_open_mosque_area(): void
    {
        $this->actingAs($this->root());

        $this->get('/m/dashboard')->assertRedirect('/login');
        $this->get('/login')->assertRedirect(route('dashboard.index'));
    }

    public function test_inactive_mosque_cannot_login(): void
    {
        $this->staff(['is_active' => false]);

        $this->ajax()->post('/login', ['username' => 'al-ikhlas', 'password' => 'secret123'])->assertStatus(403);
        $this->assertGuest('mosque');
    }

    public function test_deactivated_mosque_is_logged_out_on_next_request(): void
    {
        $staff = $this->staff();
        $this->actingAs($staff, 'mosque')->get('/m/dashboard')->assertOk();

        $staff->update(['is_active' => false]);

        $this->get('/m/dashboard')->assertRedirect('/login');
        $this->assertGuest('mosque');
    }

    public function test_locked_after_too_many_failed_attempts(): void
    {
        $this->staff();

        for ($i = 0; $i < 5; $i++) {
            $this->ajax()->post('/login', ['username' => 'al-ikhlas', 'password' => 'wrong'])->assertStatus(422);
        }
        $this->ajax()->post('/login', ['username' => 'al-ikhlas', 'password' => 'secret123'])->assertStatus(429);
        $this->assertGuest('mosque');
    }

    public function test_logged_in_mosque_cannot_open_mosque_login(): void
    {
        $this->actingAs($this->staff(), 'mosque')->get('/login')->assertRedirect(route('mosque.dashboard.index'));
    }

    public function test_mosque_can_change_password(): void
    {
        $staff = $this->staff();
        $this->actingAs($staff, 'mosque');

        $this->ajax()->put('/m/profile/password', [
            'current_password' => 'wrong',
            'password' => 'newsecret123',
            'password_confirmation' => 'newsecret123',
        ])->assertStatus(422)->assertJsonValidationErrors('current_password');

        $this->ajax()->put('/m/profile/password', [
            'current_password' => 'secret123',
            'password' => 'newsecret123',
            'password_confirmation' => 'newsecret123',
        ])->assertOk()->assertJsonPath('status', 'success');

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('newsecret123', $staff->fresh()->password));
        $this->assertDatabaseHas('activity_logs', ['mosque_staff_id' => $staff->id, 'mosque_id' => $staff->mosque_id, 'action' => 'UPDATE']);
    }

    public function test_admin_with_view_all_sees_mosque_logs(): void
    {
        $staff = $this->staff(['name' => 'Ahmad', 'mosque_id' => Mosque::factory()->create(['name' => 'Masjid Al-Ikhlas'])->id]);
        ActivityLog::create(['mosque_staff_id' => $staff->id, 'mosque_id' => $staff->mosque_id, 'action' => 'LOGIN', 'description' => 'Login']);

        $json = $this->actingAs($this->makeUser('Admin UPZ'))->ajax()
            ->post('/datatable/user-management/activity-log', $this->dPayload(['draw' => 1, 'start' => 0, 'length' => 10]))
            ->assertOk()->json();

        $row = collect($json['data'])->firstWhere('name', 'Ahmad');
        $this->assertSame('Masjid Al-Ikhlas · @al-ikhlas', $row['subtitle']);
        foreach (['mosque_id', 'mosque', 'mosque_staff_id', 'mosque_staff'] as $key) {
            $this->assertArrayNotHasKey($key, $row);
        }
    }

    public function test_one_mosque_can_have_multiple_staff_accounts(): void
    {
        $first = $this->staff();
        $second = MosqueStaff::factory()->create(['mosque_id' => $first->mosque_id, 'username' => 'budi', 'password' => 'secret456']);
        $this->assertSame(2, $first->mosque->staff()->count());

        $this->ajax()->post('/login', ['username' => 'budi', 'password' => 'secret456'])->assertOk();
        $this->assertAuthenticatedAs($second, 'mosque');
        $this->assertDatabaseHas('activity_logs', ['mosque_staff_id' => $second->id, 'mosque_id' => $first->mosque_id, 'action' => 'LOGIN']);

        // Menonaktifkan satu petugas tidak memengaruhi petugas lain di masjid yang sama.
        $first->update(['is_active' => false]);
        $this->get('/m/dashboard')->assertOk();
    }

    public function test_staff_of_inactive_mosque_cannot_login(): void
    {
        $this->staff()->mosque->update(['is_active' => false]);

        $this->ajax()->post('/login', ['username' => 'al-ikhlas', 'password' => 'secret123'])->assertStatus(403);
        $this->assertGuest('mosque');
    }

    public function test_staff_is_logged_out_when_mosque_is_deactivated_or_deleted(): void
    {
        foreach ([fn(Mosque $m) => $m->update(['is_active' => false]), fn(Mosque $m) => $m->delete()] as $i => $disable) {
            $staff = $this->staff(['username' => "staff-$i"]);
            $this->actingAs($staff, 'mosque')->get('/m/dashboard')->assertOk();

            $disable($staff->mosque);
            // Request sungguhan memuat ulang akun dari DB; actingAs memakai objek yang sama.
            $staff->unsetRelation('mosque');

            $this->get('/m/dashboard')->assertRedirect('/login');
            $this->assertGuest('mosque');
        }
    }
}
