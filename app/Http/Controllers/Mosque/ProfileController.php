<?php

namespace App\Http\Controllers\Mosque;

use App\Helpers\ConstantsHelper;
use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\Profile\PasswordRequest;
use App\Services\ProfileService;

/** Profil akun petugas (dibuka dari menu user di header): data hanya dilihat, password bisa diganti sendiri. */
class ProfileController extends Controller
{
    protected $prefix = 'mosque_profile';
    protected $title = 'Profil Saya';

    public function __construct(private ProfileService $service)
    {
        parent::__construct();
    }

    public function index()
    {
        return view(ConstantsHelper::VIEW_MOSQUE_FOLDER . 'profile.index', ['staff' => auth('mosque')->user()]);
    }

    public function updatePassword(PasswordRequest $request)
    {
        $this->service->updatePassword(auth('mosque')->user(), $request->validated()['password']);

        return ResponseHelper::successResponse('Password berhasil diganti');
    }
}
