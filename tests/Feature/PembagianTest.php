<?php

namespace Tests\Feature;

use App\Helpers\SecurityHelper;
use App\Models\Asnaf;
use App\Models\Masjid;
use App\Models\Mustahik;
use App\Models\Periode;
use App\Models\PetugasMasjid;
use App\Models\Pelaporan;
use App\Models\User;
use App\Services\ZakatFitrah\PembagianService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Pembagian zakat ke asnaf. Angka acuan dari lembar rekapitulasi UPZ 1447 H. */
class PembagianTest extends TestCase
{
    use RefreshDatabase;

    private Periode $periode;
    private PetugasMasjid $petugas;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRbac();
        $this->periode = Periode::factory()->open()->create();
        $this->periode->asnaf()->createMany(Asnaf::DEFAULTS);
        $this->petugas = PetugasMasjid::factory()->create();
        $this->admin = $this->makeUser('Admin UPZ');
    }

    private function asPetugas(): static
    {
        return $this->actingAs($this->petugas, 'masjid')->ajax();
    }

    private function asAdmin(): static
    {
        return $this->actingAs($this->admin, 'web')->ajax();
    }

    private function url(string $action = ''): string
    {
        return '/u/pembagian/' . SecurityHelper::encode($this->periode->id) . $action;
    }

    private function hasil(): array
    {
        return app(PembagianService::class)->calculate($this->periode->fresh());
    }

    /** @param int[] $jumlah urut sesuai daftar asnaf */
    private function mustahik(array $jumlah): array
    {
        return ['mustahik' => $this->periode->asnaf()->get()->map(fn($row, $i) => ['asnaf_id' => SecurityHelper::encode($row->id, false), 'jumlah' => $jumlah[$i] ?? null])->all()];
    }

    private function isi(int $masjidId, array $jumlah): void
    {
        $this->asAdmin()->put($this->url('/mustahik/' . SecurityHelper::encode($masjidId)), $this->mustahik($jumlah))->assertOk();
    }

    private function asnaf(array $changes = []): array
    {
        return ['asnaf' => array_replace($this->periode->asnaf()->get()
            ->map(fn($row) => ['id' => SecurityHelper::encode($row->id)] + $row->only(['name', 'persen_fitrah', 'persen_mal', 'persen_voucher']))->all(), $changes)];
    }

    private function pelaporan(array $attributes): Pelaporan
    {
        return Pelaporan::factory()->status(Pelaporan::STATUS_VERIFIED)->create($attributes + ['periode_id' => $this->periode->id, 'masjid_id' => $this->petugas->masjid_id]);
    }

    /** Total 1447 H: fitrah Rp 29.796.000, mal Rp 310.242.000; Al-Majid menerima Rp 27.881.000. */
    private function rekap1447(): Masjid
    {
        $ketentuan = $this->periode->ketentuan()->createMany([['name' => 'A', 'harga_per_kg' => 1000], ['name' => 'B', 'harga_per_kg' => 400]]);
        $lain = Masjid::factory()->create();
        // 1.448 x 2.500 + 1 x 1.000 = Rp 3.621.000; sisanya 10.470 x 2.500 = Rp 26.175.000.
        $this->pelaporan(['mal_nominal' => 24260000])->fitrah()->createMany([
            ['ketentuan_zakat_id' => $ketentuan[0]->id, 'jiwa_lk' => 1448, 'jiwa_pr' => 0],
            ['ketentuan_zakat_id' => $ketentuan[1]->id, 'jiwa_lk' => 1, 'jiwa_pr' => 0],
        ]);
        $this->pelaporan(['masjid_id' => $lain->id, 'mal_nominal' => 285982000])->fitrah()->create(['ketentuan_zakat_id' => $ketentuan[0]->id, 'jiwa_lk' => 10470, 'jiwa_pr' => 0]);
        $this->isi($this->petugas->masjid_id, [1, 37, 11, 2]);
        $this->isi($lain->id, [42, 441, 100, 133]);

        return $lain;
    }

    public function test_calculation_matches_1447_sheet(): void
    {
        $this->rekap1447();
        $hasil = $this->hasil();

        $this->assertSame([29796000, 310242000], [$hasil['fitrah'], $hasil['mal']]);
        $this->assertSame([55475100, 172875780, 24819360, 24819360], $hasil['asnaf']->pluck('dana')->all());
        $this->assertSame([43, 478, 111, 135], $hasil['asnaf']->pluck('jumlah')->all());
        $this->assertSame([1290118, 361664, 223597, 183847], $hasil['asnaf']->pluck('per_orang')->all());
        $this->assertSame([0, 0, 223597, 183847], $hasil['asnaf']->pluck('tunai')->all());

        // Lembar Al-Majid: Rp 25.053.729,56 (beda pembulatan per orang).
        $masjid = $hasil['masjid']->firstWhere('id', $this->petugas->masjid_id);
        $this->assertSame(27881000, $masjid['penerimaan']);
        $this->assertSame(27881000 - 11 * 223597 - 2 * 183847, $masjid['disetor']);

        // Sisa 20% zakat mal + pembulatan, dan semua uang tercatat.
        $this->assertEqualsWithDelta(62048400, $hasil['sisa'], $hasil['asnaf']->sum('jumlah'));
        $this->assertSame($hasil['disetor'], $hasil['voucher'] + $hasil['sisa']);
    }

    public function test_percentages_are_dynamic_per_periode(): void
    {
        $this->rekap1447();
        // Fakir 60% tunai 40% voucher, dan sisa 20% zakat mal dialihkan ke asnaf baru.
        $data = $this->asnaf([4 => ['name' => 'Mualaf', 'persen_mal' => '20', 'persen_fitrah' => '']]);
        $data['asnaf'][0]['persen_voucher'] = '40';
        $this->asAdmin()->put($this->url('/asnaf'), $data)->assertOk();

        $hasil = $this->hasil();
        $this->assertSame(['Fakir', 'Miskin', 'Amil', 'Sabilillah', 'Mualaf'], $hasil['asnaf']->pluck('name')->all());
        $this->assertSame(62048400, $hasil['asnaf'][4]['dana']);
        $this->assertSame([516047, 1290118 - 516047], [$hasil['asnaf'][0]['voucher'], $hasil['asnaf'][0]['tunai']]);
        $this->assertDatabaseHas('log_aktivitas', ['action' => 'UPDATE', 'user_id' => $this->admin->id]);

        // Asnaf yang sudah ada penerimanya tidak bisa dihapus, yang kosong bisa.
        $data = $this->asnaf();
        $this->asAdmin()->put($this->url('/asnaf'), ['asnaf' => array_slice($data['asnaf'], 1)])->assertStatus(409);
        $this->assertSame(5, $this->periode->asnaf()->count());
        $this->asAdmin()->put($this->url('/asnaf'), ['asnaf' => array_slice($data['asnaf'], 0, 4)])->assertOk();
        $this->assertSame(4, $this->periode->asnaf()->count());
    }

    public function test_validation(): void
    {
        $data = $this->asnaf();
        $data['asnaf'][2]['persen_mal'] = '28.01';
        $this->asAdmin()->put($this->url('/asnaf'), $data)->assertStatus(422)->assertJsonValidationErrors(['asnaf' => 'zakat mal tidak boleh lebih dari 100%']);
        $data['asnaf'][2]['persen_mal'] = '28';
        $this->asAdmin()->put($this->url('/asnaf'), $data)->assertOk();
        $data['asnaf'][2]['name'] = 'fakir';
        $this->asAdmin()->put($this->url('/asnaf'), $data)->assertStatus(422)->assertJsonValidationErrors('asnaf.2.name');
        $this->asAdmin()->put($this->url('/asnaf'), [])->assertStatus(422);

        $this->asPetugas()->put('/m/pembagian/' . SecurityHelper::encode($this->periode->id) . '/mustahik', $this->mustahik([-1]))->assertJsonValidationErrors('mustahik.0.jumlah');
        // Asnaf milik periode lain ditolak.
        $asing = Periode::factory()->create()->asnaf()->create(['name' => 'X']);
        $this->asPetugas()->put('/m/pembagian/' . SecurityHelper::encode($this->periode->id) . '/mustahik', ['mustahik' => [['asnaf_id' => SecurityHelper::encode($asing->id), 'jumlah' => 1]]])->assertStatus(409);
        $this->assertSame(0, Mustahik::count());
    }

    public function test_finalize_locks_the_numbers(): void
    {
        $this->asAdmin()->put($this->url('/finalize'))->assertStatus(409);
        $pelaporan = $this->pelaporan(['mal_nominal' => 1000000]);
        $this->asAdmin()->put($this->url('/finalize'))->assertStatus(409)->assertJsonPath('message', 'Belum ada jumlah penerima untuk asnaf: Fakir, Miskin, Amil, Sabilillah.');
        $this->isi($this->petugas->masjid_id, [1, 2, 3, 4]);
        $baru = $this->pelaporan(['tahap' => 2]);
        $baru->forceFill(['status' => Pelaporan::STATUS_SUBMITTED])->save();
        $this->asAdmin()->put($this->url('/finalize'))->assertStatus(409);
        $baru->forceFill(['status' => Pelaporan::STATUS_RETURNED])->save();
        $this->asAdmin()->put($this->url('/finalize'))->assertOk();

        $baru->forceFill(['status' => Pelaporan::STATUS_SUBMITTED])->save();
        $pelaporanUrl = fn(Pelaporan $row, string $aksi) => '/u/pelaporan/' . SecurityHelper::encode($row->id) . "/$aksi";
        $this->asAdmin()->put($pelaporanUrl($baru, 'verify'))->assertStatus(409);
        $this->asAdmin()->put($pelaporanUrl($pelaporan, 'return'), ['catatan_verifikasi' => 'x'])->assertStatus(409);
        $this->asAdmin()->put($this->url('/asnaf'), $this->asnaf())->assertStatus(409);
        $this->asAdmin()->put($this->url('/mustahik/' . SecurityHelper::encode($this->petugas->masjid_id)), $this->mustahik([9]))->assertStatus(409);
        $this->asAdmin()->put($this->url('/finalize'))->assertStatus(409);
        $this->asAdmin()->get('/u/pembagian')->assertOk()->assertSee('Batalkan Penetapan')->assertDontSee('Atur Persentase');

        $this->asAdmin()->put($this->url('/unfinalize'))->assertOk();
        $this->asAdmin()->put($this->url('/unfinalize'))->assertStatus(409);
        $this->asAdmin()->put($pelaporanUrl($baru, 'verify'))->assertOk();
    }

    public function test_petugas_fills_own_masjid_and_sees_result_after_finalized(): void
    {
        $lain = $this->rekap1447();
        $url = '/m/pembagian/' . SecurityHelper::encode($this->periode->id) . '/mustahik';
        $this->asPetugas()->put($url, $this->mustahik([2, 0, 11, 2]) + ['masjid_id' => SecurityHelper::encode($lain->id)])->assertOk();
        $this->assertSame([2, 11, 2], Mustahik::where('masjid_id', $this->petugas->masjid_id)->orderBy('asnaf_id')->pluck('jumlah')->all());
        $this->assertSame(4, Mustahik::where('masjid_id', $lain->id)->count());

        $this->asPetugas()->get('/m/pembagian')->assertOk()->assertSee('belum ditetapkan')->assertSee('Jumlah Penerima Zakat')->assertDontSee('Rp 223.597')->assertDontSee($lain->name);
        $this->asAdmin()->put($this->url('/finalize'))->assertOk();
        $this->asPetugas()->get('/m/pembagian')->assertOk()->assertSee('Rp 223.597')->assertSee('Disetor ke UPZ')->assertDontSee('form_mustahik');
        $this->asPetugas()->put($url, $this->mustahik([1]))->assertStatus(409);

        $this->asAdmin()->put($this->url('/unfinalize'))->assertOk();
        $this->travelTo($this->periode->tanggal_tutup->addDay());
        $this->asPetugas()->put($url, $this->mustahik([1]))->assertStatus(409);
        // Pengurus tetap bisa mengoreksi setelah periode ditutup.
        $this->isi($this->petugas->masjid_id, [1]);
    }

    public function test_petugas_is_reminded_to_fill_mustahik(): void
    {
        $pesan = 'Jumlah penerima asnaf belum diisi';
        // Isian masjid lain dan isian di periode lain tidak menghilangkan pengingat.
        $this->isi(Masjid::factory()->create()->id, [1]);
        $lama = Periode::factory()->closed()->create()->asnaf()->create(['name' => 'Fakir']);
        Mustahik::create(['asnaf_id' => $lama->id, 'masjid_id' => $this->petugas->masjid_id, 'jumlah' => 5]);
        $this->asPetugas()->get('/m/pelaporan')->assertOk()->assertSee($pesan);

        $this->periode->forceFill(['pembagian_ditetapkan_at' => now()])->save();
        $this->asPetugas()->get('/m/pelaporan')->assertOk()->assertDontSee($pesan);
        $this->periode->forceFill(['pembagian_ditetapkan_at' => null])->save();

        $this->isi($this->petugas->masjid_id, [0, 3]);
        $this->asPetugas()->get('/m/pelaporan')->assertOk()->assertDontSee($pesan);

        Mustahik::query()->delete();
        $this->travelTo($this->periode->tanggal_tutup->addDay());
        $this->asPetugas()->get('/m/pelaporan')->assertOk()->assertDontSee($pesan);
    }

    public function test_pengurus_sees_masjid_without_mustahik(): void
    {
        $lain = Masjid::factory()->create(['name' => 'Masjid Belum Isi']);
        $this->isi($this->petugas->masjid_id, [1, 2, 3, 4]);
        $this->pelaporan(['mal_nominal' => 1000000]);
        $this->asAdmin()->get('/u/pembagian')->assertOk()
            ->assertSeeText('1 masjid belum mengisi jumlah penerima: Masjid Belum Isi.')
            ->assertSee("text: '1 masjid belum mengisi jumlah penerima. Persentase", false);

        $this->isi($lain->id, [1]);
        $this->asAdmin()->get('/u/pembagian')->assertOk()->assertDontSee('belum mengisi jumlah penerima');
        // Hanya pengingat: penetapan tetap bisa dilakukan.
        $this->isi($lain->id, []);
        $this->asAdmin()->put($this->url('/finalize'))->assertOk();
        $this->asAdmin()->get('/u/pembagian')->assertOk()->assertDontSee('belum mengisi jumlah penerima');
    }

    public function test_dashboard_guides_pengurus(): void
    {
        $lain = Masjid::factory()->create(['name' => 'Masjid Belum Lapor']);
        $pelaporan = $this->pelaporan(['mal_nominal' => 1000000]);
        $pelaporan->forceFill(['status' => Pelaporan::STATUS_SUBMITTED])->save();
        $buka = fn() => $this->asAdmin()->get('/u/dashboard')->assertOk();

        $buka()->assertSee('1 laporan perlu diperiksa. 1 masjid belum melapor: Masjid Belum Lapor.')->assertSee('Periksa dulu semua laporan yang masuk.')->assertDontSee('Tetapkan Pembagian');
        $this->asAdmin()->get('/u/pembagian')->assertOk()->assertSeeInOrder(['id="btn_finalize"', 'disabled'], false);

        $pelaporan->forceFill(['status' => Pelaporan::STATUS_VERIFIED])->save();
        $buka()->assertSee('Belum ada penerima untuk: Fakir');
        $this->isi($this->petugas->masjid_id, [1, 2, 3, 4]);
        $this->isi($lain->id, [1]);
        $buka()->assertSee('Semua masjid sudah mengisi.')->assertSee('Tetapkan Pembagian');

        $this->asAdmin()->put($this->url('/finalize'))->assertOk();
        $buka()->assertSee('Pembagian sudah selesai ditetapkan')->assertDontSee('Yang perlu dikerjakan');

        // Tanpa izin penetapan / edit, langkah dan tombolnya tidak ditawarkan.
        $this->asAdmin()->put($this->url('/unfinalize'))->assertOk();
        $this->actingAs($this->makeUser('Operator'))->get('/u/dashboard')->assertOk()->assertSee('Periksa laporan masjid')->assertDontSee('Tetapkan pembagian')->assertDontSee('Isi Penerima');
    }

    public function test_dashboard_without_periode(): void
    {
        $this->periode->delete();
        $this->asAdmin()->get('/u/dashboard')->assertOk()->assertSee('Belum ada periode')->assertSee('Buat Periode');
        Periode::factory()->create();
        $this->asAdmin()->get('/u/dashboard')->assertOk()->assertSee('belum dibuka')->assertSee('Lihat Periode');
    }

    public function test_pages_and_permissions(): void
    {
        // Periode yang belum dibuka terlihat pengurus, tidak terlihat masjid.
        $nanti = Periode::factory()->create();
        $query = '?periode=' . SecurityHelper::encode($nanti->id, false);
        $this->asAdmin()->get('/u/pembagian' . $query)->assertOk();
        $this->asAdmin()->get('/u/pembagian')->assertOk()->assertSee('Atur Persentase')->assertSee('Isi jumlah penerima')->assertSee($this->petugas->masjid->name);
        $this->asAdmin()->get('/u/pembagian?periode=ngawur')->assertNotFound();

        $this->actingAs($this->makeUser('Operator'));
        $this->get('/u/pembagian')->assertOk()->assertDontSee('Atur Persentase')->assertDontSee('Tetapkan Pembagian');
        $this->ajax()->put($this->url('/asnaf'), $this->asnaf())->assertForbidden();
        $this->ajax()->put($this->url('/finalize'))->assertForbidden();
        $this->ajax()->put($this->url('/mustahik/' . SecurityHelper::encode($this->petugas->masjid_id)), $this->mustahik([1]))->assertForbidden();

        // Terakhir: controller di-cache per route dalam satu test, jadi halaman masjid menimpa data view halaman pengurus.
        $this->asPetugas()->get('/m/pembagian' . $query)->assertNotFound();
    }

    public function test_new_periode_copies_percentages_and_masjid_is_protected(): void
    {
        $this->periode->asnaf()->where('name', 'Amil')->update(['persen_mal' => 12.5]);
        $this->asAdmin()->post('/u/periode', [
            'tahun_hijriah' => 1550, 'tanggal_buka' => '2030-01-01', 'tanggal_tutup' => '2030-01-31', 'takaran_beras' => '2.5',
            'harga_padi' => '10000', 'ketentuan' => [['name' => 'A', 'harga_per_kg' => '18000']],
        ])->assertOk();
        $baru = Periode::where('tahun_hijriah', 1550)->firstOrFail();
        $this->assertSame([15.0, 49.0, 12.5, 8.0], $baru->asnaf->pluck('persen_mal')->all());

        $masjid = Masjid::factory()->create();
        $this->isi($masjid->id, [0, 0, 6, 0]);
        $this->asAdmin()->delete('/u/masjid/' . SecurityHelper::encode($masjid->id))->assertStatus(409);
        $this->isi($masjid->id, []);
        $this->asAdmin()->delete('/u/masjid/' . SecurityHelper::encode($masjid->id))->assertOk();
    }
}
