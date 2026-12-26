<?php

namespace App\Services\Masjid;

use App\Exceptions\AppException;
use App\Helpers\FunctionHelper;
use App\Helpers\SecurityHelper;
use App\Models\PetugasMasjid;
use App\Services\Master\PetugasMasjidService;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

/**
 * Petugas mengelola akun petugas lain di masjidnya sendiri. Setiap id dicek milik masjid yang login (selain itu 404),
 * lalu perubahan data & log diteruskan ke PetugasMasjidService.
 */
class PetugasService
{
    public function __construct(private PetugasMasjidService $petugasService) {}

    private function auth(): PetugasMasjid
    {
        return auth('masjid')->user();
    }

    private function find($id): PetugasMasjid
    {
        return PetugasMasjid::where('masjid_id', $this->auth()->masjid_id)->findOrFail($id);
    }

    public function formData($id): array
    {
        return $this->find($id)->only(['name', 'username', 'phone', 'is_active']);
    }

    public function create(array $data): PetugasMasjid
    {
        return $this->petugasService->create(['masjid_id' => $this->auth()->masjid_id] + $data);
    }

    public function update($id, array $data): PetugasMasjid
    {
        $petugas = $this->find($id);
        $this->guardSelf($petugas, !$data['is_active'], 'Anda tidak bisa menonaktifkan akun sendiri.');

        return $this->petugasService->update($petugas->id, $data);
    }

    public function delete($id): void
    {
        $petugas = $this->find($id);
        $this->guardSelf($petugas, true, 'Anda tidak bisa menghapus akun sendiri.');

        $this->petugasService->delete($petugas->id);
    }

    /** Password sendiri diganti lewat halaman profil, yang meminta password lama. */
    public function resetPassword($id, string $password): void
    {
        $petugas = $this->find($id);
        $this->guardSelf($petugas, true, 'Untuk mengganti password sendiri, gunakan halaman Profil Saya.');

        $this->petugasService->resetPassword($petugas->id, $password);
    }

    /** Tolak aksi terhadap akun sendiri. */
    private function guardSelf(PetugasMasjid $petugas, bool $condition, string $message): void
    {
        if ($condition && $petugas->is($this->auth())) {
            throw new AppException($message, 409);
        }
    }

    public function datatable(Request $request)
    {
        $auth = $this->auth();
        $query = PetugasMasjid::query()
            ->select('id', 'name', 'username', 'phone', 'is_active', 'last_login_at')
            ->where('masjid_id', $auth->masjid_id);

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
