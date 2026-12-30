<?php

namespace App\Http\Requests\Masjid;

use App\Http\Requests\User\ZakatFitrah\PelaporanRequest as PelaporanPengurusRequest;

/** Aturan sama dengan form pengurus, tanpa masjid_id: masjid selalu diambil dari petugas yang login (PelaporanService). */
class PelaporanRequest extends PelaporanPengurusRequest
{
    public function rules(): array
    {
        return collect(parent::rules())->except('masjid_id')->all();
    }
}
