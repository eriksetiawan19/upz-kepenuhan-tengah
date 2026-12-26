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

/** Periode zakat fitrah. Status (belum dibuka / dibuka / ditutup) otomatis dari tanggal buka & tutup. */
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

    /** Periode yang ditutup terkunci (acuan laporan yang sudah selesai), kecuali tanggalnya diubah sehingga tidak lagi ditutup. */
    public function update($id, array $data): Periode
    {
        return DB::transaction(function () use ($id, $data) {
            $periode = Periode::lockForUpdate()->findOrFail($id);
            $old = $this->logData($periode);
            $wasClosed = $periode->status === Periode::STATUS_CLOSED;
            $periode->fill(Arr::except($data, 'ketentuan'));
            if ($wasClosed && $periode->status === Periode::STATUS_CLOSED) {
                throw new AppException('Periode sudah ditutup. Perpanjang tanggal tutup input untuk membukanya kembali.', 409);
            }

            $periode->save();
            $this->syncKetentuan($periode, $data['ketentuan']);
            LogHelper::update('Updated period ' . $periode->name, $old, $this->logData($periode), $periode->id);

            return $periode;
        });
    }

    /** Periode yang pernah dibuka bisa sudah dipakai masjid, jadi hanya yang belum dibuka yang boleh dihapus. */
    public function delete($id): void
    {
        DB::transaction(function () use ($id) {
            $periode = Periode::lockForUpdate()->findOrFail($id);
            if ($periode->status !== Periode::STATUS_UPCOMING) {
                throw new AppException('Hanya periode yang belum dibuka yang bisa dihapus.', 409);
            }

            $old = $this->logData($periode);
            $periode->delete();
            LogHelper::delete('Deleted period ' . $periode->name, $old);
        });
    }

    public function datatable(Request $request)
    {
        $query = Periode::query()
            ->select('id', 'tahun_hijriah', 'tanggal_buka', 'tanggal_tutup', 'takaran_beras')
            ->with('ketentuan');

        if (empty($request->input('order'))) {
            $query->orderByDesc('tahun_hijriah');
        }
        if ($request->filled('status')) {
            $query->withStatus($request->input('status'));
        }

        $auth = auth()->user();
        $canEdit = $auth->can('periode.edit');
        $canDelete = $auth->can('periode.delete');

        return DataTables::eloquent($query)
            ->editColumn('id', fn($row) => SecurityHelper::encode($row->id))
            ->addColumn('name', fn($row) => $row->name)
            ->addColumn('status', fn($row) => $row->status)
            // Rentang tanggal antar periode tidak bertumpuk, jadi urutan tanggal = urutan status.
            ->orderColumn('status', 'tanggal_buka $1')
            ->editColumn('tanggal_buka', fn($row) => FunctionHelper::dateFormatter($row->tanggal_buka))
            ->editColumn('tanggal_tutup', fn($row) => FunctionHelper::dateFormatter($row->tanggal_tutup))
            ->addColumn('ketentuan_list', fn($row) => $this->ketentuanList($row))
            ->removeColumn('ketentuan')
            ->addColumn('dropdown_item', function ($row) use ($canEdit, $canDelete) {
                $html = '';
                if ($canEdit) {
                    $html .= FunctionHelper::renderDropdownMenuItem('edit-data');
                }
                if ($canDelete && $row->status === Periode::STATUS_UPCOMING) {
                    $html .= FunctionHelper::renderDropdownMenuItem('delete-data');
                }

                return $html;
            })
            ->setRowAttr(['data-id' => fn($row) => SecurityHelper::encode($row->id)])
            ->addIndexColumn()
            ->rawColumns(['ketentuan_list', 'dropdown_item'])
            ->make(true);
    }

    /** Isi kolom ketentuan: takaran beras, jumlah ketentuan, dan tombol Detail yang membuka daftarnya (gaya .ketentuan-detail & .ketentuan-list di app.css). */
    private function ketentuanList(Periode $periode): string
    {
        $summary = '<div>' . FunctionHelper::numberFormatter($periode->takaran_beras) . ' kg/jiwa'
            . ' <span class="text-muted">· ' . $periode->ketentuan->count() . ' ketentuan</span></div>';
        if ($periode->ketentuan->isEmpty()) {
            return $summary;
        }

        return $summary
            . '<details class="ketentuan-detail"><summary><i class="ph ph-caret-down"></i>Detail</summary>'
            . '<div class="ketentuan-list">' . $periode->ketentuan->map(fn($ketentuan) => '<div class="ketentuan-list-item">'
            . '<div class="ketentuan-list-info"><div class="fw-semibold">' . e($ketentuan->name) . '</div>'
            . ($ketentuan->description ? '<div class="text-muted small">' . e($ketentuan->description) . '</div>' : '')
            . '</div>'
            . '<div class="ketentuan-list-price"><div class="fw-semibold">' . FunctionHelper::moneyFormatter($periode->pricePerPerson($ketentuan)) . '/jiwa</div>'
            . '<div class="text-muted small">' . FunctionHelper::moneyFormatter($ketentuan->harga_per_kg) . '/kg</div></div>'
            . '</div>')->join('') . '</div></details>';
    }
}
