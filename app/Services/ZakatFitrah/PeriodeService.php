<?php

namespace App\Services\ZakatFitrah;

use App\Exceptions\AppException;
use App\Helpers\FunctionHelper;
use App\Helpers\LogHelper;
use App\Helpers\SecurityHelper;
use App\Models\Periode;
use App\Models\KetentuanZakat;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

/** Periode zakat fitrah. Alur status: draf → dibuka → ditutup (bisa dibuka kembali untuk koreksi). */
class PeriodeService
{
    const DEFAULT_RICE_PER_PERSON = 2.5;

    public function formData($id): array
    {
        $periode = Periode::findOrFail($id);

        return [
            'tanggal_buka' => $periode->tanggal_buka->format('Y-m-d'),
            'tanggal_tutup' => $periode->tanggal_tutup->format('Y-m-d'),
            'ketentuan' => $periode->ketentuan->map(fn($ketentuan) => ['id' => SecurityHelper::encode($ketentuan->id)] + $this->ketentuanData($ketentuan))->all(),
        ] + $periode->only(['tahun_hijriah', 'takaran_beras']);
    }

    /** Isian awal form tambah: tahun +1 dan salinan ketentuan zakat dari periode terakhir. */
    public function defaults(): array
    {
        $last = Periode::orderByDesc('tahun_hijriah')->first();

        return [
            'tahun_hijriah' => $last ? $last->tahun_hijriah + 1 : Periode::currentHijriYear(),
            'takaran_beras' => self::DEFAULT_RICE_PER_PERSON,
            // Tanpa id: disimpan sebagai ketentuan baru, periode lama tidak berubah.
            'ketentuan' => $last ? $last->ketentuan->map(fn($ketentuan) => $this->ketentuanData($ketentuan))->all() : [],
        ];
    }

    private function ketentuanData(KetentuanZakat $ketentuan): array
    {
        return $ketentuan->only(['name', 'description', 'harga_per_kg']);
    }

    /** Atribut periode beserta ketentuannya untuk log. */
    private function logData(Periode $periode): array
    {
        return $periode->attributesToArray()
            + ['ketentuan' => $periode->ketentuan()->get()->map(fn($ketentuan) => $this->ketentuanData($ketentuan))->all()];
    }

    /** Samakan ketentuan dengan isian form: id milik periode ini diperbarui, yang lain dibuat, yang tidak dikirim dihapus. */
    private function syncKetentuan(Periode $periode, array $daftarKetentuan): void
    {
        $existing = $periode->ketentuan()->get()->keyBy('id');

        foreach ($daftarKetentuan as $data) {
            $ketentuan = $existing->pull($data['id'] ?? 0) ?? $periode->ketentuan()->make();
            $ketentuan->fill(Arr::only($data, ['name', 'description', 'harga_per_kg']))->save();
        }

        $existing->each->delete();
    }

    /** Pilihan tahun Hijriah [tahun => label]: tahun lalu s.d. 5 tahun ke depan, diperluas agar mencakup semua periode yang ada. */
    public function yearOptions(): array
    {
        $current = Periode::currentHijriYear();
        $first = min($current - 1, Periode::min('tahun_hijriah') ?? $current);
        $last = max($current, Periode::max('tahun_hijriah') ?? $current) + 5;

        return collect(range($first, $last))
            ->mapWithKeys(fn($year) => [$year => "$year H / " . Periode::gregorianYear($year)])
            ->all();
    }

    public function create(array $data): Periode
    {
        return DB::transaction(function () use ($data) {
            $periode = Periode::create(Arr::except($data, 'ketentuan'));
            $this->syncKetentuan($periode, $data['ketentuan']);
            LogHelper::insert('Created period ' . $periode->name, $this->logData($periode));

            return $periode;
        });
    }

    /** Periode yang ditutup terkunci: nilainya menjadi acuan laporan yang sudah selesai. */
    public function update($id, array $data): Periode
    {
        return DB::transaction(function () use ($id, $data) {
            $periode = Periode::lockForUpdate()->findOrFail($id);
            if ($periode->status === Periode::STATUS_CLOSED) {
                throw new AppException('Periode sudah ditutup, tidak bisa diedit. Buka kembali periodenya dulu.', 409);
            }

            $old = $this->logData($periode);
            $periode->update(Arr::except($data, 'ketentuan'));
            $this->syncKetentuan($periode, $data['ketentuan']);
            LogHelper::update('Updated period ' . $periode->name, $old, $this->logData($periode), $periode->id);

            return $periode;
        });
    }

    /** Hanya satu periode boleh dibuka pada satu waktu. */
    public function open($id): void
    {
        DB::transaction(function () use ($id) {
            // Kunci semua periode agar dua permintaan bersamaan tidak membuka dua periode.
            $semuaPeriode = Periode::orderBy('id')->lockForUpdate()->get();
            $periode = $semuaPeriode->find($id) ?? Periode::findOrFail($id);
            if ($periode->status === Periode::STATUS_OPEN) {
                throw new AppException('Periode sudah dibuka.', 409);
            }
            if ($other = $semuaPeriode->firstWhere('status', Periode::STATUS_OPEN)) {
                throw new AppException("Periode {$other->name} masih dibuka. Tutup periode itu dulu.", 409);
            }

            $this->changeStatus($periode, Periode::STATUS_OPEN, 'Opened');
        });
    }

    public function close($id): void
    {
        DB::transaction(function () use ($id) {
            $periode = Periode::lockForUpdate()->findOrFail($id);
            if ($periode->status !== Periode::STATUS_OPEN) {
                throw new AppException('Hanya periode yang sedang dibuka yang bisa ditutup.', 409);
            }

            $this->changeStatus($periode, Periode::STATUS_CLOSED, 'Closed');
        });
    }

    private function changeStatus(Periode $periode, string $status, string $verb): void
    {
        $old = $periode->attributesToArray();
        $periode->forceFill(['status' => $status])->save();
        LogHelper::update("$verb period " . $periode->name, $old, $periode);
    }

    /** Periode yang pernah dibuka bisa sudah dipakai masjid, jadi hanya draf yang boleh dihapus. */
    public function delete($id): void
    {
        DB::transaction(function () use ($id) {
            $periode = Periode::lockForUpdate()->findOrFail($id);
            if ($periode->status !== Periode::STATUS_DRAFT) {
                throw new AppException('Hanya periode berstatus draf yang bisa dihapus.', 409);
            }

            $old = $this->logData($periode);
            $periode->delete();
            LogHelper::delete('Deleted period ' . $periode->name, $old);
        });
    }

    public function datatable(Request $request)
    {
        $query = Periode::query()
            ->select('id', 'tahun_hijriah', 'tanggal_buka', 'tanggal_tutup', 'takaran_beras', 'status')
            ->with('ketentuan');

        if (empty($request->input('order'))) {
            $query->orderByDesc('tahun_hijriah');
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $auth = auth()->user();
        $canEdit = $auth->can('periode.edit');
        $canDelete = $auth->can('periode.delete');

        return DataTables::eloquent($query)
            ->editColumn('id', fn($row) => SecurityHelper::encode($row->id))
            ->addColumn('name', fn($row) => $row->name)
            ->editColumn('tanggal_buka', fn($row) => FunctionHelper::dateFormatter($row->tanggal_buka))
            ->editColumn('tanggal_tutup', fn($row) => FunctionHelper::dateFormatter($row->tanggal_tutup))
            ->editColumn('takaran_beras', fn($row) => FunctionHelper::numberFormatter($row->takaran_beras) . ' kg')
            ->addColumn('ketentuan_list', fn($row) => $row->ketentuan->map(fn($ketentuan) => '<div>' . e($ketentuan->name)
                . ' <span class="fw-semibold">' . FunctionHelper::moneyFormatter($row->pricePerPerson($ketentuan)) . '/jiwa</span>'
                . ' <span class="text-muted small">(' . FunctionHelper::moneyFormatter($ketentuan->harga_per_kg) . '/kg)</span>'
                . ($ketentuan->description ? '<div class="text-muted small text-wrap">' . e($ketentuan->description) . '</div>' : '')
                . '</div>')->join(''))
            ->removeColumn('ketentuan')
            ->addColumn('dropdown_item', function ($row) use ($canEdit, $canDelete) {
                $html = '';
                if ($canEdit) {
                    $html .= match ($row->status) {
                        Periode::STATUS_OPEN => FunctionHelper::renderDropdownMenuItem('close-periode', '<i class="ph-duotone ph-lock"></i>Tutup Periode'),
                        Periode::STATUS_CLOSED => FunctionHelper::renderDropdownMenuItem('open-periode', '<i class="ph-duotone ph-lock-open"></i>Buka Kembali'),
                        default => FunctionHelper::renderDropdownMenuItem('open-periode', '<i class="ph-duotone ph-lock-open"></i>Buka Periode'),
                    };
                    if ($row->status !== Periode::STATUS_CLOSED) {
                        $html .= FunctionHelper::renderDropdownMenuItem('edit-data');
                    }
                }
                if ($canDelete && $row->status === Periode::STATUS_DRAFT) {
                    $html .= FunctionHelper::renderDropdownMenuItem('delete-data');
                }

                return $html;
            })
            ->setRowAttr(['data-id' => fn($row) => SecurityHelper::encode($row->id)])
            ->addIndexColumn()
            ->rawColumns(['ketentuan_list', 'dropdown_item'])
            ->make(true);
    }
}
