<?php

namespace App\Services\Masjid;

use App\Helpers\FunctionHelper;
use App\Models\Mustahik;
use App\Models\Periode;
use App\Models\Pelaporan;
use App\Services\ZakatFitrah\PelaporanService as PelaporanPengurusService;
use Illuminate\Http\Request;

/**
 * Laporan milik masjid yang login. Setiap id dicek milik masjid itu (selain itu 404), lalu perubahan data & log
 * diteruskan ke service pengurus.
 */
class PelaporanService
{
    public function __construct(private PelaporanPengurusService $pelaporanService) {}

    private function masjidId(): int
    {
        return auth('masjid')->user()->masjid_id;
    }

    private function ownId($id): int
    {
        return Pelaporan::where('masjid_id', $this->masjidId())->findOrFail($id)->id;
    }

    /** `tugas`: lihat tugas(), null bila periode yang ditampilkan sedang tidak dibuka. */
    public function pageData(?string $encodedPeriode): array
    {
        $data = $this->pelaporanService->pageData($encodedPeriode, false);

        return $data + ['tugas' => $data['periode']?->status === Periode::STATUS_OPEN ? $this->tugas($data['periode']) : null];
    }

    /** Untuk dashboard: periode yang sedang dibuka (null bila tidak ada) dan yang perlu dikerjakan masjid ini. */
    public function dashboardData(): array
    {
        $periode = Periode::withStatus(Periode::STATUS_OPEN)->first();

        return ['periode' => $periode, 'tugas' => $periode ? $this->tugas($periode) : null];
    }

    /**
     * Keadaan tugas masjid ini di sebuah periode: jumlah laporan per keadaan dan jumlah penerima yang sudah diisi.
     *
     * @return array{belumDikirim:int, perluDiperbaiki:int, terkirim:int, penerima:int, isiPenerima:bool}
     */
    private function tugas(Periode $periode): array
    {
        $jumlah = $periode->pelaporan()->where('masjid_id', $this->masjidId())->pluck('status')->countBy();
        $penerima = (int) Mustahik::where('masjid_id', $this->masjidId())->whereIn('asnaf_id', $periode->asnaf()->pluck('id'))->sum('jumlah');

        return [
            'belumDikirim' => $jumlah->get(Pelaporan::STATUS_DRAFT, 0),
            'perluDiperbaiki' => $jumlah->get(Pelaporan::STATUS_RETURNED, 0),
            'terkirim' => $jumlah->get(Pelaporan::STATUS_SUBMITTED, 0) + $jumlah->get(Pelaporan::STATUS_VERIFIED, 0),
            'penerima' => $penerima,
            // Masih perlu diisi: setelah pembagian ditetapkan jumlahnya terkunci.
            'isiPenerima' => !$penerima && !$periode->pembagian_ditetapkan_at,
        ];
    }

    public function formData($id = null): array
    {
        return $this->pelaporanService->formData($id === null ? null : $this->ownId($id), Pelaporan::EDITABLE_MASJID);
    }

    public function detail($id): Pelaporan
    {
        return $this->pelaporanService->detail($this->ownId($id));
    }

    /** $kirim: langsung diajukan ke UPZ; selain itu disimpan sebagai draf. */
    public function create(array $data, bool $kirim = false): Pelaporan
    {
        return $this->pelaporanService->create($this->masjidId(), $data, $kirim ? Pelaporan::STATUS_SUBMITTED : Pelaporan::STATUS_DRAFT);
    }

    public function update($id, array $data, bool $kirim = false): void
    {
        $this->pelaporanService->update($this->ownId($id), $data, Pelaporan::EDITABLE_MASJID, $kirim ? Pelaporan::STATUS_SUBMITTED : null);
    }

    public function submit($id): void
    {
        $this->pelaporanService->submit($this->ownId($id));
    }

    public function delete($id): void
    {
        $this->pelaporanService->delete($this->ownId($id), Pelaporan::EDITABLE_MASJID);
    }

    public function datatable(Request $request)
    {
        $query = Pelaporan::query()->where('masjid_id', $this->masjidId());

        return $this->pelaporanService->buildDatatable($request, $query, function (Pelaporan $row) {
            if (!in_array($row->status, Pelaporan::EDITABLE_MASJID, true)) {
                return '';
            }

            $html = '';
            if ($row->periode->status === Periode::STATUS_OPEN) {
                $html .= FunctionHelper::renderDropdownMenuItem('submit-data', '<i class="ph-duotone ph-paper-plane-tilt"></i>Kirim ke UPZ')
                    . $this->pelaporanService->editItem($row, 'masjid.pelaporan.edit');
            }

            return $html . FunctionHelper::renderDropdownMenuItem('delete-data');
        });
    }
}
