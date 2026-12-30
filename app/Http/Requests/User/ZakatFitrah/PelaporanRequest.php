<?php

namespace App\Http\Requests\User\ZakatFitrah;

use App\Exceptions\AppException;
use App\Helpers\SecurityHelper;
use App\Models\Masjid;
use App\Models\Periode;
use App\Services\ZakatFitrah\PelaporanService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Laporan selalu diisi untuk periode yang sedang dibuka. */
class PelaporanRequest extends FormRequest
{
    private const JUMLAH = 'nullable|integer|between:0,100000';

    private Periode $periode;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'tanggal' => ['required', 'date_format:Y-m-d', 'after_or_equal:' . $this->periode->tanggal_buka->format('Y-m-d'), 'before_or_equal:' . today()->format('Y-m-d')],
            'fitrah' => 'nullable|array',
            'fitrah.*.ketentuan_id' => ['required', 'distinct', Rule::in($this->periode->ketentuan()->pluck('id'))],
            'fitrah.*.jiwa_lk' => self::JUMLAH,
            'fitrah.*.jiwa_pr' => self::JUMLAH,
            'fitrah.*.beras_lk' => self::JUMLAH,
            'fitrah.*.beras_pr' => self::JUMLAH,
            'padi_orang' => self::JUMLAH,
            'padi_gantang' => 'nullable|numeric|between:0,1000000',
            'mal_orang' => self::JUMLAH,
            'mal_nominal' => 'nullable|integer|between:0,100000000000',
            'catatan' => 'nullable|string|max:500',
        ];

        // Masjid tidak bisa diganti saat edit.
        if (!$this->route('id')) {
            $rules['masjid_id'] = ['required', Rule::exists(Masjid::class, 'id')->withoutTrashed()];
        }

        return $rules;
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $isi = fn(string $field) => (float) $this->input($field) > 0;
            foreach ([['padi_orang', 'padi_gantang'], ['mal_orang', 'mal_nominal']] as [$orang, $jumlah]) {
                if ($isi($orang) !== $isi($jumlah)) {
                    $validator->errors()->add($isi($orang) ? $jumlah : $orang, 'Jumlah orang dan jumlah zakatnya harus diisi keduanya.');
                }
            }

            if ($isi('padi_gantang') && !$this->periode->harga_padi) {
                $validator->errors()->add('padi_gantang', 'Harga padi periode ini belum diisi pengurus UPZ.');
            }

            $fitrah = collect($this->input('fitrah'))->sum(fn($baris) => array_sum(Arr::only($baris, ['jiwa_lk', 'jiwa_pr', 'beras_lk', 'beras_pr'])));
            if (!$fitrah && !$isi('padi_orang') && !$isi('padi_gantang') && !$isi('mal_orang') && !$isi('mal_nominal')) {
                $validator->errors()->add('isian', 'Isi minimal satu penerimaan zakat.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'tanggal.after_or_equal' => 'Tanggal laporan tidak boleh sebelum periode dibuka.',
            'tanggal.before_or_equal' => 'Tanggal laporan tidak boleh melewati hari ini.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->periode = Periode::withStatus(Periode::STATUS_OPEN)->first()
            ?? throw new AppException(PelaporanService::MSG_NO_OPEN_PERIODE, 409);

        $this->merge(['masjid_id' => SecurityHelper::decode($this->input('masjid_id'))]);
        if (is_array($this->input('fitrah'))) {
            $this->merge(['fitrah' => array_map(
                fn($baris) => is_array($baris) ? ['ketentuan_id' => SecurityHelper::decode($baris['ketentuan_id'] ?? null)] + $baris : $baris,
                $this->input('fitrah')
            )]);
        }
    }
}
