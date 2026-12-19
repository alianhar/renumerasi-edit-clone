<?php

namespace App\Http\Controllers\Iki;

use App\Http\Controllers\Controller;
use App\Http\Requests\Iki\SimpanSifatKomponenRequest;
use App\Models\SifatKomponen;
use App\Services\Iki\SifatKomponenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SifatKomponenController extends Controller
{
    public function __construct(private readonly SifatKomponenService $service) {}

    public function index(): View
    {
        Gate::authorize('viewAny', SifatKomponen::class);

        return view('iki.sifat-komponen.index', ['pageTitle' => 'Sifat Komponen']);
    }

    public function data(): JsonResponse
    {
        Gate::authorize('viewAny', SifatKomponen::class);

        $rows = $this->service->daftar()->map(fn (SifatKomponen $item) => [
            'id' => $item->id,
            'nama_komponen' => $item->nama_komponen,
            'jumlah_dipakai' => $item->iki_count + $item->sub_iki_count,
            'updated_at' => $item->updated_at?->toJSON(),
        ]);

        return $this->success('Data sifat komponen dimuat.', $rows, meta: [
            'terpotong' => $rows->count() >= SifatKomponenService::BATAS_BARIS,
        ]);
    }

    public function store(SimpanSifatKomponenRequest $request): JsonResponse
    {
        $item = $this->service->simpan($request->validated());

        return $this->success("Sifat komponen \"{$item->nama_komponen}\" berhasil ditambahkan.", ['id' => $item->id], 201);
    }

    public function update(SimpanSifatKomponenRequest $request, SifatKomponen $sifatKomponen): JsonResponse
    {
        $item = $this->service->ubah($sifatKomponen, $request->validated());

        return $this->success("Perubahan sifat komponen \"{$item->nama_komponen}\" berhasil disimpan.", ['id' => $item->id]);
    }

    public function destroy(SifatKomponen $sifatKomponen): JsonResponse
    {
        Gate::authorize('delete', $sifatKomponen);

        $this->service->hapus($sifatKomponen);

        return $this->success("Sifat komponen \"{$sifatKomponen->nama_komponen}\" berhasil dihapus.");
    }
}
