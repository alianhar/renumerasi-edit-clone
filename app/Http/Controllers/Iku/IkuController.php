<?php

namespace App\Http\Controllers\Iku;

use App\Http\Controllers\Controller;
use App\Http\Requests\Iku\SalinIkuRequest;
use App\Http\Requests\Iku\SimpanIkuRequest;
use App\Models\Iku;
use App\Models\TahunAnggaran;
use App\Services\Iku\IkuService;
use App\Services\TahunAnggaranAktif;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Daftar IKU per tahun anggaran yang dipilih di header. Tambah/ubah memakai halaman form
 * (pengecualian DESIGN.md §3.1, disetujui); lihat detail memakai modal.
 */
class IkuController extends Controller
{
    public function __construct(
        private readonly IkuService $service,
        private readonly TahunAnggaranAktif $tahunAktif,
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', Iku::class);

        $tahun = $this->tahunTerpilih();

        return view('iku.daftar.index', [
            'pageTitle' => 'Daftar IKU',
            'tahun' => $tahun,
            'tahunLain' => $this->tahunAktif->daftar()->where('id', '!=', $tahun->getKey())->values(),
            'kelompok' => $this->service->kelompokUntukFilter(),
        ]);
    }

    public function data(): JsonResponse
    {
        Gate::authorize('viewAny', Iku::class);

        $tahun = $this->tahunTerpilih();
        $baris = $this->service->daftarBaris($tahun);

        return $this->success('Data IKU dimuat.', $baris, meta: [
            'terpotong' => count($baris) >= IkuService::BATAS_BARIS,
            'tahun' => $tahun->tahun,
            'tahun_terkunci' => $tahun->terkunci,
        ]);
    }

    public function show(Request $request, Iku $iku): JsonResponse
    {
        Gate::authorize('view', $iku);

        $detail = $request->boolean('ringkas')
            ? $this->service->detailRingkas($iku)
            : $this->service->detail($iku);

        return $this->success('Detail IKU dimuat.', $detail);
    }

    public function create(): View
    {
        Gate::authorize('create', Iku::class);

        return view('iku.daftar.form', [
            'pageTitle' => 'Tambah IKU',
            'iku' => null,
            'tahun' => $this->tahunTerpilih(),
            'opsi' => $this->service->opsiForm(),
            'nilai' => null,
        ]);
    }

    public function store(SimpanIkuRequest $request): JsonResponse
    {
        $iku = $this->service->simpan($this->tahunTerpilih(), $request->validated());
        $pesan = "IKU \"{$iku->kode_iku}\" berhasil ditambahkan.";
        session()->flash('status', $pesan);

        return $this->success($pesan, ['id' => $iku->id, 'redirect' => route('iku.daftar.index')], 201);
    }

    public function edit(Iku $iku): View
    {
        Gate::authorize('update', $iku);

        return view('iku.daftar.form', [
            'pageTitle' => 'Ubah IKU',
            'iku' => $iku->load('tahunAnggaran:id,tahun,terkunci'),
            'tahun' => $iku->tahunAnggaran,
            'opsi' => $this->service->opsiForm(),
            'nilai' => $this->service->relasiTersimpan($iku),
        ]);
    }

    public function update(SimpanIkuRequest $request, Iku $iku): JsonResponse
    {
        $iku = $this->service->ubah($iku, $request->validated());
        $pesan = "Perubahan IKU \"{$iku->kode_iku}\" berhasil disimpan.";
        session()->flash('status', $pesan);

        return $this->success($pesan, ['id' => $iku->id, 'redirect' => route('iku.daftar.index')]);
    }

    public function destroy(Iku $iku): JsonResponse
    {
        Gate::authorize('delete', $iku);

        $this->service->hapus($iku);

        return $this->success("IKU \"{$iku->kode_iku}\" berhasil dihapus.");
    }

    public function salin(SalinIkuRequest $request): JsonResponse
    {
        $tujuan = $this->tahunTerpilih();
        $sumber = TahunAnggaran::query()->findOrFail($request->validated('sumber_tahun_anggaran_id'));

        $hasil = $this->service->salin($sumber, $tujuan);

        $pesan = "{$hasil['disalin']} IKU disalin dari tahun {$sumber->tahun} ke tahun {$tujuan->tahun}.";
        if ($hasil['dilewati'] > 0) {
            $pesan .= " {$hasil['dilewati']} IKU dilewati karena kodenya sudah ada di tahun {$tujuan->tahun}.";
        }

        return $this->success($pesan, $hasil, 201);
    }

    private function tahunTerpilih(): TahunAnggaran
    {
        return $this->tahunAktif->terpilih()
            ?? abort(404, 'Belum ada tahun anggaran. Tambahkan dulu di Data Master › Tahun Anggaran.');
    }
}
