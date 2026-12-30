<?php

namespace App\Http\Controllers\Masjid;

use App\Helpers\ConstantsHelper;
use App\Helpers\ResponseHelper;
use App\Helpers\SecurityHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Masjid\MustahikRequest;
use App\Services\Masjid\PembagianService;
use Illuminate\Http\Request;

/** Jumlah penerima zakat dan hasil pembagian untuk masjid yang login. */
class PembagianController extends Controller
{
    protected $module = 'masjid';
    protected $prefix = 'pembagian';
    protected $page = 'periode';
    protected $title = 'Pembagian Zakat';

    public function __construct(private PembagianService $service)
    {
        parent::__construct();
    }

    public function index(Request $request)
    {
        return view(ConstantsHelper::VIEW_MASJID_FOLDER . 'pembagian.index', $this->service->pageData($request->string('periode')->toString()));
    }

    public function updateMustahik(MustahikRequest $request, $id)
    {
        $this->service->updateMustahik(SecurityHelper::decodeOrFail($id), $request->validated()['mustahik']);

        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_SAVE);
    }
}
