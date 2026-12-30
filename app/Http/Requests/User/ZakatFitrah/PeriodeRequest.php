<?php

namespace App\Http\Requests\User\ZakatFitrah;

use App\Helpers\FunctionHelper;
use App\Helpers\SecurityHelper;
use App\Models\Pelaporan;
use App\Models\Periode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
            'harga_padi' => 'required|integer|between:1,10000000',
            'ketentuan' => 'required|array|max:50',
            'ketentuan.*.id' => 'nullable',
            'ketentuan.*.name' => 'required|string|max:100|distinct:ignore_case',
            'ketentuan.*.description' => 'nullable|string|max:255',
            'ketentuan.*.harga_per_kg' => 'required|integer|between:1,10000000',
        ];
    }

    /**
     * Rentang tanggal tidak boleh bertumpuk dengan periode lain, agar hanya satu periode yang dibuka pada satu waktu,
     * dan harus mencakup tanggal semua laporan yang sudah ada di periode ini (status apa pun).
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->hasAny(['tanggal_buka', 'tanggal_tutup'])) {
                return;
            }

            $id = $this->route('id') ? SecurityHelper::decode($this->route('id')) : null;
            $other = Periode::query()
                ->when($id, fn($query) => $query->whereKeyNot($id))
                ->whereDate('tanggal_buka', '<=', $this->input('tanggal_tutup'))
                ->whereDate('tanggal_tutup', '>=', $this->input('tanggal_buka'))
                ->first();
            if ($other) {
                $validator->errors()->add('tanggal_buka', "Rentang tanggal bertumpuk dengan periode {$other->name}.");
            }

            if ($id) {
                $this->validateTanggalLaporan($validator, $id);
            }
        }];
    }

    private function validateTanggalLaporan(Validator $validator, int $id): void
    {
        $laporan = Pelaporan::where('periode_id', $id);
        $pertama = $laporan->min('tanggal');
        $terakhir = $laporan->max('tanggal');
        if (!$pertama) {
            return;
        }

        // Dipotong ke Y-m-d: SQLite (test) menyimpan kolom date beserta jamnya.
        if ($this->input('tanggal_buka') > substr($pertama, 0, 10)) {
            $validator->errors()->add('tanggal_buka', 'Sudah ada laporan tanggal ' . FunctionHelper::dateFormatter($pertama) . ', tanggal buka tidak boleh setelah itu.');
        }
        if ($this->input('tanggal_tutup') < substr($terakhir, 0, 10)) {
            $validator->errors()->add('tanggal_tutup', 'Sudah ada laporan tanggal ' . FunctionHelper::dateFormatter($terakhir) . ', tanggal tutup tidak boleh sebelum itu.');
        }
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
