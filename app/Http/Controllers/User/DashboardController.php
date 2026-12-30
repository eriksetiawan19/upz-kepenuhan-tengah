<?php

namespace App\Http\Controllers\User;

use App\Helpers\ConstantsHelper;
use App\Http\Controllers\Controller;
use App\Services\ZakatFitrah\DashboardService;

class DashboardController extends Controller
{
    protected $prefix = 'dashboard';
    protected $title = 'Dashboard';

    public function __construct(private DashboardService $service)
    {
        parent::__construct();
    }

    public function index()
    {
        // Angka zakat hanya untuk yang boleh membuka pelaporan atau pembagian.
        $bolehZakat = auth()->user()->canAny(['pelaporan.view', 'pembagian.view']);

        return view(ConstantsHelper::VIEW_USER_FOLDER . 'dashboard.index', ['bolehZakat' => $bolehZakat] + ($bolehZakat ? $this->service->pageData() : []));
    }
}
