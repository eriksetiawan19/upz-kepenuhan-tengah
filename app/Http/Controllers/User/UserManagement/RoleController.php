<?php

namespace App\Http\Controllers\User\UserManagement;

use App\Helpers\ConstantsHelper;
use App\Helpers\ResponseHelper;
use App\Helpers\SecurityHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\UserManagement\RoleRequest;
use App\Http\Requests\User\UserManagement\StorePermissionRequest;
use App\Services\UserManagement\RoleService;

class RoleController extends Controller
{
    protected $viewFolder = ConstantsHelper::VIEW_USER_FOLDER . 'user-management.role.';
    protected $module = 'user_management';
    protected $prefix = 'role';
    protected $title = 'app.Roles & Permissions';

    public function __construct(private RoleService $service)
    {
        parent::__construct();
    }

    public function index()
    {
        return view($this->viewFolder . 'index');
    }

    public function show($id)
    {
        $role = $this->service->find(SecurityHelper::decodeOrFail($id));

        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_FIND, ['name' => $role->name]);
    }

    public function store(RoleRequest $request)
    {
        $this->service->create($request->validated());

        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_ADD);
    }

    public function update(RoleRequest $request, $id)
    {
        $this->service->update(SecurityHelper::decodeOrFail($id), $request->validated());

        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_EDIT);
    }

    public function destroy($id)
    {
        $this->service->delete(SecurityHelper::decodeOrFail($id));

        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_DELETE);
    }

    public function permission($id)
    {
        $data = $this->service->permissionData(SecurityHelper::decodeOrFail($id));
        $data['encodedId'] = $id;
        $data['web'] = ['title' => __('app.Permissions of :role', ['role' => $data['role']->name]), 'page' => $this->prefix];

        return view($this->viewFolder . 'permission', $data);
    }

    public function storePermission(StorePermissionRequest $request, $id)
    {
        $this->service->syncPermissions(SecurityHelper::decodeOrFail($id), $request->validated()['permissions']);

        return ResponseHelper::successResponse('message.permission_saved');
    }
}
