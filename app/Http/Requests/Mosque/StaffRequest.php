<?php

namespace App\Http\Requests\Mosque;

use App\Http\Requests\User\Master\MosqueStaffRequest;

/** Aturan sama dengan form pengurus, tanpa mosque_id: masjid selalu diambil dari petugas yang login (StaffService). */
class StaffRequest extends MosqueStaffRequest
{
    public function rules(): array
    {
        return collect(parent::rules())->except('mosque_id')->all();
    }
}
