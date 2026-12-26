<?php

namespace App\Services\Pengguna;

use App\Helpers\ConstantsHelper;
use App\Helpers\FunctionHelper;
use App\Helpers\SecurityHelper;
use App\Models\LogAktivitas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class LogAktivitasService
{
    /**
     * Tanpa log_aktivitas.view_all hanya log milik sendiri;
     * dengan view_all termasuk log petugas masjid; selain Root tidak bisa melihat log user Root.
     */
    private function query(): Builder
    {
        $user = auth()->user();
        $query = LogAktivitas::query();

        if (!$user->can('log_aktivitas.view_all')) {
            return $query->where('user_id', $user->id);
        }

        if (!$user->isRoot()) {
            $query->where(fn($q) => $q->whereNull('user_id')
                ->orWhereDoesntHave('user.roles', fn($r) => $r->whereIn('name', ConstantsHelper::STATIC_ROLE)));
        }

        return $query;
    }

    public function detail($id): array
    {
        $log = $this->query()->with(['user:id,name,username', 'masjid:id,name', 'petugasMasjid:id,name,username'])->findOrFail($id);

        return [
            'name' => $log->actorName(),
            'subtitle' => $log->actorSubtitle(),
            'action' => $log->action,
            'description' => $log->description,
            'data' => $log->data,
            'device' => collect([$log->platform, $log->device, $log->browser])->filter()->join(' / ') ?: '-',
            'ip' => $log->ip,
            'created_at' => FunctionHelper::dateTimeFormatter($log->created_at),
        ];
    }

    public function datatable(Request $request)
    {
        $query = $this->query()
            ->with(['user:id,name,username', 'masjid:id,name', 'petugasMasjid:id,name,username'])
            ->select('id', 'user_id', 'masjid_id', 'petugas_masjid_id', 'action', 'description', 'platform', 'device', 'browser', 'ip', 'created_at');

        if (empty($request->input('order'))) {
            $query->orderByDesc('id');
        }
        if ($request->filled('start_date')) {
            $query->where('created_at', '>=', $request->date('start_date')->startOfDay());
        }
        if ($request->filled('end_date')) {
            $query->where('created_at', '<=', $request->date('end_date')->endOfDay());
        }
        if ($request->filled('action')) {
            $query->where('action', $request->input('action'));
        }
        if ($request->filled('user') && auth()->user()->can('log_aktivitas.view_all')) {
            $query->where('user_id', SecurityHelper::decode($request->input('user')));
        }

        return DataTables::eloquent($query)
            ->editColumn('id', fn($row) => SecurityHelper::encode($row->id))
            ->addColumn('name', fn($row) => $row->actorName())
            ->addColumn('subtitle', fn($row) => $row->actorSubtitle())
            ->addColumn('device_info', fn($row) => collect([$row->platform, $row->device, $row->browser])->filter()->join(' / ') ?: '-')
            ->editColumn('created_at', fn($row) => FunctionHelper::dateTimeFormatter($row->created_at))
            ->setRowAttr(['data-id' => fn($row) => SecurityHelper::encode($row->id)])
            ->removeColumn('user_id', 'user', 'masjid_id', 'masjid', 'petugas_masjid_id', 'petugas_masjid')
            ->addIndexColumn()
            ->make(true);
    }
}
