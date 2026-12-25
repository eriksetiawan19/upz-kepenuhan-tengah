<?php

namespace App\Http\Controllers\User\UserManagement;

use App\Helpers\ConstantsHelper;
use App\Helpers\ResponseHelper;
use App\Helpers\SecurityHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\UserManagement\ResetPasswordRequest;
use App\Http\Requests\User\UserManagement\UserRequest;
use App\Services\UserManagement\UserService;

class UserController extends Controller
{
    protected $viewFolder = ConstantsHelper::VIEW_USER_FOLDER . 'user-management.user.';
    protected $module = 'user_management';
    protected $prefix = 'user';
    protected $title = 'Data User';

    public function __construct(private UserService $service)
    {
        parent::__construct();
    }

    public function index()
    {
        return view($this->viewFolder . 'index');
    }

    public function show($id)
    {
        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_FIND, $this->service->formData(SecurityHelper::decodeOrFail($id)));
    }

    public function store(UserRequest $request)
    {
        $this->service->create($request->validated());

        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_ADD);
    }

    public function update(UserRequest $request, $id)
    {
        $this->service->update(SecurityHelper::decodeOrFail($id), $request->validated());

        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_EDIT);
    }

    public function destroy($id)
    {
        $this->service->delete(SecurityHelper::decodeOrFail($id));

        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_DELETE);
    }

    public function resetPassword(ResetPasswordRequest $request, $id)
    {
        $this->service->resetPassword(SecurityHelper::decodeOrFail($id), $request->validated()['password']);

        return ResponseHelper::successResponse('Password berhasil direset');
    }
}
