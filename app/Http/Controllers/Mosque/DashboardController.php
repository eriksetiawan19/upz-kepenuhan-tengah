<?php

namespace App\Http\Controllers\Mosque;

use App\Helpers\ConstantsHelper;
use App\Http\Controllers\Controller;
use App\Services\Master\MosqueService;

class DashboardController extends Controller
{
    protected $prefix = 'mosque_dashboard';
    protected $title = 'Dashboard';

    public function __construct(private MosqueService $service)
    {
        parent::__construct();
    }

    public function index()
    {
        $staff = auth('mosque')->user();
        $mosque = $this->service->profile($staff->mosque_id);

        return view(ConstantsHelper::VIEW_MOSQUE_FOLDER . 'dashboard.index', [
            'staff' => $staff,
            'mosque' => $mosque,
            'point' => $this->service->mapPoint($mosque),
        ]);
    }
}
