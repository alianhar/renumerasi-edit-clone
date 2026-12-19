<?php

namespace App\Http\Controllers\Pengguna;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pengguna\FilterRiwayatAktivitasRequest;
use App\Models\AuditLog;
use App\Services\Pengguna\RiwayatAktivitasService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Riwayat Aktivitas (read-only audit_log). Filter wajib rentang tanggal <= 90 hari.
 */
class RiwayatAktivitasController extends Controller
{
    public function __construct(private readonly RiwayatAktivitasService $service) {}

    public function index(): View
    {
        Gate::authorize('viewAny', AuditLog::class);

        return view('pengguna.aktivitas.index', [
            'pageTitle' => 'Riwayat Aktivitas',
            'opsi' => $this->service->opsiFilter(),
            'maksHari' => RiwayatAktivitasService::RENTANG_MAKS_HARI,
        ]);
    }

    public function data(FilterRiwayatAktivitasRequest $request): JsonResponse
    {
        $baris = $this->service->daftarBaris($request->validated());

        return $this->success('Data riwayat aktivitas dimuat.', $baris, meta: [
            'terpotong' => count($baris) >= RiwayatAktivitasService::BATAS_BARIS,
        ]);
    }

    public function show(AuditLog $auditLog): JsonResponse
    {
        Gate::authorize('view', $auditLog);

        return $this->success('Detail aktivitas dimuat.', $this->service->detail($auditLog));
    }
}
