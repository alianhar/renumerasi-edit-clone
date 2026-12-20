<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\HapusBanyakRequest;
use App\Http\Requests\Master\SimpanJabatanRequest;
use App\Models\Jabatan;
use App\Services\Master\JabatanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class JabatanController extends Controller
{
    public function __construct(private readonly JabatanService $service) {}

    public function index(): View
    {
        Gate::authorize('viewAny', Jabatan::class);

        return view('master.jabatan.index', [
            'pageTitle' => 'Jabatan',
            'daftarGrade' => $this->service->daftarGrade(),
        ]);
    }

    public function data(): JsonResponse
    {
        Gate::authorize('viewAny', Jabatan::class);

        $rows = $this->service->daftar()->map(fn (Jabatan $j) => [
            'id' => $j->id,
            'kode_jabatan' => $j->kode_jabatan,
            'nama_jabatan' => $j->nama_jabatan,
            'klasifikasi' => $j->klasifikasi,
            'grade_remunerasi_id' => $j->grade_remunerasi_id,
            'grade' => $j->gradeRemunerasi?->nama,
            'jv' => $j->jv,
            'updated_at' => $j->updated_at?->toJSON(),
        ]);

        return $this->success('Data jabatan dimuat.', $rows, meta: [
            'terpotong' => $rows->count() >= JabatanService::BATAS_BARIS,
        ]);
    }

    public function store(SimpanJabatanRequest $request): JsonResponse
    {
        $jabatan = $this->service->simpan($request->validated());

        return $this->success("Jabatan \"{$jabatan->nama_jabatan}\" berhasil ditambahkan.", ['id' => $jabatan->id], 201);
    }

    public function update(SimpanJabatanRequest $request, Jabatan $jabatan): JsonResponse
    {
        $jabatan = $this->service->ubah($jabatan, $request->validated());

        return $this->success("Perubahan jabatan \"{$jabatan->nama_jabatan}\" berhasil disimpan.", ['id' => $jabatan->id]);
    }

    public function hapusBanyak(HapusBanyakRequest $request): JsonResponse
    {
        Gate::authorize('deleteAny', Jabatan::class);

        $jumlah = $this->service->hapusBanyak($request->validated('ids'));

        return $this->success("{$jumlah} jabatan berhasil dihapus.", ['jumlah' => $jumlah]);
    }

    public function destroy(Jabatan $jabatan): JsonResponse
    {
        Gate::authorize('delete', $jabatan);

        $this->service->hapus($jabatan);

        return $this->success("Jabatan \"{$jabatan->nama_jabatan}\" berhasil dihapus.");
    }
}
