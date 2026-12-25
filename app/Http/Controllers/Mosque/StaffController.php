<?php

namespace App\Http\Controllers\Mosque;

use App\Helpers\ConstantsHelper;
use App\Helpers\ResponseHelper;
use App\Helpers\SecurityHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Mosque\StaffRequest;
use App\Http\Requests\User\UserManagement\ResetPasswordRequest;
use App\Services\Mosque\StaffService;
use Illuminate\Http\Request;

/** Petugas Masjid: akun petugas di masjid yang login, dikelola oleh petugasnya sendiri. */
class StaffController extends Controller
{
    protected $module = 'mosque';
    protected $route = 'staff';
    protected $prefix = 'mosque_staff';
    protected $title = 'Petugas Masjid';

    public function __construct(private StaffService $service)
    {
        parent::__construct();
    }

    public function index()
    {
        return view(ConstantsHelper::VIEW_MOSQUE_FOLDER . 'staff.index');
    }

    public function datatable(Request $request)
    {
        return $this->service->datatable($request);
    }

    public function show($id)
    {
        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_FIND, $this->service->formData(SecurityHelper::decodeOrFail($id)));
    }

    public function store(StaffRequest $request)
    {
        $this->service->create($request->validated());

        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_ADD);
    }

    public function update(StaffRequest $request, $id)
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
