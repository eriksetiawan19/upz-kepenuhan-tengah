<?php

namespace App\Http\Controllers\User\Pengguna;

use App\Helpers\ConstantsHelper;
use App\Helpers\ResponseHelper;
use App\Helpers\SecurityHelper;
use App\Http\Controllers\Controller;
use App\Services\Pengguna\LogAktivitasService;

class LogAktivitasController extends Controller
{
    protected $viewFolder = ConstantsHelper::VIEW_USER_FOLDER . 'pengguna.log-aktivitas.';
    protected $module = 'pengguna';
    protected $prefix = 'log_aktivitas';
    protected $title = 'Log Aktivitas';

    public function __construct(private LogAktivitasService $service)
    {
        parent::__construct();
    }

    public function index()
    {
        return view($this->viewFolder . 'index');
    }

    public function show($id)
    {
        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_FIND, $this->service->detail(SecurityHelper::decodeOrFail($id)));
    }
}
