<?php

namespace App\Http\Requests\Masjid;

use App\Http\Requests\User\ZakatFitrah\SetoranRequest as SetoranPengurusRequest;

/** Aturan sama dengan form pengurus, tanpa masjid_id: masjid selalu diambil dari petugas yang login (SetoranService). */
class SetoranRequest extends SetoranPengurusRequest
{
    public function rules(): array
    {
        return collect(parent::rules())->except('masjid_id')->all();
    }
}
