<?php

namespace App\Services\Masjid;

use App\Services\ZakatFitrah\PembagianService as PembagianPengurusService;

/** Pembagian zakat untuk masjid yang login: isi jumlah penerima, dan lihat hasilnya setelah ditetapkan UPZ. */
class PembagianService
{
    public function __construct(private PembagianPengurusService $pembagianService) {}

    private function masjidId(): int
    {
        return auth('masjid')->user()->masjid_id;
    }

    /** Hanya angka masjid ini yang diteruskan ke view, tanpa data masjid lain. */
    public function pageData(?string $encodedPeriode): array
    {
        $data = $this->pembagianService->pageData($encodedPeriode, false);
        $hasil = $data['hasil'];
        unset($data['hasil']);

        return $data + [
            'asnaf' => $hasil['asnaf'] ?? collect(),
            'masjid' => $hasil ? $hasil['masjid']->firstWhere('id', $this->masjidId()) : null,
        ];
    }

    public function updateMustahik($periodeId, array $daftar): void
    {
        $this->pembagianService->updateMustahik($periodeId, $this->masjidId(), $daftar, true);
    }
}
