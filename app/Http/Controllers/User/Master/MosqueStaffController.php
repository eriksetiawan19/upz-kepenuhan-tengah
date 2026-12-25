<?php

namespace App\Http\Controllers\User\Master;

use App\Helpers\ConstantsHelper;
use App\Helpers\ResponseHelper;
use App\Helpers\SecurityHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\Master\MosqueStaffRequest;
use App\Http\Requests\User\UserManagement\ResetPasswordRequest;
use App\Services\Master\MosqueStaffService;
use Illuminate\Http\Request;

/** Petugas masjid = akun login guard mosque, dikelola oleh pengurus UPZ. */
class MosqueStaffController extends Controller
{
    protected $viewFolder = ConstantsHelper::VIEW_USER_FOLDER . 'master.mosque-staff.';
    protected $module = 'master';
    protected $prefix = 'mosque_staff';
    protected $title = 'Petugas Masjid';

    public function __construct(private MosqueStaffService $service)
    {
        parent::__construct();
    }

    /** ?mosque=<id ter-encode> mengisi filter masjid (tautan "Petugas Masjid" di halaman Masjid). */
    public function index(Request $request)
    {
        $id = SecurityHelper::decode($request->query('mosque'));

        return view($this->viewFolder . 'index', ['filterMosque' => $id === null ? null : SecurityHelper::encode($id, false)]);
    }

    public function show($id)
    {
        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_FIND, $this->service->formData(SecurityHelper::decodeOrFail($id)));
    }

    public function store(MosqueStaffRequest $request)
    {
        $this->service->create($request->validated());

        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_ADD);
    }

    public function update(MosqueStaffRequest $request, $id)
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
