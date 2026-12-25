<?php

namespace Tests\Feature;

use App\Helpers\SecurityHelper;
use App\Models\ActivityLog;
use App\Models\Mosque;
use App\Models\MosqueStaff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Pengurus UPZ mengelola masjid (/u/mosque) dan akun petugasnya (/u/mosque-staff). */
class MosqueManagementTest extends TestCase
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
        $this->get('/u/mosque')->assertForbidden();
        $this->get('/u/mosque-staff')->assertForbidden();
        $this->ajax()->post('/u/mosque', ['name' => 'X'])->assertForbidden();
        $this->ajax()->post('/datatable/master/mosque-staff')->assertForbidden();
        $this->ajax()->get('/select2/mosque')->assertForbidden();

        // Halaman pengurus tetap memakai guard web walau modulnya bernama mosque.
        $admin = $this->makeUser('Admin UPZ');
        $this->actingAs($admin);
        $this->get('/u/mosque')->assertOk()->assertSee($admin->name)->assertSee('"page":"mosque_staff"', false);
        $this->get('/u/mosque-staff')->assertOk();

        // Tautan dari halaman Masjid mengisi filter; id tanpa kutip karena jQuery .data() tidak mem-parse string JSON.
        $id = SecurityHelper::encode(Mosque::factory()->create()->id, false);
        $this->get("/u/mosque-staff?mosque=$id")->assertOk()->assertSee('data-selected="' . $id . '"', false);
    }

    public function test_mosque_staff_cannot_open_management_pages(): void
    {
        $this->actingAs(MosqueStaff::factory()->create(), 'mosque');

        $this->get('/u/mosque')->assertRedirect('/login');
        $this->ajax()->post('/u/mosque-staff')->assertUnauthorized();
    }

    public function test_mosque_crud(): void
    {
        $admin = $this->makeUser('Admin UPZ');
        $this->actingAs($admin);

        $this->ajax()->post('/u/mosque', ['name' => '', 'phone' => '0812'])->assertStatus(422)->assertJsonValidationErrors(['name', 'phone']);
        $this->ajax()->post('/u/mosque', ['name' => 'Masjid Nurul Huda', 'phone' => '+6281234567890', 'is_active' => 1])->assertOk();
        $mosque = Mosque::where('name', 'Masjid Nurul Huda')->firstOrFail();
        $id = SecurityHelper::encode($mosque->id);
        $this->assertDatabaseHas('activity_logs', ['user_id' => $admin->id, 'mosque_id' => null, 'action' => 'INSERT']);

        $this->ajax()->post('/u/mosque', ['name' => 'Masjid Nurul Huda'])->assertStatus(422)->assertJsonValidationErrors('name');
        $this->ajax()->get("/u/mosque/$id")->assertOk()->assertJsonPath('data.phone', '+6281234567890');
        $this->ajax()->put("/u/mosque/$id", ['name' => 'Masjid Nurul Huda', 'rt_rw' => '001/002'])->assertOk();
        $this->assertSame('001/002', $mosque->fresh()->rt_rw);
        $this->assertFalse($mosque->fresh()->is_active); // switch tidak dicentang → nonaktif

        $this->ajax()->delete("/u/mosque/$id")->assertOk();
        $this->assertSoftDeleted($mosque);
        // Nama masjid yang sudah dihapus boleh dipakai lagi.
        $this->ajax()->post('/u/mosque', ['name' => 'Masjid Nurul Huda'])->assertOk();
    }

    public function test_mosque_location_is_optional_but_must_be_complete(): void
    {
        $this->actingAs($this->makeUser('Admin UPZ'));

        $this->ajax()->post('/u/mosque', ['name' => 'A', 'latitude' => '1.05'])->assertStatus(422)
            ->assertJsonValidationErrors(['longitude' => 'wajib diisi bila latitude diisi']);
        $this->ajax()->post('/u/mosque', ['name' => 'A', 'latitude' => '91', 'longitude' => 'x'])->assertStatus(422)->assertJsonValidationErrors(['latitude', 'longitude']);
        $this->ajax()->post('/u/mosque', ['name' => 'Tanpa Lokasi', 'latitude' => '', 'longitude' => ''])->assertOk();
        $this->ajax()->post('/u/mosque', ['name' => 'Dengan Lokasi', 'latitude' => '1.0523456', 'longitude' => '100.4611234'])->assertOk();

        $mosque = Mosque::where('name', 'Dengan Lokasi')->firstOrFail();
        $id = SecurityHelper::encode($mosque->id);
        $this->ajax()->get("/u/mosque/$id")->assertJsonPath('data.latitude', 1.0523456)->assertJsonPath('data.longitude', 100.4611234);

        $this->get('/u/mosque/map')->assertOk()->assertSee('Dengan Lokasi')->assertDontSee('Tanpa Lokasi')->assertSee('1 dari 2 masjid');

        // Lokasi bisa dikosongkan lagi.
        $this->ajax()->put("/u/mosque/$id", ['name' => 'Dengan Lokasi', 'latitude' => '', 'longitude' => ''])->assertOk();
        $this->assertNull($mosque->fresh()->latitude);

        $this->actingAs($this->makeUser('Operator'))->get('/u/mosque/map')->assertForbidden();
    }

    public function test_mosque_with_staff_cannot_be_deleted(): void
    {
        $staff = MosqueStaff::factory()->create();
        $this->actingAs($this->makeUser('Admin UPZ'));
        $id = SecurityHelper::encode($staff->mosque_id);

        $this->ajax()->delete("/u/mosque/$id")->assertStatus(409);
        $this->assertNotSoftDeleted($staff->mosque);

        $staff->delete();
        $this->ajax()->delete("/u/mosque/$id")->assertOk();
    }

    public function test_staff_crud_and_reset_password(): void
    {
        [$first, $second] = Mosque::factory()->count(2)->create()->all();
        $this->actingAs($this->makeUser('Admin UPZ'));
        $data = ['mosque_id' => SecurityHelper::encode($first->id, false), 'name' => 'Ahmad', 'username' => 'ahmad', 'password' => 'secret123', 'is_active' => 1];

        // Id masjid mentah, masjid terhapus, dan password pendek ditolak.
        $this->ajax()->post('/u/mosque-staff', ['mosque_id' => (string) $first->id] + $data)->assertStatus(422)->assertJsonValidationErrors('mosque_id');
        $trashed = Mosque::factory()->create(['deleted_at' => now()]);
        $this->ajax()->post('/u/mosque-staff', ['mosque_id' => SecurityHelper::encode($trashed->id)] + $data)->assertStatus(422)->assertJsonValidationErrors('mosque_id');
        $this->ajax()->post('/u/mosque-staff', ['password' => 'short'] + $data)->assertStatus(422)->assertJsonValidationErrors('password');

        $this->ajax()->post('/u/mosque-staff', $data)->assertOk();
        $this->ajax()->post('/u/mosque-staff', $data)->assertStatus(422)->assertJsonValidationErrors('username');
        $this->ajax()->post('/u/mosque-staff', ['name' => 'Budi', 'username' => 'budi'] + $data)->assertOk();
        $this->assertSame(2, $first->staff()->count());

        $staff = MosqueStaff::where('username', 'ahmad')->firstOrFail();
        $id = SecurityHelper::encode($staff->id);
        $this->ajax()->get("/u/mosque-staff/$id")->assertOk()
            ->assertJsonPath('data.mosque_id', SecurityHelper::encode($first->id, false))
            ->assertJsonMissingPath('data.password');

        $this->ajax()->put("/u/mosque-staff/$id", ['mosque_id' => SecurityHelper::encode($second->id), 'is_active' => 1, 'password' => 'ignored123'] + $data)->assertOk();
        $this->assertSame($second->id, $staff->fresh()->mosque_id);
        $log = ActivityLog::where('description', 'Updated mosque staff ahmad')->firstOrFail();
        $this->assertSame($second->name, $log->data['new']['mosque']);

        $this->ajax()->put("/u/mosque-staff/$id/reset-password", ['password' => 'newpass123', 'password_confirmation' => 'newpass123'])->assertOk();
        $this->assertTrue(Hash::check('newpass123', $staff->fresh()->password));

        $this->ajax()->delete("/u/mosque-staff/$id")->assertOk();
        $this->assertSoftDeleted($staff);
    }

    /** Login satu halaman: username pengurus & petugas tidak boleh sama. */
    public function test_username_is_unique_across_users_and_staff(): void
    {
        $this->actingAs($this->makeUser('Admin UPZ', ['username' => 'admin1']));
        $staff = MosqueStaff::factory()->create(['username' => 'ahmad']);
        $role = SecurityHelper::encode(\Spatie\Permission\Models\Role::findByName('Operator')->id);
        $data = ['mosque_id' => SecurityHelper::encode($staff->mosque_id), 'name' => 'X', 'password' => 'secret123', 'is_active' => 1];

        $this->ajax()->post('/u/mosque-staff', ['username' => 'admin1'] + $data)->assertStatus(422)
            ->assertJsonValidationErrors(['username' => 'Username sudah digunakan.']);
        $this->ajax()->post('/u/user', ['name' => 'X', 'username' => 'ahmad', 'password' => 'secret123', 'roles' => [$role]])
            ->assertStatus(422)->assertJsonValidationErrors('username');

        // Menyimpan tanpa mengganti username sendiri tetap boleh.
        $this->ajax()->put('/u/mosque-staff/' . SecurityHelper::encode($staff->id), ['username' => 'ahmad'] + $data)->assertOk();
    }

    public function test_datatables_and_select2(): void
    {
        $mosque = Mosque::factory()->create(['name' => 'Masjid Al-Falah']);
        $staff = MosqueStaff::factory()->create(['mosque_id' => $mosque->id, 'name' => 'Ahmad', 'username' => 'ahmad']);
        MosqueStaff::factory()->create();
        $this->actingAs($this->makeUser('Admin UPZ'));

        $row = collect($this->table('mosque'))->firstWhere('name', 'Masjid Al-Falah');
        $this->assertEquals(1, $row['staff_count']);
        $this->assertSame((string) $mosque->id, SecurityHelper::decode($row['id']));

        $this->assertCount(2, $this->table('mosque-staff'));
        $rows = $this->table('mosque-staff', ['mosque' => SecurityHelper::encode($mosque->id, false)]);
        $this->assertCount(1, $rows);
        $this->assertSame('Masjid Al-Falah', $rows[0]['mosque_name']);
        $this->assertSame((string) $staff->id, SecurityHelper::decode($rows[0]['id']));
        $this->assertArrayNotHasKey('mosque_id', $rows[0]);

        $search = fn(string $name) => $this->table('mosque-staff', [
            'search' => ['value' => 'Al-Falah'],
            'columns' => [['data' => 'mosque_name', 'name' => $name, 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '']]],
        ]);
        $this->assertCount(1, $search('mosques.name'));

        $this->ajax()->get('/select2/mosque?term=Falah')->assertOk()
            ->assertJsonPath('data.data.0.id', SecurityHelper::encode($mosque->id, false));
    }
}
