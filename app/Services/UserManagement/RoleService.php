<?php

namespace App\Services\UserManagement;

use App\Exceptions\AppException;
use App\Helpers\ConstantsHelper;
use App\Helpers\FunctionHelper;
use App\Helpers\LogHelper;
use App\Helpers\SecurityHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Yajra\DataTables\Facades\DataTables;

class RoleService
{
    /** Role yang boleh dilihat user login: non-Root tidak melihat role Root. */
    private function query(): Builder
    {
        $query = Role::query();
        if (!auth()->user()->isRoot()) {
            $query->whereNotIn('name', ConstantsHelper::STATIC_ROLE);
        }

        return $query;
    }

    public function find($id): Role
    {
        return $this->query()->findOrFail($id);
    }

    /** Role statis (Root) tidak bisa diedit/dihapus/diubah hak aksesnya. */
    private function findEditable($id): Role
    {
        $role = $this->find($id);
        if (in_array($role->name, ConstantsHelper::STATIC_ROLE, true)) {
            throw new AppException('Role ' . $role->name . ' tidak bisa diubah.', 403);
        }

        return $role;
    }

    public function create(array $data): Role
    {
        return DB::transaction(function () use ($data) {
            $role = Role::create(['name' => $data['name'], 'guard_name' => 'web']);
            LogHelper::insert('Created role ' . $role->name, $role);

            return $role;
        });
    }

    public function update($id, array $data): Role
    {
        return DB::transaction(function () use ($id, $data) {
            $role = $this->findEditable($id);
            $old = $role->toArray();
            $role->update(['name' => $data['name']]);
            LogHelper::update('Updated role ' . $role->name, $old, $role);

            return $role;
        });
    }

    public function delete($id): void
    {
        DB::transaction(function () use ($id) {
            $role = $this->findEditable($id);
            if ($role->users()->exists()) {
                throw new AppException('Role masih dipakai oleh user, tidak bisa dihapus.', 409);
            }

            $role->delete();
            LogHelper::delete('Deleted role ' . $role->name, $role);
        });
    }

    public function permissionData($id): array
    {
        $role = $this->findEditable($id);

        return [
            'role' => $role,
            'permissions' => Permission::orderBy('group_order')->orderBy('order')->get()->groupBy('group_name'),
            'rolePermissions' => $role->permissions->pluck('name')->all(),
        ];
    }

    public function syncPermissions($id, array $permissions): Role
    {
        return DB::transaction(function () use ($id, $permissions) {
            $role = $this->findEditable($id);
            $old = $role->permissions->pluck('name')->sort()->values()->all();
            $role->syncPermissions($permissions);
            $new = $role->fresh()->permissions->pluck('name')->sort()->values()->all();

            LogHelper::write(LogHelper::UPDATE, 'Updated permissions of role ' . $role->name, [
                'id' => $role->id,
                'old' => ['permissions' => array_values(array_diff($old, $new))],
                'new' => ['permissions' => array_values(array_diff($new, $old))],
            ]);

            return $role;
        });
    }

    public function datatable(Request $request)
    {
        $query = $this->query()->select('id', 'name', 'created_at')->withCount('users');
        if (empty($request->input('order'))) {
            $query->orderBy('name');
        }

        $user = auth()->user();

        return DataTables::eloquent($query)
            ->editColumn('id', fn($row) => SecurityHelper::encode($row->id))
            ->addColumn('is_static', fn($row) => in_array($row->name, ConstantsHelper::STATIC_ROLE, true))
            ->addColumn('dropdown_item', function ($row) use ($user) {
                if (in_array($row->name, ConstantsHelper::STATIC_ROLE, true)) {
                    return '';
                }
                $html = '';
                if ($user->can('role.permission')) {
                    $html .= FunctionHelper::renderDropdownMenuItem('permission-data', '<i class="ph-duotone ph-key"></i>Kelola Hak Akses', '', route('user_management.role.permission', SecurityHelper::encode($row->id)));
                }
                $standard = FunctionHelper::standardDatatableAction('role');
                if ($html && $standard) {
                    $html .= FunctionHelper::dropdownDivider();
                }

                return $html . $standard;
            })
            ->setRowAttr(['data-id' => fn($row) => SecurityHelper::encode($row->id)])
            ->addIndexColumn()
            ->rawColumns(['dropdown_item'])
            ->make(true);
    }
}
