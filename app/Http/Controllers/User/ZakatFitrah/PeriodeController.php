<?php

namespace App\Http\Controllers\User\ZakatFitrah;

use App\Helpers\ConstantsHelper;
use App\Helpers\ResponseHelper;
use App\Helpers\SecurityHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\ZakatFitrah\PeriodeRequest;
use App\Services\ZakatFitrah\PeriodeService;

/** Periode zakat fitrah (per Ramadan). */
class PeriodeController extends Controller
{
    protected $viewFolder = ConstantsHelper::VIEW_USER_FOLDER . 'zakat-fitrah.periode.';
    protected $module = 'zakat_fitrah';
    protected $prefix = 'periode';
    protected $title = 'Periode Zakat Fitrah';

    public function __construct(private PeriodeService $service)
    {
        parent::__construct();
    }

    public function index()
    {
        return view($this->viewFolder . 'index', ['yearOptions' => $this->service->yearOptions(), 'daftarPeriode' => $this->service->cards()]);
    }

    /** Isian awal form tambah. */
    public function defaults()
    {
        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_FIND, $this->service->defaults());
    }

    public function show($id)
    {
        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_FIND, $this->service->formData(SecurityHelper::decodeOrFail($id)));
    }

    public function store(PeriodeRequest $request)
    {
        $this->service->create($request->validated());

        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_ADD);
    }

    public function update(PeriodeRequest $request, $id)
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
