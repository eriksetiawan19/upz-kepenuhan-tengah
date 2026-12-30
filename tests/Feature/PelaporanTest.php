<?php

namespace Tests\Feature;

use App\Helpers\SecurityHelper;
use App\Models\Masjid;
use App\Models\Periode;
use App\Models\PetugasMasjid;
use App\Models\Pelaporan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Laporan zakat: diisi petugas masjid (/m/pelaporan), diverifikasi pengurus UPZ (/u/pelaporan). */
class PelaporanTest extends TestCase
{
    use RefreshDatabase;

    private Periode $periode;
    private PetugasMasjid $petugas;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRbac();
        $this->travelTo('2027-03-01 10:00:00');
        $this->periode = Periode::factory()->open()->create();
        $this->periode->ketentuan()->createMany([['name' => 'A', 'harga_per_kg' => 18000], ['name' => 'B', 'harga_per_kg' => 16800]]);
        $this->petugas = PetugasMasjid::factory()->create();
        $this->admin = $this->makeUser('Admin UPZ');
    }

    /** Isian contoh: total Rp 3.645.000 + 90.000 (beras tipe A) + 25.000 + 1.000.000. */
    private function data(array $changes = [], string $berasLk = '2'): array
    {
        [$a, $b] = $this->periode->ketentuan()->get()->map(fn($row) => SecurityHelper::encode($row->id, false))->all();

        return $changes + [
            'tanggal' => '2027-03-01',
            'fitrah' => [
                ['ketentuan_id' => $a, 'jiwa_lk' => '14', 'jiwa_pr' => '25', 'beras_lk' => $berasLk, 'beras_pr' => ''],
                ['ketentuan_id' => $b, 'jiwa_lk' => '45', 'jiwa_pr' => ''],
            ],
            'padi_orang' => '1',
            'padi_gantang' => '2.5',
            'mal_orang' => '3',
            'mal_nominal' => '1000000',
        ];
    }

    private const TOTAL = 39 * 45000 + 45 * 42000 + 2 * 45000 + 25000 + 1000000;

    private function url(string $area, Pelaporan $pelaporan, string $action = ''): string
    {
        return "/$area/pelaporan/" . SecurityHelper::encode($pelaporan->id) . $action;
    }

    private function asPetugas(?PetugasMasjid $petugas = null): static
    {
        return $this->actingAs($petugas ?? $this->petugas, 'masjid')->ajax();
    }

    private function asAdmin(): static
    {
        return $this->actingAs($this->admin, 'web')->ajax();
    }

    private function pelaporan(string $status, array $attributes = []): Pelaporan
    {
        return Pelaporan::factory()->status($status)->create($attributes + ['periode_id' => $this->periode->id, 'masjid_id' => $this->petugas->masjid_id]);
    }

    public function test_petugas_creates_numbered_reports_for_own_masjid(): void
    {
        $other = Masjid::factory()->create();
        // masjid_id & status dari request diabaikan.
        $this->asPetugas()->post('/m/pelaporan', $this->data(['masjid_id' => SecurityHelper::encode($other->id), 'status' => 'verified']))->assertOk();

        $pelaporan = Pelaporan::firstOrFail();
        $this->assertSame($this->petugas->masjid_id, $pelaporan->masjid_id);
        $this->assertSame($this->periode->id, $pelaporan->periode_id);
        $this->assertSame(Pelaporan::STATUS_DRAFT, $pelaporan->status);
        $this->assertSame(86, $pelaporan->totalJiwa());
        $this->assertSame(self::TOTAL, $pelaporan->total());
        $this->assertSame(39 * 45000 + 45 * 42000 + 1000000, $pelaporan->uangTunai());
        $this->assertSame(5.0, $pelaporan->beratBeras());
        $this->assertSame(39 * 45000 + 45 * 42000 + 2 * 45000, $pelaporan->nilaiFitrah());
        $this->assertSame(1025000, $pelaporan->nilaiMal());
        $this->assertDatabaseHas('log_aktivitas', ['action' => 'INSERT', 'petugas_masjid_id' => $this->petugas->id]);

        $this->asPetugas()->post('/m/pelaporan', $this->data())->assertOk();
        $this->assertSame([1, 2], Pelaporan::orderBy('id')->pluck('tahap')->all());

        // Nomor tahap dihitung sendiri-sendiri per masjid.
        $this->asPetugas(PetugasMasjid::factory()->create())->post('/m/pelaporan', $this->data())->assertOk();
        $this->assertSame(1, Pelaporan::latest('id')->first()->tahap);
    }

    public function test_petugas_can_save_and_send_in_one_step(): void
    {
        $this->asPetugas()->post('/m/pelaporan?kirim=1', $this->data())->assertOk()->assertJsonPath('message', 'Laporan sudah terkirim ke UPZ');
        $terkirim = Pelaporan::firstOrFail();
        $this->assertSame(Pelaporan::STATUS_SUBMITTED, $terkirim->status);
        $this->assertNotNull($terkirim->diajukan_at);
        $this->asPetugas()->put($this->url('m', $terkirim), $this->data())->assertStatus(409);

        // Laporan yang dikembalikan: disimpan dulu tetap "dikembalikan", dikirim menjadi diajukan.
        $kembali = $this->pelaporan(Pelaporan::STATUS_RETURNED, ['tahap' => 2]);
        $this->asPetugas()->put($this->url('m', $kembali), $this->data())->assertOk();
        $this->assertSame(Pelaporan::STATUS_RETURNED, $kembali->fresh()->status);
        $this->asPetugas()->put($this->url('m', $kembali, '?kirim=1'), $this->data())->assertOk();
        $this->assertSame(Pelaporan::STATUS_SUBMITTED, $kembali->fresh()->status);
    }

    public function test_dashboard_shows_what_to_do_next(): void
    {
        $buka = fn() => $this->asPetugas()->get('/m/dashboard')->assertOk();
        $buka()->assertSee('Isi Laporan')->assertSee('Isi jumlah penerima zakat');

        // Laporan masjid lain tidak dihitung.
        $this->pelaporan(Pelaporan::STATUS_RETURNED, ['masjid_id' => Masjid::factory()->create()->id]);
        $draft = $this->pelaporan(Pelaporan::STATUS_DRAFT);
        $buka()->assertSee('1 laporan sudah disimpan tapi belum dikirim ke UPZ')->assertDontSee('perlu diperbaiki');
        $draft->forceFill(['status' => Pelaporan::STATUS_RETURNED])->save();
        $buka()->assertSee('1 laporan dikembalikan UPZ dan perlu diperbaiki');
        $draft->forceFill(['status' => Pelaporan::STATUS_SUBMITTED])->save();
        $buka()->assertSee('1 laporan sudah dikirim')->assertSee('Tambah Laporan');

        $this->travelTo($this->periode->tanggal_tutup->addDay());
        $buka()->assertSee('tidak ada yang perlu diisi')->assertDontSee('Yang perlu dikerjakan');
    }

    public function test_validation(): void
    {
        $post = fn(array $changes) => $this->asPetugas()->post('/m/pelaporan', $this->data($changes))->assertStatus(422);

        $post(['tanggal' => '2027-03-02'])->assertJsonValidationErrors(['tanggal' => 'tidak boleh melewati hari ini']);
        $post(['tanggal' => '2027-01-01'])->assertJsonValidationErrors(['tanggal' => 'sebelum periode dibuka']);
        $this->asPetugas()->post('/m/pelaporan', $this->data([], '-1'))->assertStatus(422)->assertJsonValidationErrors('fitrah.0.beras_lk');
        $post(['padi_orang' => ''])->assertJsonValidationErrors('padi_orang');
        $post(['mal_nominal' => '0'])->assertJsonValidationErrors('mal_nominal');
        $post(array_fill_keys(['fitrah', 'padi_orang', 'padi_gantang', 'mal_orang', 'mal_nominal'], null))
            ->assertJsonValidationErrors(['isian' => 'minimal satu']);

        $foreign = Periode::factory()->create()->ketentuan()->create(['name' => 'X', 'harga_per_kg' => 1]);
        $post(['fitrah' => [['ketentuan_id' => SecurityHelper::encode($foreign->id), 'jiwa_lk' => '1']]])
            ->assertJsonValidationErrors('fitrah.0.ketentuan_id');

        $this->periode->update(['harga_padi' => 0]);
        $post([])->assertJsonValidationErrors('padi_gantang');
        $this->assertSame(0, Pelaporan::count());
    }

    public function test_report_requires_open_periode(): void
    {
        $draft = $this->pelaporan(Pelaporan::STATUS_DRAFT);
        $submitted = $this->pelaporan(Pelaporan::STATUS_SUBMITTED);
        $data = $this->data();
        $this->travelTo($this->periode->tanggal_tutup->addDay());

        $this->asPetugas()->get('/m/pelaporan')->assertOk()->assertSee('Periode ini sudah ditutup')->assertDontSee('Tambah Laporan');
        $this->asPetugas()->get('/m/pelaporan/create')->assertRedirect('/m/pelaporan')->assertSessionHas('error');
        $this->asPetugas()->get($this->url('m', $draft, '/edit'))->assertRedirect('/m/pelaporan');
        $this->asPetugas()->post('/m/pelaporan', $data)->assertStatus(409);
        $this->asPetugas()->put($this->url('m', $draft), $data)->assertStatus(409);
        $this->asPetugas()->put($this->url('m', $draft, '/submit'))->assertStatus(409);
        // Laporan yang telanjur diajukan tetap bisa diverifikasi.
        $this->asAdmin()->put($this->url('u', $submitted, '/verify'))->assertOk();
    }

    public function test_workflow(): void
    {
        $this->asPetugas()->post('/m/pelaporan', $this->data())->assertOk();
        $pelaporan = Pelaporan::firstOrFail();

        // Draf belum bisa diverifikasi atau diedit pengurus.
        $this->asAdmin()->put($this->url('u', $pelaporan, '/verify'))->assertStatus(409);
        $this->asAdmin()->put($this->url('u', $pelaporan), $this->data())->assertStatus(409);

        $this->asPetugas()->put($this->url('m', $pelaporan, '/submit'))->assertOk();
        $this->asPetugas()->get($this->url('m', $pelaporan, '/edit'))->assertRedirect('/m/pelaporan');
        $this->asPetugas()->put($this->url('m', $pelaporan), $this->data())->assertStatus(409);
        $this->asPetugas()->delete($this->url('m', $pelaporan))->assertStatus(409);

        $this->asAdmin()->put($this->url('u', $pelaporan, '/return'), [])->assertStatus(422)->assertJsonValidationErrors('catatan_verifikasi');
        $this->asAdmin()->put($this->url('u', $pelaporan, '/return'), ['catatan_verifikasi' => 'Jumlah jiwa kurang'])->assertOk();
        $this->asPetugas()->get($this->url('m', $pelaporan, '/detail'))->assertOk()->assertSee('Jumlah jiwa kurang')->assertSee('Uang tunai yang diserahkan');

        $this->asPetugas()->get($this->url('m', $pelaporan, '/edit'))->assertOk()->assertSee('Jumlah jiwa kurang')->assertDontSee('name="masjid_id"', false);
        $this->asPetugas()->put($this->url('m', $pelaporan), $this->data([], '3'))->assertOk();
        $this->assertSame(Pelaporan::STATUS_RETURNED, $pelaporan->fresh()->status);
        $this->asPetugas()->put($this->url('m', $pelaporan, '/submit'))->assertOk();
        $this->asAdmin()->put($this->url('u', $pelaporan, '/verify'))->assertOk();

        $pelaporan->refresh();
        $this->assertSame(Pelaporan::STATUS_VERIFIED, $pelaporan->status);
        $this->assertSame($this->admin->id, $pelaporan->diverifikasi_oleh);
        $this->assertSame(self::TOTAL + 45000, $pelaporan->total());

        // Terverifikasi = terkunci, kecuali dikembalikan lagi.
        $this->asAdmin()->put($this->url('u', $pelaporan), $this->data())->assertStatus(409);
        $this->asAdmin()->delete($this->url('u', $pelaporan))->assertStatus(409);
        $this->asAdmin()->put($this->url('u', $pelaporan, '/return'), ['catatan_verifikasi' => 'Salah verifikasi'])->assertOk();
        $this->assertNull($pelaporan->fresh()->diverifikasi_oleh);
    }

    public function test_petugas_cannot_reach_other_masjid(): void
    {
        $pelaporan = $this->pelaporan(Pelaporan::STATUS_DRAFT);
        $this->asPetugas(PetugasMasjid::factory()->create());

        $this->get($this->url('m', $pelaporan, '/edit'))->assertNotFound();
        $this->get($this->url('m', $pelaporan, '/detail'))->assertNotFound();
        $this->put($this->url('m', $pelaporan), $this->data())->assertNotFound();
        $this->put($this->url('m', $pelaporan, '/submit'))->assertNotFound();
        $this->delete($this->url('m', $pelaporan))->assertNotFound();
        $this->post('/m/pelaporan/datatable', $this->dPayload(['draw' => 1, 'start' => 0, 'length' => 10]))->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_pengurus_inputs_on_behalf_of_masjid(): void
    {
        $this->asAdmin()->post('/u/pelaporan', $this->data())->assertStatus(422)->assertJsonValidationErrors('masjid_id');
        $this->asAdmin()->post('/u/pelaporan', $this->data(['masjid_id' => SecurityHelper::encode($this->petugas->masjid_id, false)]))->assertOk();

        $pelaporan = Pelaporan::firstOrFail();
        $this->assertSame(Pelaporan::STATUS_SUBMITTED, $pelaporan->status);
        $this->asAdmin()->get('/u/pelaporan/create')->assertOk()->assertSee('Tambah Laporan')->assertSee('name="masjid_id"', false);
        $html = $this->asAdmin()->get($this->url('u', $pelaporan, '/edit'))->assertOk()
            ->assertSee($this->petugas->masjid->name)->assertDontSee('name="masjid_id"', false)->getContent();
        $this->assertMatchesRegularExpression('/name="fitrah\[0\]\[jiwa_pr\]"\s+value="25"/', $html);
        $this->assertMatchesRegularExpression('/name="padi_gantang"\s+value="2.5"/', $html);
        $this->asAdmin()->put($this->url('u', $pelaporan), $this->data(['fitrah' => [['jiwa_lk' => '', 'jiwa_pr' => ''] + $this->data()['fitrah'][0]]]))->assertOk();
        $this->assertSame(2, $pelaporan->fresh()->totalJiwa());
        $this->asAdmin()->delete($this->url('u', $pelaporan))->assertOk();
        $this->assertSoftDeleted($pelaporan);
    }

    public function test_permissions(): void
    {
        $pelaporan = $this->pelaporan(Pelaporan::STATUS_SUBMITTED);
        $this->actingAs($this->makeUser('Operator'));

        $this->get('/u/pelaporan')->assertOk()->assertSee('Tambah Laporan');
        $this->get('/u/pelaporan/create')->assertOk();
        $this->ajax()->put($this->url('u', $pelaporan, '/verify'))->assertForbidden();
        $this->ajax()->put($this->url('u', $pelaporan, '/return'), ['catatan_verifikasi' => 'x'])->assertForbidden();
        $this->ajax()->delete($this->url('u', $pelaporan))->assertForbidden();
    }

    public function test_pengurus_checks_pending_reports_first(): void
    {
        $perlu = $this->pelaporan(Pelaporan::STATUS_SUBMITTED, ['tanggal' => today()->subDays(3)]);
        $sudah = $this->pelaporan(Pelaporan::STATUS_VERIFIED, ['tahap' => 2]);

        $rows = $this->asAdmin()->post('/datatable/zakat-fitrah/pelaporan', $this->dPayload(['draw' => 1, 'start' => 0, 'length' => 10]))->assertOk()->json('data');
        $this->assertSame([1, 2], array_column($rows, 'tahap'));

        $this->asAdmin()->get($this->url('u', $perlu, '/detail'))->assertOk()->assertJsonPath('data.bisa_diperiksa', true);
        $this->asAdmin()->get($this->url('u', $sudah, '/detail'))->assertOk()->assertJsonPath('data.bisa_diperiksa', false);
        $this->actingAs($this->makeUser('Operator'))->ajax()->get($this->url('u', $perlu, '/detail'))->assertOk()->assertJsonPath('data.bisa_diperiksa', false);
    }

    public function test_datatable_and_summary(): void
    {
        $this->pelaporan(Pelaporan::STATUS_VERIFIED);
        $this->pelaporan(Pelaporan::STATUS_SUBMITTED, ['tahap' => 2])->fitrah()->create(['ketentuan_zakat_id' => $this->periode->ketentuan()->first()->id, 'beras_lk' => 4]);
        $this->pelaporan(Pelaporan::STATUS_SUBMITTED, ['masjid_id' => Masjid::factory()->create(['name' => 'Masjid Lain'])->id]);
        $payload = fn(array $params = []) => $this->dPayload($params + ['draw' => 1, 'start' => 0, 'length' => 1]);

        $json = $this->asPetugas()->post('/m/pelaporan/datatable', $payload())->assertOk()->json();
        $this->assertSame(['pelaporan' => '1 dari 2 laporan', 'fitrah' => 'Rp 180.000', 'jiwa' => '4 jiwa', 'mal' => 'Rp 2.000.000', 'orang' => '2 orang', 'total' => 'Rp 2.180.000', 'uang_tunai' => 'Rp 2.000.000', 'beras' => '10 kg', 'padi' => '0 gantang', 'terverifikasi' => 'Rp 1.000.000'], $json['ringkasan']);
        $this->assertCount(1, $json['data']);
        $this->assertNotEmpty($json['data'][0]['DT_RowAttr']['data-id']);
        $this->assertArrayNotHasKey('masjid_id', $json['data'][0]);
        $this->assertStringNotContainsString('/edit', $json['data'][0]['dropdown_item']);

        $json = $this->asAdmin()->post('/datatable/zakat-fitrah/pelaporan', $payload([
            'search' => ['value' => 'Lain'],
            'columns' => [['data' => 'masjid_name', 'name' => '', 'searchable' => 'true', 'orderable' => 'false', 'search' => ['value' => '']]],
        ]))->assertOk()->json();
        $this->assertSame('Masjid Lain', $json['data'][0]['masjid_name']);
        $this->assertStringContainsString('verify-data', $json['data'][0]['dropdown_item']);
        $this->asAdmin()->post('/datatable/zakat-fitrah/pelaporan', $payload(['status' => 'verified']))->assertJsonPath('ringkasan.pelaporan', '1 dari 1 laporan');
    }

    public function test_periode_and_masjid_are_protected_once_used(): void
    {
        $this->asPetugas()->post('/m/pelaporan', $this->data())->assertOk();
        $pelaporan = Pelaporan::firstOrFail();
        $periodeUrl = '/u/periode/' . SecurityHelper::encode($this->periode->id);
        $periodeData = fn(int $harga, bool $semua = true) => [
            'tahun_hijriah' => $this->periode->tahun_hijriah,
            'tanggal_buka' => $this->periode->tanggal_buka->format('Y-m-d'),
            'tanggal_tutup' => $this->periode->tanggal_tutup->format('Y-m-d'),
            'takaran_beras' => '2.5', 'harga_padi' => '10000',
            'ketentuan' => $this->periode->ketentuan()->get()->take($semua ? 2 : 1)->values()
                ->map(fn($row, $i) => ['id' => SecurityHelper::encode($row->id), 'name' => $row->name, 'harga_per_kg' => $i ? $row->harga_per_kg : $harga])->all(),
        ];

        $this->asAdmin()->put($periodeUrl, $periodeData(18000, false))->assertStatus(409);
        // Selama belum ada yang diverifikasi, harga masih boleh dikoreksi.
        $this->asAdmin()->put($periodeUrl, $periodeData(18400))->assertOk();
        $pelaporan->forceFill(['status' => Pelaporan::STATUS_VERIFIED])->save();
        $this->asAdmin()->put($periodeUrl, $periodeData(18000))->assertStatus(409);
        $this->asAdmin()->put($periodeUrl, $periodeData(18400))->assertOk();

        $this->petugas->delete();
        $this->asAdmin()->delete('/u/masjid/' . SecurityHelper::encode($this->petugas->masjid_id))->assertStatus(409);
    }
}
