<?php

namespace App\Http\Controllers\User\ZakatFitrah;

use App\Exceptions\AppException;
use App\Helpers\ConstantsHelper;
use App\Helpers\ResponseHelper;
use App\Helpers\SecurityHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\ZakatFitrah\PelaporanRequest;
use App\Http\Requests\User\ZakatFitrah\ReturnPelaporanRequest;
use App\Models\Pelaporan;
use App\Services\ZakatFitrah\PelaporanService;
use Illuminate\Http\Request;

/** Laporan zakat semua masjid: verifikasi, dan input atas nama masjid. */
class PelaporanController extends Controller
{
    protected $module = 'zakat_fitrah';
    protected $prefix = 'pelaporan';
    protected $page = 'periode';
    protected $title = 'Pelaporan Zakat';

    public function __construct(private PelaporanService $service)
    {
        parent::__construct();
    }

    public function index(Request $request)
    {
        return view(ConstantsHelper::VIEW_USER_FOLDER . 'zakat-fitrah.pelaporan.index', $this->service->pageData($request->string('periode')->toString()));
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
            return redirect()->route('zakat_fitrah.pelaporan.index')->with('error', $e->getMessage());
        }

        return view('app.partials.pelaporan.form', $data + [
            'encodedId' => $id,
            'pengurus' => true,
            'web' => ['title' => $id === null ? 'Tambah Laporan' : 'Edit Laporan', 'page' => $this->page],
        ]);
    }

    public function detail($id)
    {
        $pelaporan = $this->service->detail(SecurityHelper::decodeOrFail($id));

        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_FIND, [
            'html' => view('app.partials.pelaporan.detail', ['pelaporan' => $pelaporan])->render(),
            // Tombol Terima & Kembalikan di jendela detail.
            'bisa_diperiksa' => $pelaporan->status === Pelaporan::STATUS_SUBMITTED && auth()->user()->can('pelaporan.verify'),
        ]);
    }

    public function store(PelaporanRequest $request)
    {
        $data = $request->validated();
        // Yang diinput pengurus langsung diajukan, tinggal diverifikasi.
        $this->service->create((int) $data['masjid_id'], $data, Pelaporan::STATUS_SUBMITTED);

        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_ADD);
    }

    public function update(PelaporanRequest $request, $id)
    {
        $this->service->update(SecurityHelper::decodeOrFail($id), $request->validated());

        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_EDIT);
    }

    public function verify($id)
    {
        $this->service->verify(SecurityHelper::decodeOrFail($id));

        return ResponseHelper::successResponse('Laporan sudah diterima');
    }

    public function return(ReturnPelaporanRequest $request, $id)
    {
        $this->service->return(SecurityHelper::decodeOrFail($id), $request->validated()['catatan_verifikasi']);

        return ResponseHelper::successResponse('Laporan dikembalikan ke masjid');
    }

    public function destroy($id)
    {
        $this->service->delete(SecurityHelper::decodeOrFail($id));

        return ResponseHelper::successResponse(ConstantsHelper::MSG_SUCCESS_DELETE);
    }
}
