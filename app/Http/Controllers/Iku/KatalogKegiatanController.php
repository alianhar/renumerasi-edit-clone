<?php

namespace App\Http\Controllers\Iku;

use App\Http\Controllers\Controller;
use App\Http\Requests\Iku\SimpanKatalogKegiatanRequest;
use App\Models\KatalogKegiatan;
use App\Models\TahunAnggaran;
use App\Services\Iku\KatalogKegiatanService;
use App\Services\TahunAnggaranAktif;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Katalog kegiatan untuk IKU pada tahun anggaran yang dipilih di header.
 */
class KatalogKegiatanController extends Controller
{
    public function __construct(
        private readonly KatalogKegiatanService $service,
        private readonly TahunAnggaranAktif $tahunAktif,
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', KatalogKegiatan::class);

        $tahun = $this->tahunTerpilih();

        return view('iku.katalog.index', [
            'pageTitle' => 'Katalog Kegiatan',
            'tahun' => $tahun,
            'iku' => $this->service->pilihanIku($tahun),
        ]);
    }

    public function data(): JsonResponse
    {
        Gate::authorize('viewAny', KatalogKegiatan::class);

        $baris = $this->service->daftarBaris($this->tahunTerpilih());

        return $this->success('Data katalog kegiatan dimuat.', $baris, meta: [
            'terpotong' => count($baris) >= KatalogKegiatanService::BATAS_BARIS,
        ]);
    }

    public function store(SimpanKatalogKegiatanRequest $request): JsonResponse
    {
        $kegiatan = $this->service->simpan($request->validated());

        return $this->success("Kegiatan \"{$kegiatan->kode_kegiatan}\" berhasil ditambahkan.", [
            'id' => $kegiatan->id,
            'kode_kegiatan' => $kegiatan->kode_kegiatan,
        ], 201);
    }

    public function update(SimpanKatalogKegiatanRequest $request, KatalogKegiatan $katalogKegiatan): JsonResponse
    {
        $kegiatan = $this->service->ubah($katalogKegiatan, $request->validated());

        return $this->success("Perubahan kegiatan \"{$kegiatan->kode_kegiatan}\" berhasil disimpan.", ['id' => $kegiatan->id]);
    }

    public function destroy(KatalogKegiatan $katalogKegiatan): JsonResponse
    {
        Gate::authorize('delete', $katalogKegiatan);

        $this->service->hapus($katalogKegiatan);

        return $this->success("Kegiatan \"{$katalogKegiatan->kode_kegiatan}\" berhasil dihapus.");
    }

    private function tahunTerpilih(): TahunAnggaran
    {
        return $this->tahunAktif->terpilih()
            ?? abort(404, 'Belum ada tahun anggaran. Tambahkan dulu di Data Master › Tahun Anggaran.');
    }
}
