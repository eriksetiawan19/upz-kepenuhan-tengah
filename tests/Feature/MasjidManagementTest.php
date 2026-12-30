<?php

namespace Tests\Feature;

use App\Helpers\SecurityHelper;
use App\Models\LogAktivitas;
use App\Models\Masjid;
use App\Models\PetugasMasjid;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Pengurus UPZ mengelola masjid (/u/masjid) dan akun petugasnya (/u/petugas-masjid). */
class MasjidManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRbac();
    }

    private function table(string $name, array $params = []): array
    {
        return $this->ajax()->post("/datatable/master/$name", $this->dPayload($params + ['draw' => 1, 'start' => 0, 'length' => 10]))
            ->assertOk()->json('data');
    }

    public function test_access_follows_permission_and_guard(): void
    {
        $this->actingAs($this->makeUser('Operator'));
        $this->get('/u/masjid')->assertForbidden();
        $this->get('/u/petugas-masjid')->assertForbidden();
        $this->ajax()->post('/u/masjid', ['name' => 'X'])->assertForbidden();
        $this->ajax()->post('/datatable/master/petugas-masjid')->assertForbidden();
        // Operator boleh memilih masjid untuk menginput laporan (pelaporan.view).
        $this->ajax()->get('/select2/masjid')->assertOk();

        // Halaman pengurus tetap memakai guard web walau modulnya bernama masjid.
        $admin = $this->makeUser('Admin UPZ');
        $this->actingAs($admin);
        $this->get('/u/masjid')->assertOk()->assertSee($admin->name)->assertSee('"page":"petugas_masjid"', false);
        $this->get('/u/petugas-masjid')->assertOk();

        // Tautan dari halaman Masjid mengisi filter; id tanpa kutip karena jQuery .data() tidak mem-parse string JSON.
        $id = SecurityHelper::encode(Masjid::factory()->create()->id, false);
        $this->get("/u/petugas-masjid?masjid=$id")->assertOk()->assertSee('data-selected="' . $id . '"', false);
    }

    public function test_petugas_masjid_cannot_open_management_pages(): void
    {
        $this->actingAs(PetugasMasjid::factory()->create(), 'masjid');

        $this->get('/u/masjid')->assertRedirect('/login');
        $this->ajax()->post('/u/petugas-masjid')->assertUnauthorized();
    }

    public function test_masjid_crud(): void
    {
        $admin = $this->makeUser('Admin UPZ');
        $this->actingAs($admin);

        $this->ajax()->post('/u/masjid', ['name' => '', 'phone' => '0812'])->assertStatus(422)->assertJsonValidationErrors(['name', 'phone']);
        $this->ajax()->post('/u/masjid', ['name' => 'Masjid Nurul Huda', 'phone' => '+6281234567890', 'is_active' => 1])->assertOk();
        $masjid = Masjid::where('name', 'Masjid Nurul Huda')->firstOrFail();
        $id = SecurityHelper::encode($masjid->id);
        $this->assertDatabaseHas('log_aktivitas', ['user_id' => $admin->id, 'masjid_id' => null, 'action' => 'INSERT']);

        $this->ajax()->post('/u/masjid', ['name' => 'Masjid Nurul Huda'])->assertStatus(422)->assertJsonValidationErrors('name');
        $this->ajax()->get("/u/masjid/$id")->assertOk()->assertJsonPath('data.phone', '+6281234567890');
        $this->ajax()->put("/u/masjid/$id", ['name' => 'Masjid Nurul Huda', 'rt_rw' => '001/002'])->assertOk();
        $this->assertSame('001/002', $masjid->fresh()->rt_rw);
        $this->assertFalse($masjid->fresh()->is_active); // switch tidak dicentang → nonaktif

        $this->ajax()->delete("/u/masjid/$id")->assertOk();
        $this->assertSoftDeleted($masjid);
        // Nama masjid yang sudah dihapus boleh dipakai lagi.
        $this->ajax()->post('/u/masjid', ['name' => 'Masjid Nurul Huda'])->assertOk();
    }

    public function test_masjid_location_is_optional_but_must_be_complete(): void
    {
        $this->actingAs($this->makeUser('Admin UPZ'));

        $this->ajax()->post('/u/masjid', ['name' => 'A', 'latitude' => '1.05'])->assertStatus(422)
            ->assertJsonValidationErrors(['longitude' => 'wajib diisi bila latitude diisi']);
        $this->ajax()->post('/u/masjid', ['name' => 'A', 'latitude' => '91', 'longitude' => 'x'])->assertStatus(422)->assertJsonValidationErrors(['latitude', 'longitude']);
        $this->ajax()->post('/u/masjid', ['name' => 'Tanpa Lokasi', 'latitude' => '', 'longitude' => ''])->assertOk();
        $this->ajax()->post('/u/masjid', ['name' => 'Dengan Lokasi', 'latitude' => '1.0523456', 'longitude' => '100.4611234'])->assertOk();

        $masjid = Masjid::where('name', 'Dengan Lokasi')->firstOrFail();
        $id = SecurityHelper::encode($masjid->id);
        $this->ajax()->get("/u/masjid/$id")->assertJsonPath('data.latitude', 1.0523456)->assertJsonPath('data.longitude', 100.4611234);

        $this->get('/u/masjid/peta')->assertOk()->assertSee('Dengan Lokasi')->assertDontSee('Tanpa Lokasi')->assertSee('1 dari 2 masjid');

        // Lokasi bisa dikosongkan lagi.
        $this->ajax()->put("/u/masjid/$id", ['name' => 'Dengan Lokasi', 'latitude' => '', 'longitude' => ''])->assertOk();
        $this->assertNull($masjid->fresh()->latitude);

        $this->actingAs($this->makeUser('Operator'))->get('/u/masjid/peta')->assertForbidden();
    }

    public function test_masjid_with_petugas_cannot_be_deleted(): void
    {
        $petugas = PetugasMasjid::factory()->create();
        $this->actingAs($this->makeUser('Admin UPZ'));
        $id = SecurityHelper::encode($petugas->masjid_id);

        $this->ajax()->delete("/u/masjid/$id")->assertStatus(409);
        $this->assertNotSoftDeleted($petugas->masjid);

        $petugas->delete();
        $this->ajax()->delete("/u/masjid/$id")->assertOk();
    }

    public function test_petugas_crud_and_reset_password(): void
    {
        [$first, $second] = Masjid::factory()->count(2)->create()->all();
        $this->actingAs($this->makeUser('Admin UPZ'));
        $data = ['masjid_id' => SecurityHelper::encode($first->id, false), 'name' => 'Ahmad', 'username' => 'ahmad', 'password' => 'secret123', 'is_active' => 1];

        // Id masjid mentah, masjid terhapus, dan password pendek ditolak.
        $this->ajax()->post('/u/petugas-masjid', ['masjid_id' => (string) $first->id] + $data)->assertStatus(422)->assertJsonValidationErrors('masjid_id');
        $trashed = Masjid::factory()->create(['deleted_at' => now()]);
        $this->ajax()->post('/u/petugas-masjid', ['masjid_id' => SecurityHelper::encode($trashed->id)] + $data)->assertStatus(422)->assertJsonValidationErrors('masjid_id');
        $this->ajax()->post('/u/petugas-masjid', ['password' => 'short'] + $data)->assertStatus(422)->assertJsonValidationErrors('password');

        $this->ajax()->post('/u/petugas-masjid', $data)->assertOk();
        $this->ajax()->post('/u/petugas-masjid', $data)->assertStatus(422)->assertJsonValidationErrors('username');
        $this->ajax()->post('/u/petugas-masjid', ['name' => 'Budi', 'username' => 'budi'] + $data)->assertOk();
        $this->assertSame(2, $first->petugas()->count());

        $petugas = PetugasMasjid::where('username', 'ahmad')->firstOrFail();
        $id = SecurityHelper::encode($petugas->id);
        $this->ajax()->get("/u/petugas-masjid/$id")->assertOk()
            ->assertJsonPath('data.masjid_id', SecurityHelper::encode($first->id, false))
            ->assertJsonMissingPath('data.password');

        $this->ajax()->put("/u/petugas-masjid/$id", ['masjid_id' => SecurityHelper::encode($second->id), 'is_active' => 1, 'password' => 'ignored123'] + $data)->assertOk();
        $this->assertSame($second->id, $petugas->fresh()->masjid_id);
        $log = LogAktivitas::where('description', 'Updated mosque staff ahmad')->firstOrFail();
        $this->assertSame($second->name, $log->data['new']['masjid']);

        $this->ajax()->put("/u/petugas-masjid/$id/reset-password", ['password' => 'newpass123', 'password_confirmation' => 'newpass123'])->assertOk();
        $this->assertTrue(Hash::check('newpass123', $petugas->fresh()->password));

        $this->ajax()->delete("/u/petugas-masjid/$id")->assertOk();
        $this->assertSoftDeleted($petugas);
    }

    /** Login satu halaman: username pengurus & petugas tidak boleh sama. */
    public function test_username_is_unique_across_users_and_petugas(): void
    {
        $this->actingAs($this->makeUser('Admin UPZ', ['username' => 'admin1']));
        $petugas = PetugasMasjid::factory()->create(['username' => 'ahmad']);
        $role = SecurityHelper::encode(\Spatie\Permission\Models\Role::findByName('Operator')->id);
        $data = ['masjid_id' => SecurityHelper::encode($petugas->masjid_id), 'name' => 'X', 'password' => 'secret123', 'is_active' => 1];

        $this->ajax()->post('/u/petugas-masjid', ['username' => 'admin1'] + $data)->assertStatus(422)
            ->assertJsonValidationErrors(['username' => 'Username sudah digunakan.']);
        $this->ajax()->post('/u/user', ['name' => 'X', 'username' => 'ahmad', 'password' => 'secret123', 'roles' => [$role]])
            ->assertStatus(422)->assertJsonValidationErrors('username');

        // Menyimpan tanpa mengganti username sendiri tetap boleh.
        $this->ajax()->put('/u/petugas-masjid/' . SecurityHelper::encode($petugas->id), ['username' => 'ahmad'] + $data)->assertOk();
    }

    public function test_datatables_and_select2(): void
    {
        $masjid = Masjid::factory()->create(['name' => 'Masjid Al-Falah']);
        $petugas = PetugasMasjid::factory()->create(['masjid_id' => $masjid->id, 'name' => 'Ahmad', 'username' => 'ahmad']);
        PetugasMasjid::factory()->create();
        $this->actingAs($this->makeUser('Admin UPZ'));

        $row = collect($this->table('masjid'))->firstWhere('name', 'Masjid Al-Falah');
        $this->assertEquals(1, $row['petugas_count']);
        $this->assertSame((string) $masjid->id, SecurityHelper::decode($row['id']));

        $this->assertCount(2, $this->table('petugas-masjid'));
        $rows = $this->table('petugas-masjid', ['masjid' => SecurityHelper::encode($masjid->id, false)]);
        $this->assertCount(1, $rows);
        $this->assertSame('Masjid Al-Falah', $rows[0]['masjid_name']);
        $this->assertSame((string) $petugas->id, SecurityHelper::decode($rows[0]['id']));
        $this->assertArrayNotHasKey('masjid_id', $rows[0]);

        $search = fn(string $name) => $this->table('petugas-masjid', [
            'search' => ['value' => 'Al-Falah'],
            'columns' => [['data' => 'masjid_name', 'name' => $name, 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '']]],
        ]);
        $this->assertCount(1, $search('masjid.name'));

        $this->ajax()->get('/select2/masjid?term=Falah')->assertOk()
            ->assertJsonPath('data.data.0.id', SecurityHelper::encode($masjid->id, false));
    }
}
