<?php

namespace App\Http\Controllers\User\Master;

use App\Helpers\ConstantsHelper;
use App\Helpers\ResponseHelper;
use App\Helpers\SecurityHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\Master\MasjidRequest;
use App\Services\Master\MasjidService;

/** Data masjid. Akun loginnya dikelola di PetugasMasjidController. */
class MasjidController extends Controller
{
    protected $viewFolder = ConstantsHelper::VIEW_USER_FOLDER . 'master.masjid.';
    protected $module = 'master';
    protected $prefix = 'masjid';
    protected $title = 'Masjid';

    public function __construct(private MasjidService $service)
    {
        parent::__construct();
    }

    public function index()
    {
        return view($this->viewFolder . 'index');
    }

    public function map()
    {
        return view($this->viewFolder . 'map', [
            'web' => ['title' => 'Peta Sebaran Masjid', 'page' => $this->prefix],
            'points' => $this->service->mapPoints(),
            'total' => $this->service->total(),
        ]);
    }

    public function show($id)
    {
        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_FIND, $this->service->formData(SecurityHelper::decodeOrFail($id)));
    }

    public function store(MasjidRequest $request)
    {
        $this->service->create($request->validated());

        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_ADD);
    }

    public function update(MasjidRequest $request, $id)
    {
        $this->service->update(SecurityHelper::decodeOrFail($id), $request->validated());

        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_EDIT);
    }

    public function destroy($id)
    {
        $this->service->delete(SecurityHelper::decodeOrFail($id));

        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_DELETE);
    }
}
