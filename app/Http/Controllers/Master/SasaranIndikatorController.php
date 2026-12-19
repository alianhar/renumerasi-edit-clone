<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\HapusBanyakRequest;
use App\Http\Requests\Master\SimpanSasaranIndikatorRequest;
use App\Models\SasaranIndikator;
use App\Services\Master\SasaranIndikatorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SasaranIndikatorController extends Controller
{
    public function __construct(private readonly SasaranIndikatorService $service) {}

    public function index(): View
    {
        Gate::authorize('viewAny', SasaranIndikator::class);

        return view('master.sasaran-indikator.index', [
            'pageTitle' => 'Sasaran Indikator',
            'kelompok' => $this->service->kelompokUntukOpsi(),
        ]);
    }

    public function data(): JsonResponse
    {
        Gate::authorize('viewAny', SasaranIndikator::class);

        $rows = $this->service->daftar()->map(fn (SasaranIndikator $item) => [
            'id' => $item->id,
            'kelompok_indikator_id' => $item->kelompok_indikator_id,
            'kelompok_nama' => $item->kelompokIndikator?->nama,
            'nama' => $item->nama,
            'updated_at' => $item->updated_at?->toJSON(),
        ]);

        return $this->success('Data sasaran indikator dimuat.', $rows, meta: [
            'terpotong' => $rows->count() >= SasaranIndikatorService::BATAS_BARIS,
        ]);
    }

    public function store(SimpanSasaranIndikatorRequest $request): JsonResponse
    {
        $item = $this->service->simpan($request->validated());

        return $this->success("Sasaran indikator \"{$item->nama}\" berhasil ditambahkan.", ['id' => $item->id], 201);
    }

    public function update(SimpanSasaranIndikatorRequest $request, SasaranIndikator $sasaranIndikator): JsonResponse
    {
        $item = $this->service->ubah($sasaranIndikator, $request->validated());

        return $this->success("Perubahan sasaran indikator \"{$item->nama}\" berhasil disimpan.", ['id' => $item->id]);
    }

    public function hapusBanyak(HapusBanyakRequest $request): JsonResponse
    {
        Gate::authorize('deleteAny', SasaranIndikator::class);

        $jumlah = $this->service->hapusBanyak($request->validated('ids'));

        return $this->success("{$jumlah} sasaran indikator berhasil dihapus.", ['jumlah' => $jumlah]);
    }

    public function destroy(SasaranIndikator $sasaranIndikator): JsonResponse
    {
        Gate::authorize('delete', $sasaranIndikator);

        $this->service->hapus($sasaranIndikator);

        return $this->success("Sasaran indikator \"{$sasaranIndikator->nama}\" berhasil dihapus.");
    }
}
