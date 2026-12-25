<?php

namespace App\Http\Controllers\User\UserManagement;

use App\Helpers\ConstantsHelper;
use App\Helpers\ResponseHelper;
use App\Helpers\SecurityHelper;
use App\Http\Controllers\Controller;
use App\Services\UserManagement\ActivityLogService;

class ActivityLogController extends Controller
{
    protected $viewFolder = ConstantsHelper::VIEW_USER_FOLDER . 'user-management.activity-log.';
    protected $module = 'user_management';
    protected $prefix = 'activity_log';
    protected $title = 'app.Activity Log';

    public function __construct(private ActivityLogService $service)
    {
        parent::__construct();
    }

    public function index()
    {
        return view($this->viewFolder . 'index');
    }

    public function show($id)
    {
        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_FIND, $this->service->detail(SecurityHelper::decodeOrFail($id)));
    }
}
