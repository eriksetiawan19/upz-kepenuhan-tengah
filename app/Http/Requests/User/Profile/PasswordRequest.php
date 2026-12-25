<?php

namespace App\Http\Requests\User\Profile;

use App\Helpers\ConstantsHelper;
use App\Helpers\FunctionHelper;
use Illuminate\Foundation\Http\FormRequest;

/** Ganti password sendiri; dipakai pengurus (/u/profile) dan masjid (/mosque/profile). */
class PasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'current_password' => 'required|current_password:' . FunctionHelper::guard(),
            'password' => 'required|string|min:' . ConstantsHelper::PASSWORD_MIN . '|different:current_password',
            'password_confirmation' => 'required|same:password',
        ];
    }

    public function attributes(): array
    {
        return [
            'password' => __('validation.attributes.new_password'),
        ];
    }
}
