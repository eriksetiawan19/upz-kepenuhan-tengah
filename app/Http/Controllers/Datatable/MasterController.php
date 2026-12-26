<?php

namespace App\Http\Controllers\Datatable;

use App\Services\Master\MasjidService;
use App\Services\Master\PetugasMasjidService;
use Illuminate\Http\Request;

class MasterController extends _BaseDatatableController
{
    public function masjid(Request $request, MasjidService $service)
    {
        return $service->datatable($request);
    }

    public function petugasMasjid(Request $request, PetugasMasjidService $service)
    {
        return $service->datatable($request);
    }
}
