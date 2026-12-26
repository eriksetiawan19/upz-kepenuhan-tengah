<?php

namespace App\Http\Controllers\Masjid;

use App\Helpers\ConstantsHelper;
use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\Profil\PasswordRequest;
use App\Services\ProfilService;

/** Profil akun petugas (dibuka dari menu user di header): data hanya dilihat, password bisa diganti sendiri. */
class ProfilController extends Controller
{
    protected $prefix = 'masjid_profil';
    protected $title = 'Profil Saya';

    public function __construct(private ProfilService $service)
    {
        parent::__construct();
    }

    public function index()
    {
        return view(ConstantsHelper::VIEW_MASJID_FOLDER . 'profil.index', ['petugas' => auth('masjid')->user()]);
    }

    public function updatePassword(PasswordRequest $request)
    {
        $this->service->updatePassword(auth('masjid')->user(), $request->validated()['password']);

        return ResponseHelper::successResponse('Password berhasil diganti');
    }
}
