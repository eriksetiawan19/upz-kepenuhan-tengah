<?php

namespace App\Http\Requests\User\UserManagement;

use App\Helpers\ConstantsHelper;
use App\Helpers\SecurityHelper;
use App\Models\User;
use App\Rules\UniqueUsername;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('id') ? SecurityHelper::decode($this->route('id')) : null;

        $rules = [
            'name' => 'required|string|max:150',
            'username' => ['required', 'string', 'min:4', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', new UniqueUsername(User::class, $id)],
            'email' => ['nullable', 'email', 'max:150', Rule::unique(User::class, 'email')->ignore($id)],
            'roles' => 'required|array|min:1',
            'roles.*' => 'string',
            'is_active' => 'boolean',
        ];

        if ($id === null) {
            $rules['password'] = 'required|string|min:' . ConstantsHelper::PASSWORD_MIN;
        }

        return $rules;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }
}
