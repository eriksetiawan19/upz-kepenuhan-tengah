<?php

namespace App\Http\Requests\User\UserManagement;

use App\Helpers\ConstantsHelper;
use Illuminate\Foundation\Http\FormRequest;

class ResetPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'password' => 'required|string|min:' . ConstantsHelper::PASSWORD_MIN,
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
