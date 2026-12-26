<?php

namespace App\Http\Controllers\User;

use App\Helpers\ConstantsHelper;
use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\Profil\PasswordRequest;
use App\Http\Requests\User\Profil\ProfilRequest;
use App\Services\ProfilService;

class ProfilController extends Controller
{
    protected $prefix = 'profil';
    protected $title = 'Profil Saya';

    public function __construct(private ProfilService $service)
    {
        parent::__construct();
    }

    public function index()
    {
        return view(ConstantsHelper::VIEW_USER_FOLDER . 'profil.index', ['user' => auth()->user()]);
    }

    public function update(ProfilRequest $request)
    {
        $this->service->update($request->user(), $request->validated());

        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_EDIT);
    }

    public function updatePassword(PasswordRequest $request)
    {
        $this->service->updatePassword($request->user(), $request->validated()['password']);

        return ResponseHelper::successResponse('Password berhasil diganti');
    }
}
