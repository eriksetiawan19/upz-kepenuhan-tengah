<?php

namespace App\Http\Requests\User\UserManagement;

use App\Helpers\SecurityHelper;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class RoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('id') ? SecurityHelper::decode($this->route('id')) : null;

        return [
            'name' => ['required', 'string', 'max:100', Rule::unique(Role::class, 'name')->where('guard_name', 'web')->ignore($id)],
        ];
    }

    public function attributes(): array
    {
        return ['name' => __('validation.attributes.role_name')];
    }
}
