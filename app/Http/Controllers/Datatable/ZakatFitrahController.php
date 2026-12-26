<?php

namespace App\Http\Controllers\Datatable;

use App\Services\ZakatFitrah\PeriodeService;
use App\Services\ZakatFitrah\SetoranService;
use Illuminate\Http\Request;

class ZakatFitrahController extends _BaseDatatableController
{
    public function periode(Request $request, PeriodeService $service)
    {
        return $service->datatable($request);
    }

    public function setoran(Request $request, SetoranService $service)
    {
        return $service->datatable($request);
    }
}
