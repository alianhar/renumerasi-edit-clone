<?php

namespace App\Http\Controllers\Remunerasi;

use App\Enums\AktorIki;
use App\Enums\StatusBkd;
use App\Http\Controllers\Controller;
use App\Http\Requests\Remunerasi\SimulasiRemunerasiRequest;
use App\Models\RubrikRemunerasi;
use App\Services\Remunerasi\RemunerasiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RemunerasiController extends Controller
{
    public function __construct(private readonly RemunerasiService $service) {}

    public function index(): View
    {
        return $this->simulatorView();
    }

    public function rubrik(): View
    {
        Gate::authorize('viewAny', RubrikRemunerasi::class);

        return view('remunerasi.rubrik', [
            'pageTitle' => 'Rubrik Remunerasi Dosen',
            'aktorList' => AktorIki::cases(),
            ...$this->service->informasiPeriode(),
        ]);
    }

    public function simulator(): View
    {
        return $this->simulatorView();
    }

    private function simulatorView(): View
    {
        Gate::authorize('viewAny', RubrikRemunerasi::class);

        return view('remunerasi.simulator', [
            'pageTitle' => 'Simulator Remunerasi',
            'aktorList' => AktorIki::cases(),
            'statusBkdList' => StatusBkd::cases(),
            ...$this->service->informasiPeriode(),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', RubrikRemunerasi::class);
        $aktor = AktorIki::tryFrom((string) $request->query('aktor', AktorIki::Dosen->value)) ?? AktorIki::Dosen;
        $daftar = $this->service->daftar($aktor);

        $rows = $daftar['rows'];

        return $this->success('Rubrik remunerasi dimuat.', $rows, meta: [
            'tahun' => $daftar['tahun'],
            'indeks_penyesuaian' => $daftar['indeks'],
            'terpotong' => $rows->count() >= RemunerasiService::BATAS_BARIS,
        ]);
    }

    public function struktur(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', RubrikRemunerasi::class);
        $aktor = AktorIki::tryFrom((string) $request->query('aktor', AktorIki::Dosen->value)) ?? AktorIki::Dosen;

        return $this->success('Struktur simulasi IKI dimuat.', [
            'aktor' => $aktor->value,
            'aktor_label' => $aktor->label(),
            'klaster' => $this->service->struktur($aktor),
        ]);
    }

    public function simulasi(SimulasiRemunerasiRequest $request): JsonResponse
    {
        $data = $request->validated();
        $hasil = $this->service->simulasi(
            AktorIki::from($data['aktor']),
            $data['tarif_id'],
            StatusBkd::from($data['status_bkd']),
            ['klaster' => $data['klaster'] ?? [], 'sub' => $data['sub'] ?? []],
            filter_var($data['syarat_200_terpenuhi'] ?? false, FILTER_VALIDATE_BOOLEAN),
        );

        return $this->success('Estimasi remunerasi berhasil dihitung. Hasil ini hanya simulasi.', $hasil);
    }

    public function perbandingan(Request $request): JsonResponse
    {
        Gate::authorize('viewComparison', RubrikRemunerasi::class);
        $daftar = $this->service->daftarPerbandingan((string) $request->user()->getKey());

        return $this->success('Daftar perbandingan simulasi dimuat.', $daftar['rows'], meta: [
            'terpotong' => $daftar['terpotong'],
        ]);
    }

    public function simpanPerbandingan(SimulasiRemunerasiRequest $request): JsonResponse
    {
        Gate::authorize('createComparison', RubrikRemunerasi::class);
        $data = $request->validated();
        $perbandingan = $this->service->simpanPerbandingan(
            (string) $request->user()->getKey(),
            $data['nama_skenario'] ?? null,
            AktorIki::from($data['aktor']),
            $data['tarif_id'],
            StatusBkd::from($data['status_bkd']),
            ['klaster' => $data['klaster'] ?? [], 'sub' => $data['sub'] ?? []],
            filter_var($data['syarat_200_terpenuhi'] ?? false, FILTER_VALIDATE_BOOLEAN),
        );

        return $this->success('Simulasi berhasil disimpan ke daftar perbandingan.', $perbandingan, 201);
    }

    public function hapusPerbandingan(string $id, Request $request): JsonResponse
    {
        Gate::authorize('deleteComparison', RubrikRemunerasi::class);
        $this->service->hapusPerbandingan($id, (string) $request->user()->getKey());

        return $this->success('Simulasi dihapus dari daftar perbandingan.');
    }
}
