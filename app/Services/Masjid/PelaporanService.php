<?php

namespace App\Services\Masjid;

use App\Helpers\FunctionHelper;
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

    public function pageData(): array
    {
        return $this->pelaporanService->pageData();
    }

    public function formData($id = null): array
    {
        return $this->pelaporanService->formData($id === null ? null : $this->ownId($id), Pelaporan::EDITABLE_MASJID);
    }

    public function detail($id): Pelaporan
    {
        return $this->pelaporanService->detail($this->ownId($id));
    }

    public function create(array $data): Pelaporan
    {
        return $this->pelaporanService->create($this->masjidId(), $data, Pelaporan::STATUS_DRAFT);
    }

    public function update($id, array $data): void
    {
        $this->pelaporanService->update($this->ownId($id), $data, Pelaporan::EDITABLE_MASJID, null);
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
                $html .= FunctionHelper::renderDropdownMenuItem('submit-data', '<i class="ph-duotone ph-paper-plane-tilt"></i>Ajukan')
                    . $this->pelaporanService->editItem($row, 'masjid.pelaporan.edit');
            }

            return $html . FunctionHelper::renderDropdownMenuItem('delete-data');
        });
    }
}
