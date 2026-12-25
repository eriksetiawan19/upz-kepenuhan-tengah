<?php

namespace App\Http\Controllers\Datatable;

use App\Services\Master\MosqueService;
use App\Services\Master\MosqueStaffService;
use Illuminate\Http\Request;

class MasterController extends _BaseDatatableController
{
    public function mosque(Request $request, MosqueService $service)
    {
        return $service->datatable($request);
    }

    public function mosqueStaff(Request $request, MosqueStaffService $service)
    {
        return $service->datatable($request);
    }
}
