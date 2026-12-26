<?php

namespace App\Http\Requests\User\ZakatFitrah;

use App\Helpers\SecurityHelper;
use App\Models\Periode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PeriodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('id') ? SecurityHelper::decode($this->route('id')) : null;

        return [
            // Rentang tahun mencegah tahun Masehi (mis. 2027) terisi di sini.
            'tahun_hijriah' => ['required', 'integer', 'between:1440,1600', Rule::unique(Periode::class, 'tahun_hijriah')->ignore($id)->withoutTrashed()],
            'tanggal_buka' => 'required|date_format:Y-m-d',
            'tanggal_tutup' => 'required|date_format:Y-m-d|after_or_equal:tanggal_buka',
            'takaran_beras' => 'required|numeric|between:0.01,100',
            'ketentuan' => 'required|array|max:50',
            'ketentuan.*.id' => 'nullable',
            'ketentuan.*.name' => 'required|string|max:100|distinct:ignore_case',
            'ketentuan.*.description' => 'nullable|string|max:255',
            'ketentuan.*.harga_per_kg' => 'required|integer|between:1,10000000',
        ];
    }

    /** id ketentuan ter-encode; yang kosong/tidak valid menjadi null = ketentuan baru. */
    protected function prepareForValidation(): void
    {
        if (is_array($this->input('ketentuan'))) {
            $this->merge(['ketentuan' => array_map(
                fn($ketentuan) => is_array($ketentuan) ? ['id' => SecurityHelper::decode($ketentuan['id'] ?? null)] + $ketentuan : $ketentuan,
                $this->input('ketentuan')
            )]);
        }
    }
}
