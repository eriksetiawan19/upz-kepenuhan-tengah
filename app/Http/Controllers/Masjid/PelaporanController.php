<?php

namespace App\Http\Controllers\Masjid;

use App\Exceptions\AppException;
use App\Helpers\ConstantsHelper;
use App\Helpers\ResponseHelper;
use App\Helpers\SecurityHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Masjid\PelaporanRequest;
use App\Services\Masjid\PelaporanService;
use Illuminate\Http\Request;

/** Laporan zakat milik masjid yang login. */
class PelaporanController extends Controller
{
    private const MSG_TERKIRIM = 'Laporan sudah terkirim ke UPZ';

    protected $module = 'masjid';
    protected $prefix = 'pelaporan';
    protected $page = 'periode';
    protected $title = 'Pelaporan Zakat';

    public function __construct(private PelaporanService $service)
    {
        parent::__construct();
    }

    public function index(Request $request)
    {
        return view(ConstantsHelper::VIEW_MASJID_FOLDER . 'pelaporan.index', $this->service->pageData($request->string('periode')->toString()));
    }

    public function datatable(Request $request)
    {
        return $this->service->datatable($request);
    }

    public function create()
    {
        return $this->form();
    }

    public function edit($id)
    {
        return $this->form($id);
    }

    /** Halaman isian; bila tidak bisa diisi (periode ditutup, sudah diverifikasi, dll.) kembali ke daftar dengan alasannya. */
    private function form($id = null)
    {
        try {
            $data = $this->service->formData($id === null ? null : SecurityHelper::decodeOrFail($id));
        } catch (AppException $e) {
            return redirect()->route('masjid.pelaporan.index')->with('error', $e->getMessage());
        }

        return view('app.partials.pelaporan.form', $data + [
            'encodedId' => $id,
            'pengurus' => false,
            'web' => ['title' => $id === null ? 'Tambah Laporan' : 'Edit Laporan', 'page' => $this->page],
        ]);
    }

    public function detail($id)
    {
        $pelaporan = $this->service->detail(SecurityHelper::decodeOrFail($id));

        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_FIND, [
            'html' => view('app.partials.pelaporan.detail', ['pelaporan' => $pelaporan])->render(),
        ]);
    }

    public function store(PelaporanRequest $request)
    {
        $this->service->create($request->validated(), $request->boolean('kirim'));

        return ResponseHelper::successResponse($request->boolean('kirim') ? self::MSG_TERKIRIM : ConstantsHelper::MSG_SUCCESS_ADD);
    }

    public function update(PelaporanRequest $request, $id)
    {
        $this->service->update(SecurityHelper::decodeOrFail($id), $request->validated(), $request->boolean('kirim'));

        return ResponseHelper::successResponse($request->boolean('kirim') ? self::MSG_TERKIRIM : ConstantsHelper::MSG_SUCCESS_EDIT);
    }

    public function submit($id)
    {
        $this->service->submit(SecurityHelper::decodeOrFail($id));

        return ResponseHelper::successResponse(self::MSG_TERKIRIM);
    }

    public function destroy($id)
    {
        $this->service->delete(SecurityHelper::decodeOrFail($id));

        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_DELETE);
    }
}
