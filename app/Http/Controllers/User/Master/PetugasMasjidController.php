<?php

namespace App\Http\Controllers\User\Master;

use App\Helpers\ConstantsHelper;
use App\Helpers\ResponseHelper;
use App\Helpers\SecurityHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\Master\PetugasMasjidRequest;
use App\Http\Requests\User\Pengguna\ResetPasswordRequest;
use App\Services\Master\PetugasMasjidService;
use Illuminate\Http\Request;

/** Petugas masjid = akun login guard masjid, dikelola oleh pengurus UPZ. */
class PetugasMasjidController extends Controller
{
    protected $viewFolder = ConstantsHelper::VIEW_USER_FOLDER . 'master.petugas-masjid.';
    protected $module = 'master';
    protected $prefix = 'petugas_masjid';
    protected $title = 'Petugas Masjid';

    public function __construct(private PetugasMasjidService $service)
    {
        parent::__construct();
    }

    /** ?masjid=<id ter-encode> mengisi filter masjid (tautan "Petugas Masjid" di halaman Masjid). */
    public function index(Request $request)
    {
        $id = SecurityHelper::decode($request->query('masjid'));

        return view($this->viewFolder . 'index', ['filterMasjid' => $id === null ? null : SecurityHelper::encode($id, false)]);
    }

    public function show($id)
    {
        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_FIND, $this->service->formData(SecurityHelper::decodeOrFail($id)));
    }

    public function store(PetugasMasjidRequest $request)
    {
        $this->service->create($request->validated());

        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_ADD);
    }

    public function update(PetugasMasjidRequest $request, $id)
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
