<?php

namespace App\Services\Master;

use App\Exceptions\AppException;
use App\Helpers\FunctionHelper;
use App\Helpers\LogHelper;
use App\Helpers\SecurityHelper;
use App\Models\Masjid;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class MasjidService
{
    public function formData($id): array
    {
        return Masjid::findOrFail($id)->only(['name', 'alamat', 'rt_rw', 'latitude', 'longitude', 'ketua_takmir', 'phone', 'is_active']);
    }

    /** Data masjid beserta jumlah petugasnya, untuk dashboard petugas masjid. */
    public function profile(int $id): Masjid
    {
        return Masjid::withCount('petugas')->findOrFail($id);
    }

    /** Titik peta satu masjid (format initMasjidMap), null bila lokasinya belum diisi. */
    public function mapPoint(Masjid $masjid): ?array
    {
        if ($masjid->latitude === null || $masjid->longitude === null) {
            return null;
        }

        return $masjid->only(['name', 'alamat', 'rt_rw', 'ketua_takmir', 'is_active', 'latitude', 'longitude', 'petugas_count']);
    }

    /** Masjid yang punya lokasi, untuk peta sebaran. */
    public function mapPoints(): array
    {
        return Masjid::whereNotNull('latitude')->whereNotNull('longitude')->withCount('petugas')->orderBy('name')->get()
            ->map(fn($row) => $this->mapPoint($row))
            ->all();
    }

    public function total(): int
    {
        return Masjid::count();
    }

    public function create(array $data): Masjid
    {
        return DB::transaction(function () use ($data) {
            $masjid = Masjid::create($data);
            LogHelper::insert('Created mosque ' . $masjid->name, $masjid);

            return $masjid;
        });
    }

    /** Masjid yang dinonaktifkan membuat semua petugasnya tidak bisa login (PetugasMasjid::canSignIn). */
    public function update($id, array $data): Masjid
    {
        return DB::transaction(function () use ($id, $data) {
            $masjid = Masjid::findOrFail($id);
            $old = $masjid->attributesToArray();
            $masjid->update($data);
            LogHelper::update('Updated mosque ' . $masjid->name, $old, $masjid);

            return $masjid;
        });
    }

    public function delete($id): void
    {
        DB::transaction(function () use ($id) {
            $masjid = Masjid::findOrFail($id);
            if ($masjid->petugas()->exists()) {
                throw new AppException('Masjid masih memiliki petugas, tidak bisa dihapus. Hapus petugasnya dulu atau nonaktifkan masjidnya.', 409);
            }
            if ($masjid->pelaporan()->exists()) {
                throw new AppException('Masjid sudah memiliki laporan, tidak bisa dihapus. Nonaktifkan saja masjidnya.', 409);
            }

            if ($masjid->mustahik()->exists()) {
                throw new AppException('Masjid sudah memiliki data penerima zakat, tidak bisa dihapus. Nonaktifkan saja masjidnya.', 409);
            }

            $masjid->delete();
            LogHelper::delete('Deleted mosque ' . $masjid->name, $masjid);
        });
    }

    public function datatable(Request $request)
    {
        $query = Masjid::query()
            ->select('id', 'name', 'alamat', 'rt_rw', 'ketua_takmir', 'phone', 'is_active')
            ->withCount('petugas');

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
                if ($auth->can('petugas_masjid.view')) {
                    $html .= FunctionHelper::renderDropdownMenuItem(
                        slot: '<i class="ph-duotone ph-identification-badge"></i>Petugas Masjid',
                        href: route('master.petugas_masjid.index', ['masjid' => SecurityHelper::encode($row->id, false)])
                    );
                }

                return $html . FunctionHelper::standardDatatableAction('masjid');
            })
            ->setRowAttr(['data-id' => fn($row) => SecurityHelper::encode($row->id)])
            ->addIndexColumn()
            ->rawColumns(['dropdown_item'])
            ->make(true);
    }
}
