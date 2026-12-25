<?php

namespace App\Http\Requests\User\UserManagement;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;

class StorePermissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Boleh kosong: role tanpa hak akses sama sekali.
            'permissions' => 'present|array',
            'permissions.*' => ['string', Rule::exists(Permission::class, 'name')],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (!$this->has('permissions')) {
            $this->merge(['permissions' => []]);
        }
    }
}
