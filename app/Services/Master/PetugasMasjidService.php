<?php

namespace App\Services\Master;

use App\Helpers\FunctionHelper;
use App\Helpers\LogHelper;
use App\Helpers\SecurityHelper;
use App\Models\PetugasMasjid;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;

class PetugasMasjidService
{
    /** Data untuk mengisi form edit (masjid sebagai id ter-encode untuk select2). */
    public function formData($id): array
    {
        $petugas = PetugasMasjid::findOrFail($id);

        return [
            'masjid_id' => SecurityHelper::encode($petugas->masjid_id, false),
        ] + $petugas->only(['name', 'username', 'phone', 'is_active']);
    }

    public function create(array $data): PetugasMasjid
    {
        return DB::transaction(function () use ($data) {
            $petugas = PetugasMasjid::create($data);
            LogHelper::insert('Created mosque staff ' . $petugas->username, $this->logData($petugas));

            return $petugas;
        });
    }

    public function update($id, array $data): PetugasMasjid
    {
        return DB::transaction(function () use ($id, $data) {
            $petugas = PetugasMasjid::findOrFail($id);
            $old = $this->logData($petugas);
            $petugas->update($data);
            LogHelper::update('Updated mosque staff ' . $petugas->username, $old, $this->logData($petugas), $petugas->id);

            return $petugas;
        });
    }

    public function delete($id): void
    {
        DB::transaction(function () use ($id) {
            $petugas = PetugasMasjid::findOrFail($id);
            $old = $this->logData($petugas);
            $petugas->delete();
            LogHelper::delete('Deleted mosque staff ' . $petugas->username, $old);
        });
    }

    public function resetPassword($id, string $password): void
    {
        DB::transaction(function () use ($id, $password) {
            $petugas = PetugasMasjid::findOrFail($id);
            $petugas->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
            ])->save();

            LogHelper::write(LogHelper::UPDATE, 'Reset password of mosque staff ' . $petugas->username, ['id' => $petugas->id]);
        });
    }

    /** Atribut petugas untuk log, dengan nama masjid sebagai pengganti masjid_id. */
    private function logData(PetugasMasjid $petugas): array
    {
        return collect($petugas->attributesToArray())->except('masjid_id')->all()
            + ['masjid' => $petugas->masjid()->value('name')];
    }

    public function datatable(Request $request)
    {
        $query = PetugasMasjid::query()
            ->join('masjid', 'masjid.id', '=', 'petugas_masjid.masjid_id')
            ->select(
                'petugas_masjid.id', 'petugas_masjid.name', 'petugas_masjid.username', 'petugas_masjid.phone',
                'petugas_masjid.is_active', 'petugas_masjid.last_login_at',
                'masjid.name as masjid_name', 'masjid.is_active as masjid_is_active'
            );

        if (empty($request->input('order'))) {
            $query->orderBy('masjid.name')->orderBy('petugas_masjid.name');
        }
        if ($request->filled('masjid')) {
            $query->where('petugas_masjid.masjid_id', SecurityHelper::decode($request->input('masjid')));
        }
        if ($request->filled('status')) {
            $query->where('petugas_masjid.is_active', $request->input('status') === '1');
        }

        $auth = auth()->user();

        return DataTables::eloquent($query)
            ->editColumn('id', fn($row) => SecurityHelper::encode($row->id))
            ->editColumn('masjid_is_active', fn($row) => (bool) $row->masjid_is_active)
            ->editColumn('last_login_at', fn($row) => FunctionHelper::dateTimeFormatter($row->last_login_at) ?? '-')
            ->addColumn('dropdown_item', function () use ($auth) {
                $html = '';
                if ($auth->can('petugas_masjid.edit')) {
                    $html .= FunctionHelper::renderDropdownMenuItem('edit-data');
                }
                if ($auth->can('petugas_masjid.reset_password')) {
                    $html .= FunctionHelper::renderDropdownMenuItem('reset-password', '<i class="ph-duotone ph-lock-key"></i>Reset Password');
                }
                if ($auth->can('petugas_masjid.delete')) {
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
