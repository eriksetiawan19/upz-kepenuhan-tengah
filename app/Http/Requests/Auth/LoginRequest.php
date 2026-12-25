<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'username' => 'required|string|max:100',
            'password' => 'required|string|max:100',
            'remember' => 'nullable|boolean',
        ];
    }

    public function attributes(): array
    {
        return [
            'username' => __('validation.attributes.username_or_email'),
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['remember' => $this->boolean('remember')]);
    }
}
