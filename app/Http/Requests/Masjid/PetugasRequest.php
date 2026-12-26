<?php

namespace App\Http\Requests\Masjid;

use App\Http\Requests\User\Master\PetugasMasjidRequest;

/** Aturan sama dengan form pengurus, tanpa masjid_id: masjid selalu diambil dari petugas yang login (PetugasService). */
class PetugasRequest extends PetugasMasjidRequest
{
    public function rules(): array
    {
        return collect(parent::rules())->except('masjid_id')->all();
    }
}
