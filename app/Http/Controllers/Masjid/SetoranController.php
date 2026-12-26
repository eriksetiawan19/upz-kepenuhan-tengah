<?php

namespace App\Http\Controllers\Masjid;

use App\Exceptions\AppException;
use App\Helpers\ConstantsHelper;
use App\Helpers\ResponseHelper;
use App\Helpers\SecurityHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Masjid\SetoranRequest;
use App\Services\Masjid\SetoranService;
use Illuminate\Http\Request;

/** Setoran zakat milik masjid yang login. */
class SetoranController extends Controller
{
    protected $module = 'masjid';
    protected $prefix = 'setoran';
    protected $title = 'Setoran Zakat';

    public function __construct(private SetoranService $service)
    {
        parent::__construct();
    }

    public function index()
    {
        return view(ConstantsHelper::VIEW_MASJID_FOLDER . 'setoran.index', $this->service->pageData());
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
            return redirect()->route('masjid.setoran.index')->with('error', $e->getMessage());
        }

        return view('app.partials.setoran.form', $data + [
            'encodedId' => $id,
            'pengurus' => false,
            'web' => ['title' => $id === null ? 'Tambah Setoran' : 'Edit Setoran', 'page' => $this->prefix],
        ]);
    }

    public function detail($id)
    {
        $setoran = $this->service->detail(SecurityHelper::decodeOrFail($id));

        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_FIND, [
            'html' => view('app.partials.setoran.detail', ['setoran' => $setoran])->render(),
        ]);
    }

    public function store(SetoranRequest $request)
    {
        $this->service->create($request->validated());

        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_ADD);
    }

    public function update(SetoranRequest $request, $id)
    {
        $this->service->update(SecurityHelper::decodeOrFail($id), $request->validated());

        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_EDIT);
    }

    public function submit($id)
    {
        $this->service->submit(SecurityHelper::decodeOrFail($id));

        return ResponseHelper::successResponse('Setoran berhasil diajukan');
    }

    public function destroy($id)
    {
        $this->service->delete(SecurityHelper::decodeOrFail($id));

        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_DELETE);
    }
}
