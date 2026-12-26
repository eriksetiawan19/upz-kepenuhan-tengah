<?php

namespace App\Http\Requests\User\Master;

use App\Helpers\ConstantsHelper;
use App\Helpers\SecurityHelper;
use App\Models\Masjid;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MasjidRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('id') ? SecurityHelper::decode($this->route('id')) : null;

        return [
            'name' => ['required', 'string', 'max:150', Rule::unique(Masjid::class, 'name')->ignore($id)->withoutTrashed()],
            'alamat' => 'nullable|string|max:255',
            'rt_rw' => 'nullable|string|max:20',
            // Lokasi opsional, tetapi harus lengkap berpasangan.
            'latitude' => 'nullable|required_with:longitude|numeric|between:-90,90',
            'longitude' => 'nullable|required_with:latitude|numeric|between:-180,180',
            'ketua_takmir' => 'nullable|string|max:150',
            'phone' => ['nullable', 'string', 'regex:' . ConstantsHelper::PHONE_REGEX],
            'is_active' => 'boolean',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }
}
