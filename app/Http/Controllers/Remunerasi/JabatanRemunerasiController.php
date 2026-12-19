<?php

namespace App\Http\Controllers\Remunerasi;

use App\Enums\AktorIki;
use App\Http\Controllers\Controller;
use App\Http\Requests\Remunerasi\SimpanJabatanRemunerasiRequest;
use App\Models\JabatanRemunerasi;
use App\Services\Remunerasi\JabatanRemunerasiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class JabatanRemunerasiController extends Controller
{
    public function __construct(private readonly JabatanRemunerasiService $service) {}

    public function index(): View
    {
        Gate::authorize('viewAny', JabatanRemunerasi::class);

        return view('remunerasi.jabatan.index', [
            'pageTitle' => 'Master Jabatan Remunerasi',
            'aktorList' => AktorIki::cases(),
        ]);
    }

    public function data(): JsonResponse
    {
        Gate::authorize('viewAny', JabatanRemunerasi::class);
        $rows = $this->service->daftar()->map(fn (JabatanRemunerasi $jabatan) => [
            'id' => $jabatan->id,
            'aktor' => $jabatan->aktor->value,
            'nama_jabatan' => $jabatan->nama_jabatan,
            'rubrik_count' => $jabatan->rubrik_count,
            'updated_at' => $jabatan->updated_at?->toJSON(),
        ]);

        return $this->success('Data jabatan remunerasi dimuat.', $rows, meta: [
            'terpotong' => $rows->count() >= JabatanRemunerasiService::BATAS_BARIS,
        ]);
    }

    public function store(SimpanJabatanRemunerasiRequest $request): JsonResponse
    {
        $jabatan = $this->service->simpan($request->validated());

        return $this->success("Jabatan \"{$jabatan->nama_jabatan}\" berhasil ditambahkan.", ['id' => $jabatan->id], 201);
    }

    public function update(SimpanJabatanRemunerasiRequest $request, JabatanRemunerasi $jabatanRemunerasi): JsonResponse
    {
        $jabatan = $this->service->ubah($jabatanRemunerasi, $request->validated());

        return $this->success("Perubahan jabatan \"{$jabatan->nama_jabatan}\" berhasil disimpan.", ['id' => $jabatan->id]);
    }

    public function destroy(JabatanRemunerasi $jabatanRemunerasi): JsonResponse
    {
        Gate::authorize('delete', $jabatanRemunerasi);
        $this->service->hapus($jabatanRemunerasi);

        return $this->success("Jabatan \"{$jabatanRemunerasi->nama_jabatan}\" berhasil dihapus.");
    }
}
