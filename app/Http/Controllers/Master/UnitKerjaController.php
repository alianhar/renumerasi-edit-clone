<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\HapusBanyakRequest;
use App\Http\Requests\Master\SimpanUnitKerjaRequest;
use App\Models\UnitKerja;
use App\Services\Master\UnitKerjaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UnitKerjaController extends Controller
{
    public function __construct(private readonly UnitKerjaService $service) {}

    public function index(): View
    {
        Gate::authorize('viewAny', UnitKerja::class);

        return view('master.unit-kerja.index', ['pageTitle' => 'Unit Kerja']);
    }

    public function data(): JsonResponse
    {
        Gate::authorize('viewAny', UnitKerja::class);

        $rows = $this->service->daftar()->map(fn (UnitKerja $u) => [
            'id' => $u->id,
            'sub_komponen' => $u->sub_komponen,
            'nama_unit' => $u->nama_unit,
            'nip' => $u->nip,
            'namapejabat' => $u->namapejabat,
            'alamat' => $u->alamat,
            'jabatan' => $u->jabatan,
            'updated_at' => $u->updated_at?->toJSON(),
        ]);

        return $this->success('Data unit kerja dimuat.', $rows, meta: [
            'terpotong' => $rows->count() >= UnitKerjaService::BATAS_BARIS,
        ]);
    }

    public function store(SimpanUnitKerjaRequest $request): JsonResponse
    {
        $unit = $this->service->simpan($request->validated());

        return $this->success("Unit kerja \"{$unit->nama_unit}\" berhasil ditambahkan.", ['id' => $unit->id], 201);
    }

    public function update(SimpanUnitKerjaRequest $request, UnitKerja $unitKerja): JsonResponse
    {
        $unit = $this->service->ubah($unitKerja, $request->validated());

        return $this->success("Perubahan unit kerja \"{$unit->nama_unit}\" berhasil disimpan.", ['id' => $unit->id]);
    }

    public function hapusBanyak(HapusBanyakRequest $request): JsonResponse
    {
        Gate::authorize('deleteAny', UnitKerja::class);

        $jumlah = $this->service->hapusBanyak($request->validated('ids'));

        return $this->success("{$jumlah} unit kerja berhasil dihapus.", ['jumlah' => $jumlah]);
    }

    public function destroy(UnitKerja $unitKerja): JsonResponse
    {
        Gate::authorize('delete', $unitKerja);

        $this->service->hapus($unitKerja);

        return $this->success("Unit kerja \"{$unitKerja->nama_unit}\" berhasil dihapus.");
    }
}
