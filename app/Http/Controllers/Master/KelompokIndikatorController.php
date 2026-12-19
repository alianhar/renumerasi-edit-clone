<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\HapusBanyakRequest;
use App\Http\Requests\Master\SimpanKelompokIndikatorRequest;
use App\Models\KelompokIndikator;
use App\Services\Master\KelompokIndikatorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class KelompokIndikatorController extends Controller
{
    public function __construct(private readonly KelompokIndikatorService $service) {}

    public function index(): View
    {
        Gate::authorize('viewAny', KelompokIndikator::class);

        return view('master.kelompok-indikator.index', ['pageTitle' => 'Kelompok Indikator']);
    }

    public function data(): JsonResponse
    {
        Gate::authorize('viewAny', KelompokIndikator::class);

        $rows = $this->service->daftar()->map(fn (KelompokIndikator $item) => [
            'id' => $item->id,
            'nama' => $item->nama,
            'updated_at' => $item->updated_at?->toJSON(),
        ]);

        return $this->success('Data kelompok indikator dimuat.', $rows, meta: [
            'terpotong' => $rows->count() >= KelompokIndikatorService::BATAS_BARIS,
        ]);
    }

    public function store(SimpanKelompokIndikatorRequest $request): JsonResponse
    {
        $item = $this->service->simpan($request->validated());

        return $this->success("Kelompok indikator \"{$item->nama}\" berhasil ditambahkan.", ['id' => $item->id], 201);
    }

    public function update(SimpanKelompokIndikatorRequest $request, KelompokIndikator $kelompokIndikator): JsonResponse
    {
        $item = $this->service->ubah($kelompokIndikator, $request->validated());

        return $this->success("Perubahan kelompok indikator \"{$item->nama}\" berhasil disimpan.", ['id' => $item->id]);
    }

    public function hapusBanyak(HapusBanyakRequest $request): JsonResponse
    {
        Gate::authorize('deleteAny', KelompokIndikator::class);

        $jumlah = $this->service->hapusBanyak($request->validated('ids'));

        return $this->success("{$jumlah} kelompok indikator berhasil dihapus.", ['jumlah' => $jumlah]);
    }

    public function destroy(KelompokIndikator $kelompokIndikator): JsonResponse
    {
        Gate::authorize('delete', $kelompokIndikator);

        $this->service->hapus($kelompokIndikator);

        return $this->success("Kelompok indikator \"{$kelompokIndikator->nama}\" berhasil dihapus.");
    }
}
