<?php

namespace App\Http\Controllers\Iku;

use App\Http\Controllers\Controller;
use App\Models\Iku;
use App\Services\Iku\IkuService;
use App\Services\TahunAnggaranAktif;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Halaman Target & Formula IKU: daftar IKU di kiri dan detail + kalkulator simulasi di kanan
 * untuk tahun anggaran yang dipilih di header.
 */
class IkuTargetFormulaController extends Controller
{
    public function __construct(
        private readonly IkuService $service,
        private readonly TahunAnggaranAktif $tahunAktif,
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', Iku::class);

        $tahun = $this->tahunAktif->terpilih()
            ?? abort(404, 'Belum ada tahun anggaran. Tambahkan dulu di Data Master › Tahun Anggaran.');

        return view('iku.target-formula.index', [
            'pageTitle' => 'Target & Formula IKU',
            'tahun' => $tahun,
            'daftar' => $this->service->daftarBaris($tahun),
        ]);
    }
}
