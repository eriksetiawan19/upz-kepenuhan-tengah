<?php

namespace App\Services\ZakatFitrah;

use App\Models\Periode;

/** Dashboard pengurus: periode yang sedang berjalan dan keadaan pekerjaannya. */
class DashboardService
{
    public function __construct(private PeriodeService $periodeService, private PembagianService $pembagianService) {}

    /** Periode yang dibuka, atau yang terakhir ditutup (null bila belum ada), beserta hitungan pembagiannya. */
    public function pageData(): array
    {
        $periode = $this->periodeService->selected(null, false);

        return [
            'periode' => $periode,
            'hasil' => $periode ? $this->pembagianService->calculate($periode) : null,
            'berikutnya' => Periode::withStatus(Periode::STATUS_UPCOMING)->orderBy('tanggal_buka')->first(),
        ];
    }
}
