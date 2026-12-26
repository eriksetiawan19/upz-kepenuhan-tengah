<?php

namespace App\Http\Controllers\Datatable;

use App\Services\ZakatFitrah\PeriodeService;
use Illuminate\Http\Request;

class ZakatFitrahController extends _BaseDatatableController
{
    public function periode(Request $request, PeriodeService $service)
    {
        return $service->datatable($request);
    }
}
