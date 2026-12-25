<?php

namespace App\Http\Controllers\User\Master;

use App\Helpers\ConstantsHelper;
use App\Helpers\ResponseHelper;
use App\Helpers\SecurityHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\Master\MosqueRequest;
use App\Services\Master\MosqueService;

/** Data masjid. Akun loginnya dikelola di MosqueStaffController. */
class MosqueController extends Controller
{
    protected $viewFolder = ConstantsHelper::VIEW_USER_FOLDER . 'master.mosque.';
    protected $module = 'master';
    protected $prefix = 'mosque';
    protected $title = 'app.Mosques';

    public function __construct(private MosqueService $service)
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
            'web' => ['title' => 'app.Mosque Map', 'page' => $this->prefix],
            'points' => $this->service->mapPoints(),
            'total' => $this->service->total(),
        ]);
    }

    public function show($id)
    {
        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_FIND, $this->service->formData(SecurityHelper::decodeOrFail($id)));
    }

    public function store(MosqueRequest $request)
    {
        $this->service->create($request->validated());

        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_ADD);
    }

    public function update(MosqueRequest $request, $id)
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
