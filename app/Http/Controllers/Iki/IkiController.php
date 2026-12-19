<?php

namespace App\Http\Controllers\Iki;

use App\Enums\AktorIki;
use App\Http\Controllers\Controller;
use App\Http\Requests\Iki\SimpanIkiRequest;
use App\Http\Requests\Iki\SimulasiIkiRequest;
use App\Models\Iki;
use App\Services\Iki\IkiService;
use App\Services\Iki\SubIkiService;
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
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Iki::class);

        $aktor = AktorIki::tryFrom((string) $request->query('aktor', AktorIki::Dosen->value)) ?? AktorIki::Dosen;
        $tampilan = $this->service->daftarTampilan($aktor);

        return view('iki.daftar.index', [
            'pageTitle' => 'Daftar IKI',
            'aktorAktif' => $aktor,
            'aktorList' => AktorIki::cases(),
            'stats' => $tampilan['stats'],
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

    public function create(): View
    {
        Gate::authorize('create', Iki::class);

        return view('iki.daftar.form', [
            'pageTitle' => 'Tambah IKI',
            'iki' => null,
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
                'redirect' => route('iki.index', ['aktor' => $induk->aktor->value]),
            ], 201);
        }

        $iki = $this->service->simpan($data);
        $pesan = "IKI \"{$iki->kode}\" berhasil ditambahkan.";
        session()->flash('status', $pesan);

        return $this->success($pesan, [
            'id' => $iki->id,
            'redirect' => route('iki.index', ['aktor' => $iki->aktor->value]),
        ], 201);
    }

    public function edit(Iki $iki): View
    {
        Gate::authorize('update', $iki);

        return view('iki.daftar.form', [
            'pageTitle' => 'Ubah IKI',
            'iki' => $iki,
            'opsi' => $this->service->opsiForm(),
            'nilai' => $this->service->relasiTersimpan($iki),
        ]);
    }

    public function update(SimpanIkiRequest $request, Iki $iki): JsonResponse
    {
        $iki = $this->service->ubah($iki, $request->validated());
        $pesan = "Perubahan IKI \"{$iki->kode}\" berhasil disimpan.";
        session()->flash('status', $pesan);

        return $this->success($pesan, ['id' => $iki->id, 'redirect' => route('iki.index')]);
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
