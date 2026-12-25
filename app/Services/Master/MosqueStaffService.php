<?php

namespace App\Services\Master;

use App\Helpers\FunctionHelper;
use App\Helpers\LogHelper;
use App\Helpers\SecurityHelper;
use App\Models\MosqueStaff;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;

class MosqueStaffService
{
    /** Data untuk mengisi form edit (masjid sebagai id ter-encode untuk select2). */
    public function formData($id): array
    {
        $staff = MosqueStaff::findOrFail($id);

        return [
            'mosque_id' => SecurityHelper::encode($staff->mosque_id, false),
        ] + $staff->only(['name', 'username', 'phone', 'is_active']);
    }

    public function create(array $data): MosqueStaff
    {
        return DB::transaction(function () use ($data) {
            $staff = MosqueStaff::create($data);
            LogHelper::insert('Created mosque staff ' . $staff->username, $this->logData($staff));

            return $staff;
        });
    }

    public function update($id, array $data): MosqueStaff
    {
        return DB::transaction(function () use ($id, $data) {
            $staff = MosqueStaff::findOrFail($id);
            $old = $this->logData($staff);
            $staff->update($data);
            LogHelper::update('Updated mosque staff ' . $staff->username, $old, $this->logData($staff), $staff->id);

            return $staff;
        });
    }

    public function delete($id): void
    {
        DB::transaction(function () use ($id) {
            $staff = MosqueStaff::findOrFail($id);
            $old = $this->logData($staff);
            $staff->delete();
            LogHelper::delete('Deleted mosque staff ' . $staff->username, $old);
        });
    }

    public function resetPassword($id, string $password): void
    {
        DB::transaction(function () use ($id, $password) {
            $staff = MosqueStaff::findOrFail($id);
            $staff->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
            ])->save();

            LogHelper::write(LogHelper::UPDATE, 'Reset password of mosque staff ' . $staff->username, ['id' => $staff->id]);
        });
    }

    /** Atribut petugas untuk log, dengan nama masjid sebagai pengganti mosque_id. */
    private function logData(MosqueStaff $staff): array
    {
        return collect($staff->attributesToArray())->except('mosque_id')->all()
            + ['mosque' => $staff->mosque()->value('name')];
    }

    public function datatable(Request $request)
    {
        $query = MosqueStaff::query()
            ->join('mosques', 'mosques.id', '=', 'mosque_staff.mosque_id')
            ->select(
                'mosque_staff.id', 'mosque_staff.name', 'mosque_staff.username', 'mosque_staff.phone',
                'mosque_staff.is_active', 'mosque_staff.last_login_at',
                'mosques.name as mosque_name', 'mosques.is_active as mosque_is_active'
            );

        if (empty($request->input('order'))) {
            $query->orderBy('mosques.name')->orderBy('mosque_staff.name');
        }
        if ($request->filled('mosque')) {
            $query->where('mosque_staff.mosque_id', SecurityHelper::decode($request->input('mosque')));
        }
        if ($request->filled('status')) {
            $query->where('mosque_staff.is_active', $request->input('status') === '1');
        }

        $auth = auth()->user();

        return DataTables::eloquent($query)
            ->editColumn('id', fn($row) => SecurityHelper::encode($row->id))
            ->editColumn('mosque_is_active', fn($row) => (bool) $row->mosque_is_active)
            ->editColumn('last_login_at', fn($row) => FunctionHelper::dateTimeFormatter($row->last_login_at) ?? '-')
            ->addColumn('dropdown_item', function () use ($auth) {
                $html = '';
                if ($auth->can('mosque_staff.edit')) {
                    $html .= FunctionHelper::renderDropdownMenuItem('edit-data');
                }
                if ($auth->can('mosque_staff.reset_password')) {
                    $html .= FunctionHelper::renderDropdownMenuItem('reset-password', '<i class="ph-duotone ph-lock-key"></i>' . e(__('app.Reset Password')));
                }
                if ($auth->can('mosque_staff.delete')) {
                    $html .= FunctionHelper::dropdownDivider() . FunctionHelper::renderDropdownMenuItem('delete-data');
                }

                return $html;
            })
            ->setRowAttr(['data-id' => fn($row) => SecurityHelper::encode($row->id)])
            ->addIndexColumn()
            ->rawColumns(['dropdown_item'])
            ->make(true);
    }
}
