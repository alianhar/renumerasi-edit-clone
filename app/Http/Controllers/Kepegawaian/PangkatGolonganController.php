<?php

namespace App\Http\Controllers\Kepegawaian;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kepegawaian\SimpanPangkatGolonganRequest;
use App\Http\Requests\Master\HapusBanyakRequest;
use App\Models\PangkatGolongan;
use App\Services\Kepegawaian\MasterKepegawaianService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PangkatGolonganController extends Controller
{
    public function __construct(private readonly MasterKepegawaianService $service) {}

    public function index(): View
    {
        Gate::authorize('admin');

        return view('kepegawaian.pangkat-golongan.index', ['pageTitle' => 'Pangkat & Golongan']);
    }

    public function data(): JsonResponse
    {
        Gate::authorize('admin');

        $rows = $this->service->daftarPangkat()->map(fn (PangkatGolongan $p) => [
            'id' => $p->id,
            'kode' => $p->kode,
            'nama_pangkat' => $p->nama_pangkat,
            'jumlah_pegawai' => (int) $p->pegawai_count,
            'updated_at' => $p->updated_at?->toJSON(),
        ]);

        return $this->success('Data pangkat golongan dimuat.', $rows, meta: [
            'terpotong' => $rows->count() >= MasterKepegawaianService::BATAS_BARIS,
        ]);
    }

    public function store(SimpanPangkatGolonganRequest $request): JsonResponse
    {
        $item = $this->service->simpanPangkat($request->validated());

        return $this->success("Pangkat \"{$item->label()}\" berhasil ditambahkan.", ['id' => $item->id], 201);
    }

    public function update(SimpanPangkatGolonganRequest $request, PangkatGolongan $pangkatGolongan): JsonResponse
    {
        $item = $this->service->ubahPangkat($pangkatGolongan, $request->validated());

        return $this->success("Perubahan \"{$item->label()}\" berhasil disimpan.", ['id' => $item->id]);
    }

    public function hapusBanyak(HapusBanyakRequest $request): JsonResponse
    {
        Gate::authorize('admin');

        $jumlah = $this->service->hapusBanyakPangkat($request->validated('ids'));

        return $this->success("{$jumlah} pangkat berhasil dihapus.", ['jumlah' => $jumlah]);
    }

    public function destroy(PangkatGolongan $pangkatGolongan): JsonResponse
    {
        Gate::authorize('admin');

        $this->service->hapusPangkat($pangkatGolongan);

        return $this->success("Pangkat \"{$pangkatGolongan->label()}\" berhasil dihapus.");
    }
}
