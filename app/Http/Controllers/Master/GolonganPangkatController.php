<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\SimpanGolonganPangkatRequest;
use App\Models\GolonganPangkat;
use App\Services\Master\GolonganPangkatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class GolonganPangkatController extends Controller
{
    public function __construct(private readonly GolonganPangkatService $service) {}

    public function index(): View
    {
        Gate::authorize('viewAny', GolonganPangkat::class);

        return view('master.golongan-pangkat.index', ['pageTitle' => 'Golongan Pangkat']);
    }

    public function data(): JsonResponse
    {
        Gate::authorize('viewAny', GolonganPangkat::class);
        $rows = $this->service->daftar()->map(fn (GolonganPangkat $item) => [
            'id' => $item->id,
            'kode_golongan' => $item->kode_golongan,
            'updated_at' => $item->updated_at?->toJSON(),
        ]);

        return $this->success('Data golongan pangkat dimuat.', $rows, meta: [
            'terpotong' => $rows->count() >= GolonganPangkatService::BATAS_BARIS,
        ]);
    }

    public function store(SimpanGolonganPangkatRequest $request): JsonResponse
    {
        $item = $this->service->simpan($request->validated());

        return $this->success("Golongan \"{$item->kode_golongan}\" berhasil ditambahkan.", ['id' => $item->id], 201);
    }

    public function update(SimpanGolonganPangkatRequest $request, GolonganPangkat $golonganPangkat): JsonResponse
    {
        $item = $this->service->ubah($golonganPangkat, $request->validated());

        return $this->success("Perubahan golongan \"{$item->kode_golongan}\" berhasil disimpan.", ['id' => $item->id]);
    }

    public function destroy(GolonganPangkat $golonganPangkat): JsonResponse
    {
        Gate::authorize('delete', $golonganPangkat);
        $this->service->hapus($golonganPangkat);

        return $this->success("Golongan \"{$golonganPangkat->kode_golongan}\" berhasil dihapus.");
    }
}
