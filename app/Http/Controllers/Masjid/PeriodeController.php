<?php

namespace App\Http\Controllers\Masjid;

use App\Helpers\ConstantsHelper;
use App\Http\Controllers\Controller;
use App\Services\ZakatFitrah\PeriodeService;

/** Daftar periode untuk petugas masjid: pintu masuk ke pelaporan zakat dan jumlah penerima asnaf. */
class PeriodeController extends Controller
{
    protected $module = 'masjid';
    protected $prefix = 'periode';
    protected $title = 'Periode Zakat';

    public function __construct(private PeriodeService $service)
    {
        parent::__construct();
    }

    public function index()
    {
        return view(ConstantsHelper::VIEW_MASJID_FOLDER . 'periode.index', [
            'daftarPeriode' => $this->service->cards(auth('masjid')->user()->masjid_id),
        ]);
    }
}
