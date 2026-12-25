<?php

namespace App\Services\Mosque;

use App\Exceptions\AppException;
use App\Helpers\FunctionHelper;
use App\Helpers\SecurityHelper;
use App\Models\MosqueStaff;
use App\Services\Master\MosqueStaffService;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

/**
 * Petugas mengelola akun petugas lain di masjidnya sendiri. Setiap id dicek milik masjid yang login (selain itu 404),
 * lalu perubahan data & log diteruskan ke MosqueStaffService.
 */
class StaffService
{
    public function __construct(private MosqueStaffService $staffService) {}

    private function auth(): MosqueStaff
    {
        return auth('mosque')->user();
    }

    private function find($id): MosqueStaff
    {
        return MosqueStaff::where('mosque_id', $this->auth()->mosque_id)->findOrFail($id);
    }

    public function formData($id): array
    {
        return $this->find($id)->only(['name', 'username', 'phone', 'is_active']);
    }

    public function create(array $data): MosqueStaff
    {
        return $this->staffService->create(['mosque_id' => $this->auth()->mosque_id] + $data);
    }

    public function update($id, array $data): MosqueStaff
    {
        $staff = $this->find($id);
        $this->guardSelf($staff, !$data['is_active'], 'Anda tidak bisa menonaktifkan akun sendiri.');

        return $this->staffService->update($staff->id, $data);
    }

    public function delete($id): void
    {
        $staff = $this->find($id);
        $this->guardSelf($staff, true, 'Anda tidak bisa menghapus akun sendiri.');

        $this->staffService->delete($staff->id);
    }

    /** Password sendiri diganti lewat halaman profil, yang meminta password lama. */
    public function resetPassword($id, string $password): void
    {
        $staff = $this->find($id);
        $this->guardSelf($staff, true, 'Untuk mengganti password sendiri, gunakan halaman Profil Saya.');

        $this->staffService->resetPassword($staff->id, $password);
    }

    /** Tolak aksi terhadap akun sendiri. */
    private function guardSelf(MosqueStaff $staff, bool $condition, string $message): void
    {
        if ($condition && $staff->is($this->auth())) {
            throw new AppException($message, 409);
        }
    }

    public function datatable(Request $request)
    {
        $auth = $this->auth();
        $query = MosqueStaff::query()
            ->select('id', 'name', 'username', 'phone', 'is_active', 'last_login_at')
            ->where('mosque_id', $auth->mosque_id);

        if (empty($request->input('order'))) {
            $query->orderBy('name');
        }
        if ($request->filled('status')) {
            $query->where('is_active', $request->input('status') === '1');
        }

        return DataTables::eloquent($query)
            ->addColumn('is_self', fn($row) => $row->id === $auth->id)
            ->addColumn('dropdown_item', function ($row) use ($auth) {
                $html = FunctionHelper::renderDropdownMenuItem('edit-data');
                if ($row->id !== $auth->id) {
                    $html .= FunctionHelper::renderDropdownMenuItem('reset-password', '<i class="ph-duotone ph-lock-key"></i>Reset Password')
                        . FunctionHelper::dropdownDivider()
                        . FunctionHelper::renderDropdownMenuItem('delete-data');
                }

                return $html;
            })
            ->editColumn('id', fn($row) => SecurityHelper::encode($row->id))
            ->editColumn('last_login_at', fn($row) => FunctionHelper::dateTimeFormatter($row->last_login_at) ?? '-')
            ->setRowAttr(['data-id' => fn($row) => SecurityHelper::encode($row->id)])
            ->addIndexColumn()
            ->rawColumns(['dropdown_item'])
            ->make(true);
    }
}
