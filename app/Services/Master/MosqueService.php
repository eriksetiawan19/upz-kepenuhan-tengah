<?php

namespace App\Services\Master;

use App\Exceptions\AppException;
use App\Helpers\FunctionHelper;
use App\Helpers\LogHelper;
use App\Helpers\SecurityHelper;
use App\Models\Mosque;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class MosqueService
{
    public function formData($id): array
    {
        return Mosque::findOrFail($id)->only(['name', 'address', 'rt_rw', 'latitude', 'longitude', 'chairman_name', 'phone', 'is_active']);
    }

    /** Data masjid beserta jumlah petugasnya, untuk dashboard petugas masjid. */
    public function profile(int $id): Mosque
    {
        return Mosque::withCount('staff')->findOrFail($id);
    }

    /** Titik peta satu masjid (format initMosqueMap), null bila lokasinya belum diisi. */
    public function mapPoint(Mosque $mosque): ?array
    {
        if ($mosque->latitude === null || $mosque->longitude === null) {
            return null;
        }

        return $mosque->only(['name', 'address', 'rt_rw', 'chairman_name', 'is_active', 'latitude', 'longitude', 'staff_count']);
    }

    /** Masjid yang punya lokasi, untuk peta sebaran. */
    public function mapPoints(): array
    {
        return Mosque::whereNotNull('latitude')->whereNotNull('longitude')->withCount('staff')->orderBy('name')->get()
            ->map(fn($row) => $this->mapPoint($row))
            ->all();
    }

    public function total(): int
    {
        return Mosque::count();
    }

    public function create(array $data): Mosque
    {
        return DB::transaction(function () use ($data) {
            $mosque = Mosque::create($data);
            LogHelper::insert('Created mosque ' . $mosque->name, $mosque);

            return $mosque;
        });
    }

    /** Masjid yang dinonaktifkan membuat semua petugasnya tidak bisa login (MosqueStaff::canSignIn). */
    public function update($id, array $data): Mosque
    {
        return DB::transaction(function () use ($id, $data) {
            $mosque = Mosque::findOrFail($id);
            $old = $mosque->attributesToArray();
            $mosque->update($data);
            LogHelper::update('Updated mosque ' . $mosque->name, $old, $mosque);

            return $mosque;
        });
    }

    public function delete($id): void
    {
        DB::transaction(function () use ($id) {
            $mosque = Mosque::findOrFail($id);
            if ($mosque->staff()->exists()) {
                throw new AppException('Masjid masih memiliki petugas, tidak bisa dihapus. Hapus petugasnya dulu atau nonaktifkan masjidnya.', 409);
            }

            $mosque->delete();
            LogHelper::delete('Deleted mosque ' . $mosque->name, $mosque);
        });
    }

    public function datatable(Request $request)
    {
        $query = Mosque::query()
            ->select('id', 'name', 'address', 'rt_rw', 'chairman_name', 'phone', 'is_active')
            ->withCount('staff');

        if (empty($request->input('order'))) {
            $query->orderBy('name');
        }
        if ($request->filled('status')) {
            $query->where('is_active', $request->input('status') === '1');
        }

        $auth = auth()->user();

        return DataTables::eloquent($query)
            ->editColumn('id', fn($row) => SecurityHelper::encode($row->id))
            ->addColumn('dropdown_item', function ($row) use ($auth) {
                $html = '';
                if ($auth->can('mosque_staff.view')) {
                    $html .= FunctionHelper::renderDropdownMenuItem(
                        slot: '<i class="ph-duotone ph-identification-badge"></i>Petugas Masjid',
                        href: route('master.mosque_staff.index', ['mosque' => SecurityHelper::encode($row->id, false)])
                    );
                }

                return $html . FunctionHelper::standardDatatableAction('mosque');
            })
            ->setRowAttr(['data-id' => fn($row) => SecurityHelper::encode($row->id)])
            ->addIndexColumn()
            ->rawColumns(['dropdown_item'])
            ->make(true);
    }
}
