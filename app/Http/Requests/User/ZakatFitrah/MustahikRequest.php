<?php

namespace App\Http\Requests\User\ZakatFitrah;

use App\Helpers\SecurityHelper;
use Illuminate\Foundation\Http\FormRequest;

/** Jumlah penerima per asnaf untuk satu masjid. Kepemilikan asnaf_id dicek PembagianService. */
class MustahikRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'mustahik' => 'required|array',
            'mustahik.*.asnaf_id' => 'required|distinct',
            'mustahik.*.jumlah' => 'nullable|integer|between:0,100000',
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_array($this->input('mustahik'))) {
            $this->merge(['mustahik' => array_map(
                fn($baris) => is_array($baris) ? ['asnaf_id' => SecurityHelper::decode($baris['asnaf_id'] ?? null)] + $baris : $baris,
                $this->input('mustahik')
            )]);
        }
    }
}
