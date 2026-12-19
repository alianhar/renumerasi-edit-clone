<?php

namespace App\Http\Controllers\Iki;

use App\Http\Controllers\Controller;
use App\Http\Requests\Iki\SimpanSubIkiRequest;
use App\Models\Iki;
use App\Models\SubIki;
use App\Services\Iki\SubIkiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Sub IKI (komponen A/B) di bawah satu klaster IKI induk: /iki/{iki}/sub.
 */
class SubIkiController extends Controller
{
    public function __construct(private readonly SubIkiService $service) {}

    public function index(Iki $iki): View
    {
        Gate::authorize('viewAny', SubIki::class);
        abort_unless((bool) $iki->aktor?->mendukungSub(), 404, 'Kategori pegawai ini tidak menggunakan Sub IKI.');

        return view('iki.sub.index', [
            'pageTitle' => 'Sub IKI — '.$iki->kode,
            'iki' => $iki,
            'opsi' => $this->service->opsiModal(),
            'kodeBerikutnya' => $this->service->kodeBerikutnya($iki),
        ]);
    }

    public function data(Iki $iki): JsonResponse
    {
        Gate::authorize('viewAny', SubIki::class);
        abort_unless((bool) $iki->aktor?->mendukungSub(), 404, 'Kategori pegawai ini tidak menggunakan Sub IKI.');

        $baris = $this->service->daftarBaris($iki);
        $totalBobot = round(array_sum(array_map(fn (array $b) => (float) $b['bobot'], $baris)), 2);

        return $this->success('Data Sub IKI dimuat.', $baris, meta: [
            'terpotong' => count($baris) >= SubIkiService::BATAS_BARIS,
            'total_bobot' => $totalBobot,
            'plafon_klaster' => round((float) $iki->bobot, 2),
            'kode_berikutnya' => $this->service->kodeBerikutnya($iki),
        ]);
    }

    public function store(SimpanSubIkiRequest $request, Iki $iki): JsonResponse
    {
        $sub = $this->service->simpan($iki, $request->validated());

        return $this->success("Sub IKI \"{$sub->kode}\" berhasil ditambahkan.", ['id' => $sub->id], 201);
    }

    public function update(SimpanSubIkiRequest $request, Iki $iki, SubIki $subIki): JsonResponse
    {
        $sub = $this->service->ubah($iki, $this->milik($iki, $subIki), $request->validated());

        return $this->success("Perubahan Sub IKI \"{$sub->kode}\" berhasil disimpan.", ['id' => $sub->id]);
    }

    public function destroy(Iki $iki, SubIki $subIki): JsonResponse
    {
        Gate::authorize('delete', $subIki);

        $sub = $this->milik($iki, $subIki);
        $this->service->hapus($sub);

        return $this->success("Sub IKI \"{$sub->kode}\" berhasil dihapus.");
    }

    private function milik(Iki $iki, SubIki $sub): SubIki
    {
        abort_unless($sub->iki_id === $iki->getKey(), 404);

        return $sub;
    }
}
