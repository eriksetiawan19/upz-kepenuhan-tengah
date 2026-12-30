<?php

namespace App\Http\Controllers\User\ZakatFitrah;

use App\Helpers\ConstantsHelper;
use App\Helpers\ResponseHelper;
use App\Helpers\SecurityHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\ZakatFitrah\AsnafRequest;
use App\Http\Requests\User\ZakatFitrah\MustahikRequest;
use App\Services\ZakatFitrah\PembagianService;
use Illuminate\Http\Request;

/** Pembagian zakat ke asnaf per periode. */
class PembagianController extends Controller
{
    protected $module = 'zakat_fitrah';
    protected $prefix = 'pembagian';
    protected $page = 'periode';
    protected $title = 'Pembagian Asnaf';

    public function __construct(private PembagianService $service)
    {
        parent::__construct();
    }

    public function index(Request $request)
    {
        return view(ConstantsHelper::VIEW_USER_FOLDER . 'zakat-fitrah.pembagian.index', $this->service->pageData($request->string('periode')->toString()));
    }

    public function updateAsnaf(AsnafRequest $request, $id)
    {
        $this->service->updateAsnaf(SecurityHelper::decodeOrFail($id), $request->validated()['asnaf']);

        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_SAVE);
    }

    public function updateMustahik(MustahikRequest $request, $id, $masjid)
    {
        $this->service->updateMustahik(SecurityHelper::decodeOrFail($id), SecurityHelper::decodeOrFail($masjid), $request->validated()['mustahik']);

        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_SAVE);
    }

    public function finalize($id)
    {
        $this->service->finalize(SecurityHelper::decodeOrFail($id));

        return ResponseHelper::successResponse('Pembagian berhasil ditetapkan');
    }

    public function unfinalize($id)
    {
        $this->service->unfinalize(SecurityHelper::decodeOrFail($id));

        return ResponseHelper::successResponse('Penetapan pembagian dibatalkan');
    }
}
