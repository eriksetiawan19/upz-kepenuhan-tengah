<?php

namespace App\Http\Controllers\User;

use App\Helpers\ConstantsHelper;
use App\Http\Controllers\Controller;

class DashboardController extends Controller
{
    protected $prefix = 'dashboard';
    protected $title = 'app.Dashboard';

    public function index()
    {
        return view(ConstantsHelper::VIEW_USER_FOLDER . 'dashboard.index');
    }
}
