<?php

namespace App\Http\Controllers\Kepegawaian;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kepegawaian\SimpanUnorRequest;
use App\Models\Unor;
use App\Services\Kepegawaian\MasterKepegawaianService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UnorController extends Controller
{
    public function __construct(private readonly MasterKepegawaianService $service) {}

    public function index(): View
    {
        Gate::authorize('admin');

        return view('kepegawaian.unor.index', [
            'pageTitle' => 'UNOR (Unit Organisasi)',
            'opsiParent' => Unor::query()->orderBy('level')->orderBy('kode')->get(['id', 'kode', 'nama', 'level']),
        ]);
    }

    public function data(): JsonResponse
    {
        Gate::authorize('admin');

        $rows = $this->service->daftarUnor()->map(fn (Unor $u) => [
            'id' => $u->id,
            'kode' => $u->kode,
            'nama' => $u->nama,
            'jenis_unor' => $u->jenis_unor,
            'level' => $u->level,
            'parent_id' => $u->parent_id ?? '',
            'parent_nama' => $u->parent ? $u->parent->kode.' — '.$u->parent->nama : '— (Akar)',
            'jumlah_pegawai' => (int) $u->pegawai_count,
            'updated_at' => $u->updated_at?->toJSON(),
        ]);

        return $this->success('Data UNOR dimuat.', $rows, meta: [
            'terpotong' => $rows->count() >= MasterKepegawaianService::BATAS_BARIS,
        ]);
    }

    public function tree(): JsonResponse
    {
        Gate::authorize('admin');

        return $this->success('Pohon UNOR dimuat.', $this->service->pohonUnor());
    }

    public function store(SimpanUnorRequest $request): JsonResponse
    {
        $item = $this->service->simpanUnor($request->validated());

        return $this->success("UNOR \"{$item->nama}\" berhasil ditambahkan.", ['id' => $item->id], 201);
    }

    public function update(SimpanUnorRequest $request, Unor $unor): JsonResponse
    {
        $item = $this->service->ubahUnor($unor, $request->validated());

        return $this->success("Perubahan UNOR \"{$item->nama}\" berhasil disimpan.", ['id' => $item->id]);
    }

    public function destroy(Unor $unor): JsonResponse
    {
        Gate::authorize('admin');

        $this->service->hapusUnor($unor);

        return $this->success("UNOR \"{$unor->nama}\" berhasil dihapus.");
    }
}
