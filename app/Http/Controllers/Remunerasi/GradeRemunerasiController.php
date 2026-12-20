<?php

namespace App\Http\Controllers\Remunerasi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\HapusBanyakRequest;
use App\Http\Requests\Remunerasi\SimpanGradeRemunerasiRequest;
use App\Models\GradeRemunerasi;
use App\Services\Remunerasi\GradeRemunerasiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class GradeRemunerasiController extends Controller
{
    public function __construct(private readonly GradeRemunerasiService $service) {}

    public function index(): View
    {
        Gate::authorize('viewAny', GradeRemunerasi::class);

        return view('remunerasi.grade.index', ['pageTitle' => 'Grade']);
    }

    public function data(): JsonResponse
    {
        Gate::authorize('viewAny', GradeRemunerasi::class);
        $rows = $this->service->daftar()->map(fn (GradeRemunerasi $grade) => [
            'id' => $grade->id,
            'nama' => $grade->nama,
            'jabatan_count' => $grade->jabatan_count,
            'updated_at' => $grade->updated_at?->toJSON(),
        ]);

        return $this->success('Data grade remunerasi dimuat.', $rows, meta: [
            'terpotong' => $rows->count() >= GradeRemunerasiService::BATAS_BARIS,
        ]);
    }

    public function store(SimpanGradeRemunerasiRequest $request): JsonResponse
    {
        $grade = $this->service->simpan($request->validated());

        return $this->success("Grade \"{$grade->nama}\" berhasil ditambahkan.", ['id' => $grade->id], 201);
    }

    public function update(SimpanGradeRemunerasiRequest $request, GradeRemunerasi $gradeRemunerasi): JsonResponse
    {
        $grade = $this->service->ubah($gradeRemunerasi, $request->validated());

        return $this->success("Perubahan grade \"{$grade->nama}\" berhasil disimpan.", ['id' => $grade->id]);
    }

    public function hapusBanyak(HapusBanyakRequest $request): JsonResponse
    {
        Gate::authorize('deleteAny', GradeRemunerasi::class);

        $jumlah = $this->service->hapusBanyak($request->validated('ids'));

        return $this->success("{$jumlah} grade berhasil dihapus.", ['jumlah' => $jumlah]);
    }

    public function destroy(GradeRemunerasi $gradeRemunerasi): JsonResponse
    {
        Gate::authorize('delete', $gradeRemunerasi);
        $this->service->hapus($gradeRemunerasi);

        return $this->success("Grade \"{$gradeRemunerasi->nama}\" berhasil dihapus.");
    }
}
