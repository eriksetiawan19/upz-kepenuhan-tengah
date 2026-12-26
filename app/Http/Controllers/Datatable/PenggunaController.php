<?php

namespace App\Http\Controllers\Datatable;

use App\Services\Pengguna\LogAktivitasService;
use App\Services\Pengguna\RoleService;
use App\Services\Pengguna\UserService;
use Illuminate\Http\Request;

class PenggunaController extends _BaseDatatableController
{
    public function user(Request $request, UserService $service)
    {
        return $service->datatable($request);
    }

    public function role(Request $request, RoleService $service)
    {
        return $service->datatable($request);
    }

    public function logAktivitas(Request $request, LogAktivitasService $service)
    {
        return $service->datatable($request);
    }
}
