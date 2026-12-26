<?php

namespace Tests\Feature;

use App\Helpers\SecurityHelper;
use App\Models\Masjid;
use App\Models\PetugasMasjid;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Petugas mengelola akun petugas di masjidnya sendiri (/m/petugas). */
class MyPetugasMasjidTest extends TestCase
{
    use RefreshDatabase;

    private PetugasMasjid $me;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRbac();
        $this->me = PetugasMasjid::factory()->create(['name' => 'Ahmad', 'username' => 'ahmad', 'password' => 'secret123']);
    }

    private function url(PetugasMasjid $petugas, string $suffix = ''): string
    {
        return '/m/petugas/' . SecurityHelper::encode($petugas->id) . $suffix;
    }

    public function test_only_masjid_guard_can_open(): void
    {
        $this->get('/m/petugas')->assertRedirect('/login');
        $this->actingAs($this->root())->ajax()->post('/m/petugas/datatable')->assertUnauthorized();
    }

    public function test_petugas_can_manage_petugas_of_own_masjid(): void
    {
        $this->actingAs($this->me, 'masjid');
        $this->get('/m/petugas')->assertOk()->assertSee('Petugas Masjid');

        // masjid_id dari request diabaikan.
        $other = Masjid::factory()->create();
        $data = ['masjid_id' => SecurityHelper::encode($other->id), 'name' => 'Budi', 'username' => 'budi', 'password' => 'secret123', 'is_active' => 1];
        $this->ajax()->post('/m/petugas', ['username' => 'ahmad'] + $data)->assertStatus(422)->assertJsonValidationErrors('username');
        $this->ajax()->post('/m/petugas', $data)->assertOk();
        $budi = PetugasMasjid::where('username', 'budi')->firstOrFail();
        $this->assertSame($this->me->masjid_id, $budi->masjid_id);
        $this->assertDatabaseHas('log_aktivitas', ['petugas_masjid_id' => $this->me->id, 'action' => 'INSERT', 'description' => 'Created mosque staff budi']);

        $this->ajax()->get($this->url($budi))->assertOk()->assertJsonPath('data.name', 'Budi')->assertJsonMissingPath('data.password');
        $this->ajax()->put($this->url($budi), ['name' => 'Budi Baru', 'is_active' => 0] + $data)->assertOk();
        $budi->refresh();
        $this->assertSame(['Budi Baru', false, $this->me->masjid_id], [$budi->name, $budi->is_active, $budi->masjid_id]);

        $this->ajax()->put($this->url($budi, '/reset-password'), ['password' => 'newpass123', 'password_confirmation' => 'newpass123'])->assertOk();
        $this->assertTrue(Hash::check('newpass123', $budi->fresh()->password));

        $this->ajax()->delete($this->url($budi))->assertOk();
        $this->assertSoftDeleted($budi);
    }

    public function test_petugas_of_other_masjid_is_not_accessible(): void
    {
        $other = PetugasMasjid::factory()->create(['name' => 'Orang Lain', 'username' => 'lain']);
        $password = $other->password;
        $this->actingAs($this->me, 'masjid')->ajax();

        $this->get($this->url($other))->assertNotFound();
        $this->put($this->url($other), ['name' => 'X', 'username' => 'lain', 'is_active' => 1])->assertNotFound();
        $this->put($this->url($other, '/reset-password'), ['password' => 'newpass123', 'password_confirmation' => 'newpass123'])->assertNotFound();
        $this->delete($this->url($other))->assertNotFound();
        $this->assertSame(['Orang Lain', $password], [$other->fresh()->name, $other->fresh()->password]);

        $rows = $this->post('/m/petugas/datatable', $this->dPayload(['draw' => 1, 'start' => 0, 'length' => 10]))->assertOk()->json('data');
        $this->assertSame(['Ahmad'], array_column($rows, 'name'));
        $this->assertTrue($rows[0]['is_self']);
        $this->assertStringNotContainsString('delete-data', $rows[0]['dropdown_item']);
        $this->assertSame((string) $this->me->id, SecurityHelper::decode($rows[0]['id']));
        $this->assertArrayNotHasKey('masjid_id', $rows[0]);
    }

    public function test_petugas_cannot_lock_out_own_account(): void
    {
        $this->actingAs($this->me, 'masjid')->ajax();

        $this->put($this->url($this->me), ['name' => 'Ahmad', 'username' => 'ahmad', 'is_active' => 0])->assertStatus(409);
        $this->put($this->url($this->me, '/reset-password'), ['password' => 'newpass123', 'password_confirmation' => 'newpass123'])->assertStatus(409);
        $this->delete($this->url($this->me))->assertStatus(409);
        $this->put($this->url($this->me), ['name' => 'Ahmad Baru', 'username' => 'ahmad', 'is_active' => 1])->assertOk();

        $fresh = $this->me->fresh();
        $this->assertSame(['Ahmad Baru', true], [$fresh->name, $fresh->is_active]);
        $this->assertTrue(Hash::check('secret123', $fresh->password));
    }
}
