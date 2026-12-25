<?php

namespace App\Http\Requests\User\Master;

use App\Helpers\ConstantsHelper;
use App\Helpers\SecurityHelper;
use App\Models\Mosque;
use App\Models\MosqueStaff;
use App\Rules\UniqueUsername;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MosqueStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('id') ? SecurityHelper::decode($this->route('id')) : null;

        $rules = [
            'mosque_id' => ['required', Rule::exists(Mosque::class, 'id')->withoutTrashed()],
            'name' => 'required|string|max:150',
            'username' => ['required', 'string', 'min:4', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', new UniqueUsername(MosqueStaff::class, $id)],
            'phone' => ['nullable', 'string', 'regex:' . ConstantsHelper::PHONE_REGEX],
            'is_active' => 'boolean',
        ];

        if ($id === null) {
            $rules['password'] = 'required|string|min:' . ConstantsHelper::PASSWORD_MIN;
        }

        return $rules;
    }

    /** mosque_id dari select2 berupa id ter-encode; yang tidak valid menjadi null sehingga ditolak `required`. */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'mosque_id' => SecurityHelper::decode($this->input('mosque_id')),
            'is_active' => $this->boolean('is_active'),
        ]);
    }
}
