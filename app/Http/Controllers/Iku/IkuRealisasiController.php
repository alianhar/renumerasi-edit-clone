<?php

namespace App\Http\Controllers\Iku;

use App\Http\Controllers\Controller;
use App\Http\Requests\Iku\SimpanRealisasiRequest;
use App\Http\Requests\Iku\SimulasiRequest;
use App\Models\Iku;
use App\Services\Iku\IkuRealisasiService;
use Illuminate\Http\JsonResponse;

/**
 * Kalkulator simulasi (tanpa simpan) dan input realisasi IKU level universitas.
 */
class IkuRealisasiController extends Controller
{
    public function __construct(private readonly IkuRealisasiService $service) {}

    public function simulasi(SimulasiRequest $request, Iku $iku): JsonResponse
    {
        $hasil = $this->service->simulasi($iku, $request->validated('realisasi'), $request->validated('target'));

        return $this->success('Capaian dihitung. Angka ini hanya simulasi dan tidak disimpan.', $hasil);
    }

    public function simpan(SimpanRealisasiRequest $request, Iku $iku): JsonResponse
    {
        $hasil = $this->service->simpan($iku, $request->validated());

        return $this->success("Realisasi IKU \"{$iku->kode_iku}\" berhasil disimpan.", $hasil);
    }
}
