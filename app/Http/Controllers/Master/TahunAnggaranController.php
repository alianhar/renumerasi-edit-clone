<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\HapusBanyakRequest;
use App\Http\Requests\Master\SimpanTahunAnggaranRequest;
use App\Models\TahunAnggaran;
use App\Services\Master\TahunAnggaranService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TahunAnggaranController extends Controller
{
    public function __construct(private readonly TahunAnggaranService $service) {}

    public function index(): View
    {
        Gate::authorize('viewAny', TahunAnggaran::class);

        return view('master.tahun-anggaran.index', ['pageTitle' => 'Tahun Anggaran']);
    }

    public function data(): JsonResponse
    {
        Gate::authorize('viewAny', TahunAnggaran::class);

        $rows = $this->service->daftar()->map(fn (TahunAnggaran $t) => [
            'id' => $t->id,
            'tahun' => $t->tahun,
            'aktif' => $t->aktif,
            'terkunci' => $t->terkunci,
            'updated_at' => $t->updated_at?->toJSON(),
        ]);

        return $this->success('Data tahun anggaran dimuat.', $rows, meta: [
            'terpotong' => $rows->count() >= TahunAnggaranService::BATAS_BARIS,
        ]);
    }

    public function store(SimpanTahunAnggaranRequest $request): JsonResponse
    {
        $tahun = $this->service->simpan($request->validated());

        return $this->success("Tahun anggaran {$tahun->tahun} berhasil ditambahkan.", ['id' => $tahun->id], 201);
    }

    public function update(SimpanTahunAnggaranRequest $request, TahunAnggaran $tahunAnggaran): JsonResponse
    {
        $tahun = $this->service->ubah($tahunAnggaran, $request->validated());

        return $this->success("Perubahan tahun anggaran {$tahun->tahun} berhasil disimpan.", ['id' => $tahun->id]);
    }

    public function hapusBanyak(HapusBanyakRequest $request): JsonResponse
    {
        Gate::authorize('deleteAny', TahunAnggaran::class);

        $jumlah = $this->service->hapusBanyak($request->validated('ids'));

        return $this->success("{$jumlah} tahun anggaran berhasil dihapus.", ['jumlah' => $jumlah]);
    }

    public function destroy(TahunAnggaran $tahunAnggaran): JsonResponse
    {
        Gate::authorize('delete', $tahunAnggaran);

        $this->service->hapus($tahunAnggaran);

        return $this->success("Tahun anggaran {$tahunAnggaran->tahun} berhasil dihapus.");
    }
}
