<?php

namespace App\Http\Requests\User\Profile;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:150',
            'email' => ['nullable', 'email', 'max:150', Rule::unique(User::class, 'email')->ignore($this->user()->id)],
        ];
    }
}
