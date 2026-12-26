<?php

namespace Tests\Feature;

use App\Helpers\SecurityHelper;
use App\Models\Masjid;
use App\Models\Periode;
use App\Models\PetugasMasjid;
use App\Models\Setoran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Setoran zakat: diisi petugas masjid (/m/setoran), diverifikasi pengurus UPZ (/u/setoran). */
class SetoranTest extends TestCase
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

    private function url(string $area, Setoran $setoran, string $action = ''): string
    {
        return "/$area/setoran/" . SecurityHelper::encode($setoran->id) . $action;
    }

    private function asPetugas(?PetugasMasjid $petugas = null): static
    {
        return $this->actingAs($petugas ?? $this->petugas, 'masjid')->ajax();
    }

    private function asAdmin(): static
    {
        return $this->actingAs($this->admin, 'web')->ajax();
    }

    private function setoran(string $status, array $attributes = []): Setoran
    {
        return Setoran::factory()->status($status)->create($attributes + ['periode_id' => $this->periode->id, 'masjid_id' => $this->petugas->masjid_id]);
    }

    public function test_petugas_creates_numbered_deposits_for_own_masjid(): void
    {
        $other = Masjid::factory()->create();
        // masjid_id & status dari request diabaikan.
        $this->asPetugas()->post('/m/setoran', $this->data(['masjid_id' => SecurityHelper::encode($other->id), 'status' => 'verified']))->assertOk();

        $setoran = Setoran::firstOrFail();
        $this->assertSame($this->petugas->masjid_id, $setoran->masjid_id);
        $this->assertSame($this->periode->id, $setoran->periode_id);
        $this->assertSame(Setoran::STATUS_DRAFT, $setoran->status);
        $this->assertSame(86, $setoran->totalJiwa());
        $this->assertSame(self::TOTAL, $setoran->total());
        $this->assertSame(39 * 45000 + 45 * 42000 + 1000000, $setoran->uangTunai());
        $this->assertSame(5.0, $setoran->beratBeras());
        $this->assertSame(39 * 45000 + 45 * 42000 + 2 * 45000, $setoran->nilaiFitrah());
        $this->assertSame(1025000, $setoran->nilaiMal());
        $this->assertDatabaseHas('log_aktivitas', ['action' => 'INSERT', 'petugas_masjid_id' => $this->petugas->id]);

        $this->asPetugas()->post('/m/setoran', $this->data())->assertOk();
        $this->assertSame([1, 2], Setoran::orderBy('id')->pluck('tahap')->all());

        // Nomor tahap dihitung sendiri-sendiri per masjid.
        $this->asPetugas(PetugasMasjid::factory()->create())->post('/m/setoran', $this->data())->assertOk();
        $this->assertSame(1, Setoran::latest('id')->first()->tahap);
    }

    public function test_validation(): void
    {
        $post = fn(array $changes) => $this->asPetugas()->post('/m/setoran', $this->data($changes))->assertStatus(422);

        $post(['tanggal' => '2027-03-02'])->assertJsonValidationErrors(['tanggal' => 'tidak boleh melewati hari ini']);
        $post(['tanggal' => '2027-01-01'])->assertJsonValidationErrors(['tanggal' => 'sebelum periode dibuka']);
        $this->asPetugas()->post('/m/setoran', $this->data([], '-1'))->assertStatus(422)->assertJsonValidationErrors('fitrah.0.beras_lk');
        $post(['padi_orang' => ''])->assertJsonValidationErrors('padi_orang');
        $post(['mal_nominal' => '0'])->assertJsonValidationErrors('mal_nominal');
        $post(array_fill_keys(['fitrah', 'padi_orang', 'padi_gantang', 'mal_orang', 'mal_nominal'], null))
            ->assertJsonValidationErrors(['isian' => 'minimal satu']);

        $foreign = Periode::factory()->create()->ketentuan()->create(['name' => 'X', 'harga_per_kg' => 1]);
        $post(['fitrah' => [['ketentuan_id' => SecurityHelper::encode($foreign->id), 'jiwa_lk' => '1']]])
            ->assertJsonValidationErrors('fitrah.0.ketentuan_id');

        $this->periode->update(['harga_padi' => 0]);
        $post([])->assertJsonValidationErrors('padi_gantang');
        $this->assertSame(0, Setoran::count());
    }

    public function test_deposit_requires_open_periode(): void
    {
        $draft = $this->setoran(Setoran::STATUS_DRAFT);
        $submitted = $this->setoran(Setoran::STATUS_SUBMITTED);
        $data = $this->data();
        $this->travelTo($this->periode->tanggal_tutup->addDay());

        $this->asPetugas()->get('/m/setoran')->assertOk()->assertSee('Belum ada periode yang dibuka')->assertDontSee('Tambah Setoran');
        $this->asPetugas()->get('/m/setoran/create')->assertRedirect('/m/setoran')->assertSessionHas('error');
        $this->asPetugas()->get($this->url('m', $draft, '/edit'))->assertRedirect('/m/setoran');
        $this->asPetugas()->post('/m/setoran', $data)->assertStatus(409);
        $this->asPetugas()->put($this->url('m', $draft), $data)->assertStatus(409);
        $this->asPetugas()->put($this->url('m', $draft, '/submit'))->assertStatus(409);
        // Setoran yang telanjur diajukan tetap bisa diverifikasi.
        $this->asAdmin()->put($this->url('u', $submitted, '/verify'))->assertOk();
    }

    public function test_workflow(): void
    {
        $this->asPetugas()->post('/m/setoran', $this->data())->assertOk();
        $setoran = Setoran::firstOrFail();

        // Draf belum bisa diverifikasi atau diedit pengurus.
        $this->asAdmin()->put($this->url('u', $setoran, '/verify'))->assertStatus(409);
        $this->asAdmin()->put($this->url('u', $setoran), $this->data())->assertStatus(409);

        $this->asPetugas()->put($this->url('m', $setoran, '/submit'))->assertOk();
        $this->asPetugas()->get($this->url('m', $setoran, '/edit'))->assertRedirect('/m/setoran');
        $this->asPetugas()->put($this->url('m', $setoran), $this->data())->assertStatus(409);
        $this->asPetugas()->delete($this->url('m', $setoran))->assertStatus(409);

        $this->asAdmin()->put($this->url('u', $setoran, '/return'), [])->assertStatus(422)->assertJsonValidationErrors('catatan_verifikasi');
        $this->asAdmin()->put($this->url('u', $setoran, '/return'), ['catatan_verifikasi' => 'Jumlah jiwa kurang'])->assertOk();
        $this->asPetugas()->get($this->url('m', $setoran, '/detail'))->assertOk()->assertSee('Jumlah jiwa kurang')->assertSee('Uang tunai yang diserahkan');

        $this->asPetugas()->get($this->url('m', $setoran, '/edit'))->assertOk()->assertSee('Jumlah jiwa kurang')->assertDontSee('name="masjid_id"', false);
        $this->asPetugas()->put($this->url('m', $setoran), $this->data([], '3'))->assertOk();
        $this->assertSame(Setoran::STATUS_RETURNED, $setoran->fresh()->status);
        $this->asPetugas()->put($this->url('m', $setoran, '/submit'))->assertOk();
        $this->asAdmin()->put($this->url('u', $setoran, '/verify'))->assertOk();

        $setoran->refresh();
        $this->assertSame(Setoran::STATUS_VERIFIED, $setoran->status);
        $this->assertSame($this->admin->id, $setoran->diverifikasi_oleh);
        $this->assertSame(self::TOTAL + 45000, $setoran->total());

        // Terverifikasi = terkunci, kecuali dikembalikan lagi.
        $this->asAdmin()->put($this->url('u', $setoran), $this->data())->assertStatus(409);
        $this->asAdmin()->delete($this->url('u', $setoran))->assertStatus(409);
        $this->asAdmin()->put($this->url('u', $setoran, '/return'), ['catatan_verifikasi' => 'Salah verifikasi'])->assertOk();
        $this->assertNull($setoran->fresh()->diverifikasi_oleh);
    }

    public function test_petugas_cannot_reach_other_masjid(): void
    {
        $setoran = $this->setoran(Setoran::STATUS_DRAFT);
        $this->asPetugas(PetugasMasjid::factory()->create());

        $this->get($this->url('m', $setoran, '/edit'))->assertNotFound();
        $this->get($this->url('m', $setoran, '/detail'))->assertNotFound();
        $this->put($this->url('m', $setoran), $this->data())->assertNotFound();
        $this->put($this->url('m', $setoran, '/submit'))->assertNotFound();
        $this->delete($this->url('m', $setoran))->assertNotFound();
        $this->post('/m/setoran/datatable', $this->dPayload(['draw' => 1, 'start' => 0, 'length' => 10]))->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_pengurus_inputs_on_behalf_of_masjid(): void
    {
        $this->asAdmin()->post('/u/setoran', $this->data())->assertStatus(422)->assertJsonValidationErrors('masjid_id');
        $this->asAdmin()->post('/u/setoran', $this->data(['masjid_id' => SecurityHelper::encode($this->petugas->masjid_id, false)]))->assertOk();

        $setoran = Setoran::firstOrFail();
        $this->assertSame(Setoran::STATUS_SUBMITTED, $setoran->status);
        $this->asAdmin()->get('/u/setoran/create')->assertOk()->assertSee('Tambah Setoran')->assertSee('name="masjid_id"', false);
        $html = $this->asAdmin()->get($this->url('u', $setoran, '/edit'))->assertOk()
            ->assertSee($this->petugas->masjid->name)->assertDontSee('name="masjid_id"', false)->getContent();
        $this->assertMatchesRegularExpression('/name="fitrah\[0\]\[jiwa_pr\]"\s+value="25"/', $html);
        $this->assertMatchesRegularExpression('/name="padi_gantang"\s+value="2.5"/', $html);
        $this->asAdmin()->put($this->url('u', $setoran), $this->data(['fitrah' => [['jiwa_lk' => '', 'jiwa_pr' => ''] + $this->data()['fitrah'][0]]]))->assertOk();
        $this->assertSame(2, $setoran->fresh()->totalJiwa());
        $this->asAdmin()->delete($this->url('u', $setoran))->assertOk();
        $this->assertSoftDeleted($setoran);
    }

    public function test_permissions(): void
    {
        $setoran = $this->setoran(Setoran::STATUS_SUBMITTED);
        $this->actingAs($this->makeUser('Operator'));

        $this->get('/u/setoran')->assertOk()->assertSee('Tambah Setoran');
        $this->get('/u/setoran/create')->assertOk();
        $this->ajax()->put($this->url('u', $setoran, '/verify'))->assertForbidden();
        $this->ajax()->put($this->url('u', $setoran, '/return'), ['catatan_verifikasi' => 'x'])->assertForbidden();
        $this->ajax()->delete($this->url('u', $setoran))->assertForbidden();
    }

    public function test_datatable_and_summary(): void
    {
        $this->setoran(Setoran::STATUS_VERIFIED);
        $this->setoran(Setoran::STATUS_SUBMITTED, ['tahap' => 2])->fitrah()->create(['ketentuan_zakat_id' => $this->periode->ketentuan()->first()->id, 'beras_lk' => 4]);
        $this->setoran(Setoran::STATUS_SUBMITTED, ['masjid_id' => Masjid::factory()->create(['name' => 'Masjid Lain'])->id]);
        $payload = fn(array $params = []) => $this->dPayload($params + ['draw' => 1, 'start' => 0, 'length' => 1]);

        $json = $this->asPetugas()->post('/m/setoran/datatable', $payload())->assertOk()->json();
        $this->assertSame(['setoran' => '1 dari 2 setoran', 'fitrah' => 'Rp 180.000', 'jiwa' => '4 jiwa', 'mal' => 'Rp 2.000.000', 'orang' => '2 orang', 'total' => 'Rp 2.180.000', 'uang_tunai' => 'Rp 2.000.000', 'beras' => '10 kg', 'padi' => '0 gantang', 'terverifikasi' => 'Rp 1.000.000'], $json['ringkasan']);
        $this->assertCount(1, $json['data']);
        $this->assertNotEmpty($json['data'][0]['DT_RowAttr']['data-id']);
        $this->assertArrayNotHasKey('masjid_id', $json['data'][0]);
        $this->assertStringNotContainsString('/edit', $json['data'][0]['dropdown_item']);

        $json = $this->asAdmin()->post('/datatable/zakat-fitrah/setoran', $payload([
            'search' => ['value' => 'Lain'],
            'columns' => [['data' => 'masjid_name', 'name' => '', 'searchable' => 'true', 'orderable' => 'false', 'search' => ['value' => '']]],
        ]))->assertOk()->json();
        $this->assertSame('Masjid Lain', $json['data'][0]['masjid_name']);
        $this->assertStringContainsString('verify-data', $json['data'][0]['dropdown_item']);
        $this->asAdmin()->post('/datatable/zakat-fitrah/setoran', $payload(['status' => 'verified']))->assertJsonPath('ringkasan.setoran', '1 dari 1 setoran');
    }

    public function test_periode_and_masjid_are_protected_once_used(): void
    {
        $this->asPetugas()->post('/m/setoran', $this->data())->assertOk();
        $setoran = Setoran::firstOrFail();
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
        $setoran->forceFill(['status' => Setoran::STATUS_VERIFIED])->save();
        $this->asAdmin()->put($periodeUrl, $periodeData(18000))->assertStatus(409);
        $this->asAdmin()->put($periodeUrl, $periodeData(18400))->assertOk();

        $this->petugas->delete();
        $this->asAdmin()->delete('/u/masjid/' . SecurityHelper::encode($this->petugas->masjid_id))->assertStatus(409);
    }
}
