<?php

namespace App\Http\Controllers\Mosque;

use App\Helpers\ConstantsHelper;
use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\Profile\PasswordRequest;
use App\Services\ProfileService;

/** Profil petugas & masjidnya: data hanya dilihat (diubah oleh pengurus UPZ), password bisa diganti sendiri. */
class ProfileController extends Controller
{
    protected $prefix = 'mosque_profile';
    protected $title = 'app.Mosque Profile';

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

        return ResponseHelper::successResponse('message.password_changed');
    }
}
