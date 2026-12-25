<?php

namespace App\Services\UserManagement;

use App\Exceptions\AppException;
use App\Helpers\ConstantsHelper;
use App\Helpers\FunctionHelper;
use App\Helpers\LogHelper;
use App\Helpers\SecurityHelper;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Yajra\DataTables\Facades\DataTables;

class UserService
{
    /** User yang boleh dilihat: non-Root tidak melihat user ber-role Root. */
    private function query(): Builder
    {
        $query = User::query();
        if (!auth()->user()->isRoot()) {
            $query->whereDoesntHave('roles', fn($q) => $q->whereIn('name', ConstantsHelper::STATIC_ROLE));
        }

        return $query;
    }

    public function find($id): User
    {
        return $this->query()->with('roles:id,name')->findOrFail($id);
    }

    /** Data untuk mengisi form edit (role sebagai id ter-encode untuk select2). */
    public function formData($id): array
    {
        $user = $this->find($id);

        return [
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'is_active' => $user->is_active,
            'roles' => $user->roles->map(fn($role) => SecurityHelper::encode($role->id))->values()->all(),
        ];
    }

    public function create(array $data): User
    {
        $roles = $this->resolveRoles($data['roles']);

        return DB::transaction(function () use ($data, $roles) {
            $user = User::create([
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['email'] ?? null,
                'password' => $data['password'],
                'is_active' => $data['is_active'],
            ]);
            $user->assignRole($roles);
            LogHelper::insert('Created user ' . $user->username, $user->attributesToArray() + ['roles' => $roles->pluck('name')->join(', ')]);

            return $user;
        });
    }

    public function update($id, array $data): User
    {
        $roles = $this->resolveRoles($data['roles']);

        return DB::transaction(function () use ($id, $data, $roles) {
            $user = $this->find($id);
            $this->guardSelf($user, !$data['is_active'], 'message.user.cannot_deactivate_self');

            $old = $user->attributesToArray() + ['roles' => $user->roleNames()];
            $user->update([
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['email'] ?? null,
                'is_active' => $data['is_active'],
            ]);
            $user->syncRoles($roles);
            LogHelper::update('Updated user ' . $user->username, $old, $user->attributesToArray() + ['roles' => $roles->pluck('name')->join(', ')], $user->id);

            return $user;
        });
    }

    public function delete($id): void
    {
        DB::transaction(function () use ($id) {
            $user = $this->find($id);
            $this->guardSelf($user, true, 'message.user.cannot_delete_self');

            $old = $user->attributesToArray() + ['roles' => $user->roleNames()];
            $user->syncRoles([]);
            $user->delete();
            LogHelper::delete('Deleted user ' . $user->username, $old);
        });
    }

    public function resetPassword($id, string $password): void
    {
        DB::transaction(function () use ($id, $password) {
            $user = $this->find($id);
            $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
            ])->save();

            LogHelper::write(LogHelper::UPDATE, 'Reset password of user ' . $user->username, ['id' => $user->id]);
        });
    }

    /**
     * Role dari daftar id ter-encode; non-Root tidak bisa memberi role Root.
     * @return Collection<int, Role>
     */
    private function resolveRoles(array $encodedIds): Collection
    {
        $ids = collect($encodedIds)->map(fn($id) => SecurityHelper::decode($id))->unique();
        $roles = Role::whereKey($ids->filter()->all())->get();
        if ($ids->contains(null) || $roles->count() !== $ids->count()) {
            throw new AppException(__('message.role.not_found'), 422);
        }

        $static = $roles->first(fn($role) => in_array($role->name, ConstantsHelper::STATIC_ROLE, true));
        if ($static && !auth()->user()->isRoot()) {
            throw new AppException(__('message.role.cannot_assign', ['role' => $static->name]), 403);
        }

        return $roles;
    }

    /** Tolak aksi terhadap akun sendiri; $messageKey = kunci lang/message.php. */
    private function guardSelf(User $user, bool $condition, string $messageKey): void
    {
        if ($condition && $user->is(auth()->user())) {
            throw new AppException(__($messageKey), 409);
        }
    }

    public function datatable(Request $request)
    {
        $query = $this->query()
            ->with('roles:id,name')
            ->select('users.id', 'users.name', 'users.username', 'users.email', 'users.is_active', 'users.last_login_at', 'users.created_at');

        if (empty($request->input('order'))) {
            $query->orderByDesc('users.created_at');
        }
        if ($request->filled('role')) {
            $roleId = SecurityHelper::decode($request->input('role'));
            $query->whereHas('roles', fn($q) => $q->where('id', $roleId));
        }
        if ($request->filled('status')) {
            $query->where('users.is_active', $request->input('status') === '1');
        }

        $auth = auth()->user();

        return DataTables::eloquent($query)
            ->editColumn('id', fn($row) => SecurityHelper::encode($row->id))
            ->addColumn('role', fn($row) => $row->roles->pluck('name')->join(', ') ?: '-')
            ->addColumn('roles_list', fn($row) => $row->roles->pluck('name')->all()) // array, bukan Collection: Collection di-escape Yajra jadi string JSON
            ->editColumn('last_login_at', fn($row) => FunctionHelper::dateTimeFormatter($row->last_login_at) ?? '-')
            ->addColumn('is_self', fn($row) => $row->id === $auth->id)
            ->addColumn('dropdown_item', function ($row) use ($auth) {
                $html = '';
                if ($auth->can('user.edit')) {
                    $html .= FunctionHelper::renderDropdownMenuItem('edit-data');
                }
                if ($auth->can('user.reset_password')) {
                    $html .= FunctionHelper::renderDropdownMenuItem('reset-password', '<i class="ph-duotone ph-lock-key"></i>' . e(__('app.Reset Password')));
                }
                if ($auth->can('user.delete') && $row->id !== $auth->id) {
                    $html .= FunctionHelper::dropdownDivider() . FunctionHelper::renderDropdownMenuItem('delete-data');
                }

                return $html;
            })
            ->filterColumn('role', fn($q, $keyword) => $q->whereHas('roles', fn($r) => $r->where('name', 'like', "%$keyword%")))
            ->setRowAttr(['data-id' => fn($row) => SecurityHelper::encode($row->id)])
            ->removeColumn('roles')
            ->addIndexColumn()
            ->rawColumns(['dropdown_item'])
            ->make(true);
    }
}
