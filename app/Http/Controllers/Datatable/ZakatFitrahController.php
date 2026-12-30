<?php

namespace App\Http\Controllers\Datatable;

use App\Services\ZakatFitrah\PelaporanService;
use Illuminate\Http\Request;

class ZakatFitrahController extends _BaseDatatableController
{
    public function pelaporan(Request $request, PelaporanService $service)
    {
        return $service->datatable($request);
    }
}
