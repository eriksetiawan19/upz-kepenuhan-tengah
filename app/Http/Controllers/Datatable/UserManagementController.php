<?php

namespace App\Http\Controllers\Datatable;

use App\Services\UserManagement\ActivityLogService;
use App\Services\UserManagement\RoleService;
use App\Services\UserManagement\UserService;
use Illuminate\Http\Request;

class UserManagementController extends _BaseDatatableController
{
    public function user(Request $request, UserService $service)
    {
        return $service->datatable($request);
    }

    public function role(Request $request, RoleService $service)
    {
        return $service->datatable($request);
    }

    public function activityLog(Request $request, ActivityLogService $service)
    {
        return $service->datatable($request);
    }
}
