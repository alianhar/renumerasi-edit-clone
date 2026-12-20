<?php

namespace App\Http\Controllers\Remunerasi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Remunerasi\SimpanBkdRequest;
use App\Models\BkdSemester;
use App\Services\Remunerasi\BkdService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BkdController extends Controller
{
    public function __construct(private readonly BkdService $service) {}

    public function index(): View
    {
        Gate::authorize('viewAny', BkdSemester::class);
        $informasi = $this->service->informasi();

        return view('remunerasi.bkd', [
            'pageTitle' => 'Ketentuan BKD',
            ...$informasi,
        ]);
    }

    public function data(): JsonResponse
    {
        Gate::authorize('viewAny', BkdSemester::class);
        $daftar = $this->service->daftar();

        return $this->success('Catatan BKD dimuat.', $daftar['rows'], meta: [
            'tahun' => $this->service->informasi()['tahun'],
            'terpotong' => $daftar['terpotong'],
        ]);
    }

    public function pegawai(): JsonResponse
    {
        Gate::authorize('viewAny', BkdSemester::class);
        $pegawai = $this->service->daftarDosen();

        return $this->success('Daftar dosen dimuat.', $pegawai, meta: [
            'terpotong' => $pegawai->count() >= BkdService::BATAS_BARIS,
        ]);
    }

    public function store(SimpanBkdRequest $request): JsonResponse
    {
        $record = $this->service->simpan(null, $request->validated());

        return $this->success('Catatan BKD berhasil disimpan.', ['id' => $record->id], 201);
    }

    public function update(SimpanBkdRequest $request, BkdSemester $bkdSemester): JsonResponse
    {
        $record = $this->service->simpan($bkdSemester, $request->validated());

        return $this->success('Catatan BKD berhasil diperbarui.', ['id' => $record->id]);
    }
}
