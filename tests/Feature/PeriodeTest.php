<?php

namespace Tests\Feature;

use App\Helpers\SecurityHelper;
use App\Models\LogAktivitas;
use App\Models\Pelaporan;
use App\Models\PetugasMasjid;
use App\Models\Periode;
use App\Models\KetentuanZakat;
use App\Services\ZakatFitrah\PeriodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Pengurus UPZ mengelola periode zakat fitrah (/u/periode). */
class PeriodeTest extends TestCase
{
    use RefreshDatabase;

    private const DATA = [
        'tahun_hijriah' => '1448',
        'tanggal_buka' => '2027-02-08',
        'tanggal_tutup' => '2027-03-12',
        'takaran_beras' => '2.5',
        'harga_padi' => '10000',
        'ketentuan' => [
            ['name' => 'Beras premium', 'description' => 'Harga pasar', 'harga_per_kg' => '20000'],
            ['name' => 'Beras medium', 'description' => '', 'harga_per_kg' => '17000'],
        ],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRbac();
        $this->travelTo('2026-12-26 10:00:00');
    }

    private function url(Periode $periode): string
    {
        return '/u/periode/' . SecurityHelper::encode($periode->id);
    }

    public function test_access_follows_permission_and_guard(): void
    {
        $periode = Periode::factory()->create();

        $this->actingAs($this->makeUser('Operator'));
        // Operator boleh membuka kartu periode (pintu masuk pelaporan & pembagian), tapi tidak mengelolanya.
        $this->get('/u/periode')->assertOk()->assertSee('"page":"periode"', false)->assertSee('/u/pelaporan?periode=', false)
            ->assertDontSee('Tambah Periode')->assertDontSee('edit-data')->assertDontSee('form_data');
        $this->ajax()->get($this->url($periode))->assertForbidden();
        $this->ajax()->get('/u/periode/defaults')->assertForbidden();
        $this->ajax()->post('/u/periode', self::DATA)->assertForbidden();
        $this->ajax()->put($this->url($periode), self::DATA)->assertForbidden();
        $this->ajax()->delete($this->url($periode))->assertForbidden();

        $this->actingAs($this->makeUser('Admin UPZ'));
        $this->get('/u/periode')->assertOk()->assertSee('Tambah Periode')->assertSee('"page":"periode"', false);
    }

    public function test_petugas_masjid_cannot_open_periode_pages(): void
    {
        $this->actingAs(PetugasMasjid::factory()->create(), 'masjid');

        $this->get('/u/periode')->assertRedirect('/login');
        $this->ajax()->post('/u/periode', self::DATA)->assertUnauthorized();
    }

    public function test_crud(): void
    {
        $this->actingAs($this->makeUser('Admin UPZ'));

        $this->ajax()->post('/u/periode', self::DATA)->assertOk();
        $periode = Periode::firstOrFail();
        $this->assertSame(Periode::STATUS_UPCOMING, $periode->status);
        $this->assertDatabaseHas('log_aktivitas', ['action' => 'INSERT', 'description' => 'Created period Ramadan 1448 H / 2027']);

        $this->ajax()->get($this->url($periode))->assertOk()
            ->assertJsonPath('data.tanggal_buka', '2027-02-08')
            ->assertJsonPath('data.takaran_beras', 2.5)
            ->assertJsonPath('data.ketentuan.0.name', 'Beras premium')
            ->assertJsonPath('data.ketentuan.1.harga_per_kg', 17000);

        $this->ajax()->post('/u/periode', self::DATA)->assertStatus(422)->assertJsonValidationErrors('tahun_hijriah');
        $this->ajax()->put($this->url($periode), ['takaran_beras' => '2.7'] + self::DATA)->assertOk();
        $this->assertSame(2.7, $periode->fresh()->takaran_beras);
        $log = LogAktivitas::where('action', 'UPDATE')->firstOrFail();
        $this->assertSame(['takaran_beras' => 2.7], $log->data['new']);

        $this->ajax()->delete($this->url($periode))->assertOk();
        $this->assertSoftDeleted($periode);
        // Tahun dari periode yang sudah dihapus boleh dipakai lagi.
        $this->ajax()->post('/u/periode', self::DATA)->assertOk();
    }

    public function test_validation(): void
    {
        $this->actingAs($this->makeUser('Admin UPZ'));

        $this->ajax()->post('/u/periode', [])->assertStatus(422)->assertJsonValidationErrors(array_keys(self::DATA));
        $this->ajax()->post('/u/periode', ['tahun_hijriah' => '2027', 'takaran_beras' => '0'] + self::DATA)
            ->assertStatus(422)->assertJsonValidationErrors(['tahun_hijriah', 'takaran_beras']);
        $this->ajax()->post('/u/periode', ['tanggal_buka' => '08/02/2027'] + self::DATA)
            ->assertStatus(422)->assertJsonValidationErrors(['tanggal_buka' => 'Format tanggal buka input tidak valid.']);
        $this->ajax()->post('/u/periode', ['tanggal_tutup' => '2027-02-07'] + self::DATA)
            ->assertStatus(422)->assertJsonValidationErrors(['tanggal_tutup' => 'tidak boleh sebelum tanggal buka input']);
        $this->ajax()->post('/u/periode', ['ketentuan' => []] + self::DATA)
            ->assertStatus(422)->assertJsonValidationErrors(['ketentuan' => 'Ketentuan zakat wajib diisi.']);
        $this->ajax()->post('/u/periode', ['ketentuan' => ['x']] + self::DATA)->assertStatus(422);
        // Nomor baris boleh berlubang (baris tengah dihapus di form).
        $this->ajax()->post('/u/periode', ['ketentuan' => [0 => ['name' => 'A', 'harga_per_kg' => '0'], 2 => ['name' => 'a', 'harga_per_kg' => '']]] + self::DATA)
            ->assertStatus(422)->assertJsonValidationErrors(['ketentuan.0.harga_per_kg', 'ketentuan.2.name' => 'Nama ketentuan tidak boleh sama.', 'ketentuan.2.harga_per_kg' => 'Harga per kg wajib diisi.']);
        $this->assertSame(0, Periode::count());
    }

    public function test_dates_must_cover_existing_laporan(): void
    {
        $this->actingAs($this->makeUser('Admin UPZ'));
        $this->ajax()->post('/u/periode', self::DATA)->assertOk();
        $periode = Periode::firstOrFail();
        $this->travelTo('2027-03-01 10:00:00');
        Pelaporan::factory()->create(['periode_id' => $periode->id, 'tanggal' => '2027-02-15']);
        $terakhir = Pelaporan::factory()->create(['periode_id' => $periode->id, 'tanggal' => '2027-02-25']);
        $simpan = fn(string $buka, string $tutup) => $this->ajax()->put($this->url($periode), ['tanggal_buka' => $buka, 'tanggal_tutup' => $tutup] + self::DATA);

        $simpan('2027-02-16', '2027-02-24')->assertStatus(422)->assertJsonValidationErrors([
            'tanggal_buka' => 'Sudah ada laporan tanggal 15 Februari 2027, tanggal buka tidak boleh setelah itu.',
            'tanggal_tutup' => 'Sudah ada laporan tanggal 25 Februari 2027, tanggal tutup tidak boleh sebelum itu.',
        ]);

        // Laporan yang sudah dihapus tidak dihitung; tepat di tanggal laporan boleh.
        Pelaporan::factory()->create(['periode_id' => $periode->id, 'tanggal' => '2027-02-28'])->delete();
        $simpan('2027-02-15', '2027-02-25')->assertOk();
        $this->assertSame(Periode::STATUS_CLOSED, $periode->fresh()->status);
        $this->assertModelExists($terakhir);
    }

    public function test_ketentuan_are_synced_per_periode(): void
    {
        $this->actingAs($this->makeUser('Admin UPZ'));
        $this->ajax()->post('/u/periode', self::DATA)->assertOk();
        $periode = Periode::firstOrFail();
        [$premium, $medium] = $periode->ketentuan->all();
        $other = Periode::factory()->open()->create(['tahun_hijriah' => 1449]);
        $foreign = $other->ketentuan()->create(['name' => 'Milik periode lain', 'harga_per_kg' => 1000]);

        // Premium diubah, medium dihapus; id milik periode lain tidak boleh ikut berubah.
        $this->ajax()->put($this->url($periode), ['ketentuan' => [
            ['id' => SecurityHelper::encode($premium->id), 'name' => 'Beras premium', 'harga_per_kg' => '55000'],
            ['id' => SecurityHelper::encode($foreign->id), 'name' => 'Beras biasa', 'harga_per_kg' => '37500'],
        ]] + self::DATA)->assertOk();

        $daftarKetentuan = $periode->ketentuan()->get();
        $this->assertSame(['Beras premium' => 55000, 'Beras biasa' => 37500], $daftarKetentuan->pluck('harga_per_kg', 'name')->all());
        $this->assertSame($premium->id, $daftarKetentuan[0]->id);
        $this->assertModelMissing($medium);
        $this->assertSame('Milik periode lain', $foreign->fresh()->name);

        $log = LogAktivitas::where('action', 'UPDATE')->firstOrFail();
        $this->assertSame(['ketentuan'], array_keys($log->data['new']));
        $this->assertSame(20000, $log->data['old']['ketentuan'][0]['harga_per_kg']);
    }

    public function test_status_follows_dates(): void
    {
        $periode = Periode::factory()->create(['tanggal_buka' => '2027-02-08', 'tanggal_tutup' => '2027-03-12']);

        foreach ([
            '2027-02-07 23:59:59' => Periode::STATUS_UPCOMING,
            '2027-02-08 00:00:00' => Periode::STATUS_OPEN,
            '2027-03-12 23:59:59' => Periode::STATUS_OPEN,
            '2027-03-13 00:00:00' => Periode::STATUS_CLOSED,
        ] as $now => $status) {
            $this->travelTo($now);
            $this->assertSame($status, $periode->status, $now);
            foreach (array_keys(Periode::STATUSES) as $filter) {
                $this->assertSame($filter === $status ? 1 : 0, Periode::withStatus($filter)->count(), "$now $filter");
            }
        }
    }

    public function test_dates_cannot_overlap_another_periode(): void
    {
        $this->actingAs($this->makeUser('Admin UPZ'));
        $this->ajax()->post('/u/periode', self::DATA)->assertOk();
        $periode = Periode::firstOrFail();

        // Tanggal tutup periode lama = tanggal buka periode baru: tetap bertumpuk.
        $next = ['tahun_hijriah' => '1449', 'tanggal_buka' => '2027-03-12', 'tanggal_tutup' => '2027-04-01'] + self::DATA;
        $this->ajax()->post('/u/periode', $next)->assertStatus(422)
            ->assertJsonValidationErrors(['tanggal_buka' => 'bertumpuk dengan periode Ramadan 1448 H / 2027']);
        $this->ajax()->post('/u/periode', ['tanggal_buka' => '2027-03-13'] + $next)->assertOk();

        // Tidak bertumpuk dengan dirinya sendiri; periode terhapus diabaikan.
        $this->ajax()->put($this->url($periode), self::DATA)->assertOk();
        $this->ajax()->delete($this->url($periode))->assertOk();
        $this->ajax()->post('/u/periode', self::DATA)->assertOk();
    }

    public function test_closed_periode_is_locked_until_extended_and_only_upcoming_can_be_deleted(): void
    {
        $open = Periode::factory()->open()->create();
        $closed = Periode::factory()->closed()->create();
        $this->actingAs($this->makeUser('Admin UPZ'));
        $data = fn(Periode $periode, array $changes = []) => $changes + [
            'tahun_hijriah' => $periode->tahun_hijriah,
            'tanggal_buka' => $periode->tanggal_buka->format('Y-m-d'),
            'tanggal_tutup' => $periode->tanggal_tutup->format('Y-m-d'),
        ] + self::DATA;

        $this->ajax()->put($this->url($closed), $data($closed, ['takaran_beras' => '3']))->assertStatus(409);
        $this->assertSame(2.5, $closed->fresh()->takaran_beras);
        $this->ajax()->delete($this->url($open))->assertStatus(409);
        $this->ajax()->delete($this->url($closed))->assertStatus(409);

        // Tutup lebih awal, lalu buka kembali dengan memperpanjang tanggal tutup.
        $this->ajax()->put($this->url($open), $data($open, ['tanggal_tutup' => today()->subDay()->format('Y-m-d')]))->assertOk();
        $this->assertSame(Periode::STATUS_CLOSED, $open->fresh()->status);
        $this->ajax()->put($this->url($open), $data($open, ['tanggal_tutup' => today()->format('Y-m-d')]))->assertOk();
        $this->assertSame(Periode::STATUS_OPEN, $open->fresh()->status);
    }

    public function test_defaults_continue_the_latest_periode(): void
    {
        $this->actingAs($this->makeUser('Admin UPZ'));

        $this->travelTo('2026-12-26');
        $this->ajax()->get('/u/periode/defaults')->assertOk()
            ->assertJsonPath('data.tahun_hijriah', 1448)->assertJsonPath('data.takaran_beras', 2.5);

        Periode::factory()->create(['tahun_hijriah' => 1447, 'takaran_beras' => 2.7])
            ->ketentuan()->create(['name' => 'Beras premium', 'harga_per_kg' => 47000]);
        Periode::factory()->create(['tahun_hijriah' => 1446]);
        $this->ajax()->get('/u/periode/defaults')->assertOk()->assertJson(['data' => [
            'tahun_hijriah' => 1448,
            'takaran_beras' => 2.5,
            'ketentuan' => [['name' => 'Beras premium', 'description' => null, 'harga_per_kg' => 47000]],
        ]])->assertJsonMissingPath('data.ketentuan.0.id');
    }

    public function test_name_and_year_options_come_from_tahun_hijriah(): void
    {
        $this->travelTo('2026-12-26');
        $this->assertSame('Ramadan 1448 H / 2027', Periode::factory()->make(['tahun_hijriah' => 1448])->name);
        // Dua awal Ramadan di tahun 2030.
        $this->assertSame([2030, 2030, 2031], array_map(Periode::gregorianYear(...), [1451, 1452, 1453]));

        // Tahun periode lama tetap ada di pilihan agar bisa diedit.
        Periode::factory()->create(['tahun_hijriah' => 1445]);
        $this->actingAs($this->makeUser('Admin UPZ'))->get('/u/periode')->assertOk()
            ->assertSee('<option value="1445"', false)->assertSee('1448 H / 2027')
            ->assertSee('<option value="1453"', false)->assertDontSee('<option value="1454"', false);
    }

    public function test_ptakaran_beras_is_harga_per_kg_times_rice(): void
    {
        $price = fn($rice, $perKg) => Periode::factory()->make(['takaran_beras' => $rice])
            ->pricePerPerson(new KetentuanZakat(['harga_per_kg' => $perKg]));

        $this->assertSame(50000, $price(2.5, 20000));
        $this->assertSame(43200, $price(2.7, 16000));
        // Setengah rupiah dibulatkan ke atas.
        $this->assertSame(58, $price(1.15, 50));
    }

    public function test_cards(): void
    {
        $upcoming = Periode::factory()->create(['tahun_hijriah' => 1449, 'tanggal_buka' => '2027-02-08', 'tanggal_tutup' => '2027-03-12']);
        $upcoming->ketentuan()->create(['name' => '<b>Premium</b>', 'harga_per_kg' => 18000]);
        $open = Periode::factory()->open()->create(['tahun_hijriah' => 1448]);
        $petugas = PetugasMasjid::factory()->create();
        Pelaporan::factory()->status(Pelaporan::STATUS_VERIFIED)->create(['periode_id' => $open->id, 'masjid_id' => $petugas->masjid_id]);
        Pelaporan::factory()->count(2)->status(Pelaporan::STATUS_SUBMITTED)->create(['periode_id' => $open->id]);

        $jumlah = fn(?int $masjidId = null) => app(PeriodeService::class)->cards($masjidId)
            ->map->only(['tahun_hijriah', 'pelaporan_count', 'menunggu_count', 'terverifikasi_count'])->map(fn($row) => array_values($row))->values()->all();
        $this->assertSame([[1449, 0, 0, 0], [1448, 3, 2, 1]], $jumlah());
        // Masjid: hanya laporannya sendiri, tanpa periode yang belum dibuka.
        $this->assertSame([[1448, 1, 0, 1]], $jumlah($petugas->masjid_id));

        $html = $this->actingAs($this->makeUser('Admin UPZ'))->get('/u/periode')->assertOk()
            ->assertSeeInOrder(['Ramadan 1449 H / 2028', '08 Februari 2027', '2,5 kg/jiwa', '&lt;b&gt;Premium&lt;/b&gt;', 'Rp 45.000/jiwa', 'Rp 18.000/kg', 'Ramadan 1448 H / 2027'], false)
            ->getContent();
        // Hanya periode yang belum dibuka yang bisa dihapus.
        $this->assertSame(2, substr_count($html, 'dropdown-item edit-data'));
        $this->assertSame(1, substr_count($html, 'dropdown-item delete-data'));

        $this->actingAs($petugas, 'masjid')->get('/m/periode')->assertOk()->assertSee('Ramadan 1448 H / 2027')->assertSee('/m/pelaporan?periode=', false)
            ->assertDontSee('Ramadan 1449 H')->assertDontSee('edit-data');
    }

    public function test_tabs_keep_the_selected_periode(): void
    {
        $open = Periode::factory()->open()->create(['tahun_hijriah' => 1448]);
        $closed = Periode::factory()->closed()->create(['tahun_hijriah' => 1447]);
        $upcoming = Periode::factory()->create(['tahun_hijriah' => 1449]);
        $query = fn(Periode $periode) => '?periode=' . SecurityHelper::encode($periode->id, false);

        $this->actingAs($this->makeUser('Operator'));
        // Pembagian lebih dulu: controller di-cache per route dalam satu test, jadi yang terakhir dibuat menentukan data view.
        foreach (['pembagian', 'pelaporan'] as $tab) {
            $this->get("/u/$tab" . $query($closed))->assertOk()->assertSee($closed->name)
                ->assertSee(e('/u/pelaporan' . $query($closed)), false)->assertSee(e('/u/pembagian' . $query($closed)), false)
                ->assertSee('data-app-page="periode"', false);
        }
        $this->get('/u/pelaporan')->assertSee($open->name)->assertSee('Tambah Laporan');
        $this->get('/u/pelaporan' . $query($closed))->assertSee('Periode ini sudah ditutup')->assertDontSee('Tambah Laporan');
        $this->get('/u/pelaporan' . $query($upcoming))->assertOk()->assertSee('Periode ini belum dibuka');

        $this->actingAs(PetugasMasjid::factory()->create(), 'masjid')->get('/m/pelaporan' . $query($upcoming))->assertNotFound();
    }
}
