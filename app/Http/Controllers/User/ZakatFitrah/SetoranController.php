<?php

namespace App\Http\Controllers\User\ZakatFitrah;

use App\Exceptions\AppException;
use App\Helpers\ConstantsHelper;
use App\Helpers\ResponseHelper;
use App\Helpers\SecurityHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\ZakatFitrah\ReturnSetoranRequest;
use App\Http\Requests\User\ZakatFitrah\SetoranRequest;
use App\Models\Setoran;
use App\Services\ZakatFitrah\SetoranService;

/** Setoran zakat semua masjid: verifikasi, dan input atas nama masjid. */
class SetoranController extends Controller
{
    protected $module = 'zakat_fitrah';
    protected $prefix = 'setoran';
    protected $title = 'Setoran Masjid';

    public function __construct(private SetoranService $service)
    {
        parent::__construct();
    }

    public function index()
    {
        return view(ConstantsHelper::VIEW_USER_FOLDER . 'zakat-fitrah.setoran.index', $this->service->pageData());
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
            return redirect()->route('zakat_fitrah.setoran.index')->with('error', $e->getMessage());
        }

        return view('app.partials.setoran.form', $data + [
            'encodedId' => $id,
            'pengurus' => true,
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
        $data = $request->validated();
        // Yang diinput pengurus langsung diajukan, tinggal diverifikasi.
        $this->service->create((int) $data['masjid_id'], $data, Setoran::STATUS_SUBMITTED);

        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_ADD);
    }

    public function update(SetoranRequest $request, $id)
    {
        $this->service->update(SecurityHelper::decodeOrFail($id), $request->validated());

        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_EDIT);
    }

    public function verify($id)
    {
        $this->service->verify(SecurityHelper::decodeOrFail($id));

        return ResponseHelper::successResponse('Setoran berhasil diverifikasi');
    }

    public function return(ReturnSetoranRequest $request, $id)
    {
        $this->service->return(SecurityHelper::decodeOrFail($id), $request->validated()['catatan_verifikasi']);

        return ResponseHelper::successResponse('Setoran dikembalikan ke masjid');
    }

    public function destroy($id)
    {
        $this->service->delete(SecurityHelper::decodeOrFail($id));

        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_DELETE);
    }
}
