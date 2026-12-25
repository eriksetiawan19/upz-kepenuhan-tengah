<?php

namespace App\Http\Controllers\User;

use App\Helpers\ConstantsHelper;
use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\Profile\PasswordRequest;
use App\Http\Requests\User\Profile\ProfileRequest;
use App\Services\ProfileService;

class ProfileController extends Controller
{
    protected $prefix = 'profile';
    protected $title = 'app.My Profile';

    public function __construct(private ProfileService $service)
    {
        parent::__construct();
    }

    public function index()
    {
        return view(ConstantsHelper::VIEW_USER_FOLDER . 'profile.index', ['user' => auth()->user()]);
    }

    public function update(ProfileRequest $request)
    {
        $this->service->update($request->user(), $request->validated());

        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_EDIT);
    }

    public function updatePassword(PasswordRequest $request)
    {
        $this->service->updatePassword($request->user(), $request->validated()['password']);

        return ResponseHelper::successResponse('message.password_changed');
    }
}
