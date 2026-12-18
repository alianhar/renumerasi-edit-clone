<?php

namespace App\Http\Controllers\Iku;

use App\Http\Controllers\Controller;
use App\Http\Requests\Iku\SimpanIkuUnitKerjaRequest;
use App\Models\Iku;
use App\Models\IkuUnitKerja;
use App\Services\Iku\CapaianIku;
use App\Services\Iku\IkuUnitKerjaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Target & realisasi satu IKU per unit kerja: /iku/{iku}/unit.
 */
class IkuUnitKerjaController extends Controller
{
    public function __construct(
        private readonly IkuUnitKerjaService $service,
        private readonly CapaianIku $capaian,
    ) {}

    public function index(Iku $iku): View
    {
        Gate::authorize('viewAny', IkuUnitKerja::class);

        $iku->load(['tahunAnggaran:id,tahun,terkunci', 'satuan:id,nama_satuan']);

        return view('iku.unit.index', [
            'pageTitle' => 'Target per Unit Kerja',
            'iku' => $iku,
            'tahun' => $iku->tahunAnggaran,
            'unit' => $this->service->pilihanUnit(),
            'rumus' => $this->capaian->rumus($iku->polaritas),
        ]);
    }

    public function data(Iku $iku): JsonResponse
    {
        Gate::authorize('viewAny', IkuUnitKerja::class);

        $baris = $this->service->daftarBaris($iku);

        return $this->success('Data unit kerja dimuat.', $baris, meta: [
            'terpotong' => count($baris) >= IkuUnitKerjaService::BATAS_BARIS,
        ]);
    }

    public function store(SimpanIkuUnitKerjaRequest $request, Iku $iku): JsonResponse
    {
        $baris = $this->service->simpan($iku, $request->validated());

        return $this->success("Target unit kerja \"{$baris['nama_unit']}\" berhasil ditambahkan.", ['id' => $baris['id']], 201);
    }

    public function update(SimpanIkuUnitKerjaRequest $request, Iku $iku, IkuUnitKerja $ikuUnitKerja): JsonResponse
    {
        $baris = $this->service->ubah($iku, $this->milik($iku, $ikuUnitKerja), $request->validated());

        return $this->success("Perubahan untuk unit kerja \"{$baris['nama_unit']}\" berhasil disimpan.", ['id' => $baris['id']]);
    }

    public function destroy(Iku $iku, IkuUnitKerja $ikuUnitKerja): JsonResponse
    {
        Gate::authorize('delete', $ikuUnitKerja);

        $this->service->hapus($iku, $this->milik($iku, $ikuUnitKerja));

        return $this->success('Baris unit kerja berhasil dihapus dari IKU ini.');
    }

    /**
     * Pastikan baris benar-benar milik IKU di URL (cegah mengubah baris IKU lain lewat id yang ditebak).
     */
    private function milik(Iku $iku, IkuUnitKerja $baris): IkuUnitKerja
    {
        abort_unless($baris->iku_id === $iku->getKey(), 404);

        return $baris;
    }
}
