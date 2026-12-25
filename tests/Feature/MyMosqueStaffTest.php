<?php

namespace Tests\Feature;

use App\Helpers\SecurityHelper;
use App\Models\Mosque;
use App\Models\MosqueStaff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Petugas mengelola akun petugas di masjidnya sendiri (/m/staff). */
class MyMosqueStaffTest extends TestCase
{
    use RefreshDatabase;

    private MosqueStaff $me;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRbac();
        $this->me = MosqueStaff::factory()->create(['name' => 'Ahmad', 'username' => 'ahmad', 'password' => 'secret123']);
    }

    private function url(MosqueStaff $staff, string $suffix = ''): string
    {
        return '/m/staff/' . SecurityHelper::encode($staff->id) . $suffix;
    }

    public function test_only_mosque_guard_can_open(): void
    {
        $this->get('/m/staff')->assertRedirect('/login');
        $this->actingAs($this->root())->ajax()->post('/m/staff/datatable')->assertUnauthorized();
    }

    public function test_staff_can_manage_staff_of_own_mosque(): void
    {
        $this->actingAs($this->me, 'mosque');
        $this->get('/m/staff')->assertOk()->assertSee('Petugas Masjid');

        // mosque_id dari request diabaikan.
        $other = Mosque::factory()->create();
        $data = ['mosque_id' => SecurityHelper::encode($other->id), 'name' => 'Budi', 'username' => 'budi', 'password' => 'secret123', 'is_active' => 1];
        $this->ajax()->post('/m/staff', ['username' => 'ahmad'] + $data)->assertStatus(422)->assertJsonValidationErrors('username');
        $this->ajax()->post('/m/staff', $data)->assertOk();
        $budi = MosqueStaff::where('username', 'budi')->firstOrFail();
        $this->assertSame($this->me->mosque_id, $budi->mosque_id);
        $this->assertDatabaseHas('activity_logs', ['mosque_staff_id' => $this->me->id, 'action' => 'INSERT', 'description' => 'Created mosque staff budi']);

        $this->ajax()->get($this->url($budi))->assertOk()->assertJsonPath('data.name', 'Budi')->assertJsonMissingPath('data.password');
        $this->ajax()->put($this->url($budi), ['name' => 'Budi Baru', 'is_active' => 0] + $data)->assertOk();
        $budi->refresh();
        $this->assertSame(['Budi Baru', false, $this->me->mosque_id], [$budi->name, $budi->is_active, $budi->mosque_id]);

        $this->ajax()->put($this->url($budi, '/reset-password'), ['password' => 'newpass123', 'password_confirmation' => 'newpass123'])->assertOk();
        $this->assertTrue(Hash::check('newpass123', $budi->fresh()->password));

        $this->ajax()->delete($this->url($budi))->assertOk();
        $this->assertSoftDeleted($budi);
    }

    public function test_staff_of_other_mosque_is_not_accessible(): void
    {
        $other = MosqueStaff::factory()->create(['name' => 'Orang Lain', 'username' => 'lain']);
        $password = $other->password;
        $this->actingAs($this->me, 'mosque')->ajax();

        $this->get($this->url($other))->assertNotFound();
        $this->put($this->url($other), ['name' => 'X', 'username' => 'lain', 'is_active' => 1])->assertNotFound();
        $this->put($this->url($other, '/reset-password'), ['password' => 'newpass123', 'password_confirmation' => 'newpass123'])->assertNotFound();
        $this->delete($this->url($other))->assertNotFound();
        $this->assertSame(['Orang Lain', $password], [$other->fresh()->name, $other->fresh()->password]);

        $rows = $this->post('/m/staff/datatable', $this->dPayload(['draw' => 1, 'start' => 0, 'length' => 10]))->assertOk()->json('data');
        $this->assertSame(['Ahmad'], array_column($rows, 'name'));
        $this->assertTrue($rows[0]['is_self']);
        $this->assertStringNotContainsString('delete-data', $rows[0]['dropdown_item']);
        $this->assertSame((string) $this->me->id, SecurityHelper::decode($rows[0]['id']));
        $this->assertArrayNotHasKey('mosque_id', $rows[0]);
    }

    public function test_staff_cannot_lock_out_own_account(): void
    {
        $this->actingAs($this->me, 'mosque')->ajax();

        $this->put($this->url($this->me), ['name' => 'Ahmad', 'username' => 'ahmad', 'is_active' => 0])->assertStatus(409);
        $this->put($this->url($this->me, '/reset-password'), ['password' => 'newpass123', 'password_confirmation' => 'newpass123'])->assertStatus(409);
        $this->delete($this->url($this->me))->assertStatus(409);
        $this->put($this->url($this->me), ['name' => 'Ahmad Baru', 'username' => 'ahmad', 'is_active' => 1])->assertOk();

        $fresh = $this->me->fresh();
        $this->assertSame(['Ahmad Baru', true], [$fresh->name, $fresh->is_active]);
        $this->assertTrue(Hash::check('secret123', $fresh->password));
    }
}
