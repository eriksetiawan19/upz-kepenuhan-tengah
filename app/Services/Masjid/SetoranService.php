<?php

namespace App\Services\Masjid;

use App\Helpers\FunctionHelper;
use App\Models\Periode;
use App\Models\Setoran;
use App\Services\ZakatFitrah\SetoranService as SetoranPengurusService;
use Illuminate\Http\Request;

/**
 * Setoran milik masjid yang login. Setiap id dicek milik masjid itu (selain itu 404), lalu perubahan data & log
 * diteruskan ke service pengurus.
 */
class SetoranService
{
    public function __construct(private SetoranPengurusService $setoranService) {}

    private function masjidId(): int
    {
        return auth('masjid')->user()->masjid_id;
    }

    private function ownId($id): int
    {
        return Setoran::where('masjid_id', $this->masjidId())->findOrFail($id)->id;
    }

    public function pageData(): array
    {
        return $this->setoranService->pageData();
    }

    public function formData($id = null): array
    {
        return $this->setoranService->formData($id === null ? null : $this->ownId($id), Setoran::EDITABLE_MASJID);
    }

    public function detail($id): Setoran
    {
        return $this->setoranService->detail($this->ownId($id));
    }

    public function create(array $data): Setoran
    {
        return $this->setoranService->create($this->masjidId(), $data, Setoran::STATUS_DRAFT);
    }

    public function update($id, array $data): void
    {
        $this->setoranService->update($this->ownId($id), $data, Setoran::EDITABLE_MASJID, null);
    }

    public function submit($id): void
    {
        $this->setoranService->submit($this->ownId($id));
    }

    public function delete($id): void
    {
        $this->setoranService->delete($this->ownId($id), Setoran::EDITABLE_MASJID);
    }

    public function datatable(Request $request)
    {
        $query = Setoran::query()->where('masjid_id', $this->masjidId());

        return $this->setoranService->buildDatatable($request, $query, function (Setoran $row) {
            if (!in_array($row->status, Setoran::EDITABLE_MASJID, true)) {
                return '';
            }

            $html = '';
            if ($row->periode->status === Periode::STATUS_OPEN) {
                $html .= FunctionHelper::renderDropdownMenuItem('submit-data', '<i class="ph-duotone ph-paper-plane-tilt"></i>Ajukan')
                    . $this->setoranService->editItem($row, 'masjid.setoran.edit');
            }

            return $html . FunctionHelper::renderDropdownMenuItem('delete-data');
        });
    }
}
