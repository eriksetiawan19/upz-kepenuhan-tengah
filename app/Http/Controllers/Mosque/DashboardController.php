<?php

namespace App\Http\Controllers\Mosque;

use App\Helpers\ConstantsHelper;
use App\Http\Controllers\Controller;

class DashboardController extends Controller
{
    protected $prefix = 'mosque_dashboard';
    protected $title = 'app.Dashboard';

    public function index()
    {
        return view(ConstantsHelper::VIEW_MOSQUE_FOLDER . 'dashboard.index', ['staff' => auth('mosque')->user()]);
    }
}
