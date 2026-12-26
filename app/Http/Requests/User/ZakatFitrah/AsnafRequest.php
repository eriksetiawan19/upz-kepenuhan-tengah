<?php

namespace App\Http\Requests\User\ZakatFitrah;

use App\Helpers\SecurityHelper;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** Daftar asnaf beserta persentasenya untuk satu periode. */
class AsnafRequest extends FormRequest
{
    private const PERSEN = 'required|numeric|decimal:0,2|between:0,100';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'asnaf' => 'required|array|max:20',
            'asnaf.*.id' => 'nullable',
            'asnaf.*.name' => 'required|string|max:100|distinct:ignore_case',
            'asnaf.*.persen_fitrah' => self::PERSEN,
            'asnaf.*.persen_mal' => self::PERSEN,
            'asnaf.*.persen_voucher' => self::PERSEN,
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            foreach (['persen_fitrah' => 'zakat fitrah', 'persen_mal' => 'zakat mal'] as $field => $label) {
                if (round(collect($this->input('asnaf'))->sum($field), 2) > 100) {
                    $validator->errors()->add('asnaf', "Total persentase dari $label tidak boleh lebih dari 100%.");
                }
            }
        }];
    }

    /** id asnaf ter-encode; yang kosong/tidak valid menjadi null = asnaf baru. Persentase kosong = 0. */
    protected function prepareForValidation(): void
    {
        if (is_array($this->input('asnaf'))) {
            $this->merge(['asnaf' => array_map(fn($baris) => is_array($baris) ? [
                'id' => SecurityHelper::decode($baris['id'] ?? null),
                'persen_fitrah' => ($baris['persen_fitrah'] ?? null) ?: 0,
                'persen_mal' => ($baris['persen_mal'] ?? null) ?: 0,
                'persen_voucher' => ($baris['persen_voucher'] ?? null) ?: 0,
            ] + $baris : $baris, $this->input('asnaf'))]);
        }
    }
}
