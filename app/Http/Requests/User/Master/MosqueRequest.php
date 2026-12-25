<?php

namespace App\Http\Requests\User\Master;

use App\Helpers\ConstantsHelper;
use App\Helpers\SecurityHelper;
use App\Models\Mosque;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MosqueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('id') ? SecurityHelper::decode($this->route('id')) : null;

        return [
            'name' => ['required', 'string', 'max:150', Rule::unique(Mosque::class, 'name')->ignore($id)->withoutTrashed()],
            'address' => 'nullable|string|max:255',
            'rt_rw' => 'nullable|string|max:20',
            // Lokasi opsional, tetapi harus lengkap berpasangan.
            'latitude' => 'nullable|required_with:longitude|numeric|between:-90,90',
            'longitude' => 'nullable|required_with:latitude|numeric|between:-180,180',
            'chairman_name' => 'nullable|string|max:150',
            'phone' => ['nullable', 'string', 'regex:' . ConstantsHelper::PHONE_REGEX],
            'is_active' => 'boolean',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }
}
