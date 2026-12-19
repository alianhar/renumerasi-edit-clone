<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\HapusBanyakRequest;
use App\Http\Requests\Master\SimpanSumberSistemRequest;
use App\Models\SumberSistem;
use App\Services\Master\SumberSistemService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SumberSistemController extends Controller
{
    public function __construct(private readonly SumberSistemService $service) {}

    public function index(): View
    {
        Gate::authorize('viewAny', SumberSistem::class);

        return view('master.sumber-sistem.index', ['pageTitle' => 'Sumber Sistem']);
    }

    public function data(): JsonResponse
    {
        Gate::authorize('viewAny', SumberSistem::class);

        $rows = $this->service->daftar()->map(fn (SumberSistem $s) => [
            'id' => $s->id,
            'nama' => $s->nama,
            'link' => $s->link,
            'updated_at' => $s->updated_at?->toJSON(),
        ]);

        return $this->success('Data sumber sistem dimuat.', $rows, meta: [
            'terpotong' => $rows->count() >= SumberSistemService::BATAS_BARIS,
        ]);
    }

    public function store(SimpanSumberSistemRequest $request): JsonResponse
    {
        $sumber = $this->service->simpan($request->validated());

        return $this->success("Sumber sistem \"{$sumber->nama}\" berhasil ditambahkan.", ['id' => $sumber->id], 201);
    }

    public function update(SimpanSumberSistemRequest $request, SumberSistem $sumberSistem): JsonResponse
    {
        $sumber = $this->service->ubah($sumberSistem, $request->validated());

        return $this->success("Perubahan sumber sistem \"{$sumber->nama}\" berhasil disimpan.", ['id' => $sumber->id]);
    }

    public function hapusBanyak(HapusBanyakRequest $request): JsonResponse
    {
        Gate::authorize('deleteAny', SumberSistem::class);

        $jumlah = $this->service->hapusBanyak($request->validated('ids'));

        return $this->success("{$jumlah} sumber sistem berhasil dihapus.", ['jumlah' => $jumlah]);
    }

    public function destroy(SumberSistem $sumberSistem): JsonResponse
    {
        Gate::authorize('delete', $sumberSistem);

        $this->service->hapus($sumberSistem);

        return $this->success("Sumber sistem \"{$sumberSistem->nama}\" berhasil dihapus.");
    }
}
