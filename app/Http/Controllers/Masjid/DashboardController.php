<?php

namespace App\Http\Controllers\Masjid;

use App\Helpers\ConstantsHelper;
use App\Http\Controllers\Controller;
use App\Services\Masjid\PelaporanService;
use App\Services\Master\MasjidService;

class DashboardController extends Controller
{
    protected $prefix = 'masjid_dashboard';
    protected $title = 'Dashboard';

    public function __construct(private MasjidService $service, private PelaporanService $pelaporanService)
    {
        parent::__construct();
    }

    public function index()
    {
        $petugas = auth('masjid')->user();
        $masjid = $this->service->profile($petugas->masjid_id);

        return view(ConstantsHelper::VIEW_MASJID_FOLDER . 'dashboard.index', [
            'petugas' => $petugas,
            'masjid' => $masjid,
            'point' => $this->service->mapPoint($masjid),
        ] + $this->pelaporanService->dashboardData());
    }
}
