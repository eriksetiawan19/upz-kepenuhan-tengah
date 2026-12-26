<?php

namespace App\Http\Controllers\Masjid;

use App\Helpers\ConstantsHelper;
use App\Helpers\ResponseHelper;
use App\Helpers\SecurityHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Masjid\PetugasRequest;
use App\Http\Requests\User\Pengguna\ResetPasswordRequest;
use App\Services\Masjid\PetugasService;
use Illuminate\Http\Request;

/** Petugas Masjid: akun petugas di masjid yang login, dikelola oleh petugasnya sendiri. */
class PetugasController extends Controller
{
    protected $module = 'masjid';
    protected $route = 'petugas';
    protected $prefix = 'petugas_masjid';
    protected $title = 'Petugas Masjid';

    public function __construct(private PetugasService $service)
    {
        parent::__construct();
    }

    public function index()
    {
        return view(ConstantsHelper::VIEW_MASJID_FOLDER . 'petugas.index');
    }

    public function datatable(Request $request)
    {
        return $this->service->datatable($request);
    }

    public function show($id)
    {
        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_FIND, $this->service->formData(SecurityHelper::decodeOrFail($id)));
    }

    public function store(PetugasRequest $request)
    {
        $this->service->create($request->validated());

        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_ADD);
    }

    public function update(PetugasRequest $request, $id)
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
