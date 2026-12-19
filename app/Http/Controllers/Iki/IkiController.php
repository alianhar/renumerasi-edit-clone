<?php

namespace App\Http\Controllers\Iki;

use App\Enums\AktorIki;
use App\Http\Controllers\Controller;
use App\Http\Requests\Iki\SimpanIkiRequest;
use App\Http\Requests\Iki\SimulasiIkiRequest;
use App\Models\Iki;
use App\Services\Iki\IkiService;
use App\Services\Iki\SubIkiService;
use App\Services\TahunAnggaranAktif;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Daftar IKI (Dosen & Tendik), halaman form tambah/ubah, detail modal, dan kalkulator simulasi skor IKI.
 */
class IkiController extends Controller
{
    public function __construct(
        private readonly IkiService $service,
        private readonly SubIkiService $subService,
        private readonly TahunAnggaranAktif $tahunAktif,
    ) {}

    public function index(Request $request): View
    {
        $aktor = AktorIki::tryFrom((string) $request->query('aktor', AktorIki::Dosen->value)) ?? AktorIki::Dosen;

        return $this->tampilkanDaftar($aktor);
    }

    public function dosen(): View
    {
        return $this->tampilkanDaftar(AktorIki::Dosen);
    }

    public function tendik(): View
    {
        return $this->tampilkanDaftar(AktorIki::Tendik);
    }

    private function tampilkanDaftar(AktorIki $aktor): View
    {
        Gate::authorize('viewAny', Iki::class);

        $tampilan = $this->service->daftarTampilan($aktor);

        return view('iki.daftar.index', [
            'pageTitle' => $aktor === AktorIki::Dosen ? 'IKI Dosen' : 'IKI Tendik',
            'aktorAktif' => $aktor,
            'aktorList' => AktorIki::cases(),
            'stats' => $tampilan['stats'],
            'tahunAktif' => $this->tahunAktif->terpilih()?->tahun,
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Iki::class);

        $aktor = AktorIki::tryFrom((string) $request->query('aktor', AktorIki::Dosen->value)) ?? AktorIki::Dosen;
        $tampilan = $this->service->daftarTampilan($aktor);

        return $this->success('Data IKI dimuat.', $tampilan['rows'], meta: [
            'terpotong' => count($tampilan['rows']) >= IkiService::BATAS_BARIS,
            'stats' => $tampilan['stats'],
        ]);
    }

    public function show(Iki $iki): JsonResponse
    {
        Gate::authorize('view', $iki);

        return $this->success('Detail IKI dimuat.', $this->service->detail($iki));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Iki::class);

        $aktorBawaan = AktorIki::tryFrom((string) $request->query('aktor', AktorIki::Dosen->value)) ?? AktorIki::Dosen;

        return view('iki.daftar.form', [
            'pageTitle' => 'Tambah IKI',
            'iki' => null,
            'aktorBawaan' => $aktorBawaan,
            'opsi' => $this->service->opsiForm(),
            'nilai' => null,
        ]);
    }

    public function store(SimpanIkiRequest $request): JsonResponse
    {
        $data = $request->validated();

        if (! empty($data['parent_iki_id'])) {
            $induk = Iki::query()->findOrFail($data['parent_iki_id']);
            $sub = $this->subService->simpan($induk, $data);
            $pesan = "Sub IKI \"{$sub->kode}\" berhasil ditambahkan di bawah klaster {$induk->kode}.";
            session()->flash('status', $pesan);

            return $this->success($pesan, [
                'id' => $sub->id,
                'redirect' => route($induk->aktor->routeIndex()),
            ], 201);
        }

        $iki = $this->service->simpan($data);
        $kodeTampil = $iki->aktor->formatKode((string) $iki->kode);
        $pesan = "IKI \"{$kodeTampil}\" berhasil ditambahkan.";
        session()->flash('status', $pesan);

        return $this->success($pesan, [
            'id' => $iki->id,
            'redirect' => route($iki->aktor->routeIndex()),
        ], 201);
    }

    public function edit(Iki $iki): View
    {
        Gate::authorize('update', $iki);

        return view('iki.daftar.form', [
            'pageTitle' => 'Ubah IKI',
            'iki' => $iki,
            'aktorBawaan' => $iki->aktor ?? AktorIki::Dosen,
            'opsi' => $this->service->opsiForm(),
            'nilai' => $this->service->relasiTersimpan($iki),
        ]);
    }

    public function update(SimpanIkiRequest $request, Iki $iki): JsonResponse
    {
        $iki = $this->service->ubah($iki, $request->validated());
        $kodeTampil = $iki->aktor->formatKode((string) $iki->kode);
        $pesan = "Perubahan IKI \"{$kodeTampil}\" berhasil disimpan.";
        session()->flash('status', $pesan);

        return $this->success($pesan, ['id' => $iki->id, 'redirect' => route($iki->aktor->routeIndex())]);
    }

    public function destroy(Iki $iki): JsonResponse
    {
        Gate::authorize('delete', $iki);

        $this->service->hapus($iki);

        return $this->success("IKI \"{$iki->kode}\" berhasil dihapus.");
    }

    public function strukturSimulasi(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Iki::class);

        $aktor = AktorIki::tryFrom((string) $request->query('aktor', AktorIki::Dosen->value)) ?? AktorIki::Dosen;

        return $this->success('Struktur simulasi IKI dimuat.', [
            'aktor' => $aktor->value,
            'aktor_label' => $aktor->label(),
            'klaster' => $this->service->strukturSimulasi($aktor),
        ]);
    }

    public function simulasi(SimulasiIkiRequest $request): JsonResponse
    {
        $data = $request->validated();
        $aktor = AktorIki::from($data['aktor']);
        $hasil = $this->service->simulasi($aktor, [
            'klaster' => $data['klaster'] ?? [],
            'sub' => $data['sub'] ?? [],
        ]);

        return $this->success('Skor simulasi IKI berhasil dihitung. Angka ini hanya simulasi dan tidak disimpan.', $hasil);
    }
}
