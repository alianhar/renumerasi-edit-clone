<?php

namespace App\Http\Controllers\Kepegawaian;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kepegawaian\SimpanJenisKepegawaianRequest;
use App\Models\JenisKepegawaian;
use App\Services\Kepegawaian\MasterKepegawaianService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class JenisKepegawaianController extends Controller
{
    public function __construct(private readonly MasterKepegawaianService $service) {}

    public function index(): View
    {
        Gate::authorize('admin');

        return view('kepegawaian.referensi.index', [
            'pageTitle' => 'Jenis Kepegawaian',
            'deskripsi' => 'Daftar jenis kepegawaian ASN/Non-ASN (mis. PNS, P3K, Non-PNS).',
            'labelEntitas' => 'Jenis Kepegawaian',
            'placeholderNama' => 'Contoh: PNS, P3K, Non-PNS',
            'urlData' => route('kepegawaian.jenis.data'),
            'urlStore' => route('kepegawaian.jenis.store'),
            'urlItem' => route('kepegawaian.jenis.update', ['jenisKepegawaian' => '__ID__']),
        ]);
    }

    public function data(): JsonResponse
    {
        Gate::authorize('admin');

        $rows = $this->service->daftarJenis()->map(fn (JenisKepegawaian $j) => [
            'id' => $j->id,
            'nama' => $j->nama,
            'jumlah_pegawai' => (int) $j->pegawai_count,
            'updated_at' => $j->updated_at?->toJSON(),
        ]);

        return $this->success('Data jenis kepegawaian dimuat.', $rows);
    }

    public function store(SimpanJenisKepegawaianRequest $request): JsonResponse
    {
        $item = $this->service->simpanJenis($request->validated());

        return $this->success("Jenis kepegawaian \"{$item->nama}\" berhasil ditambahkan.", ['id' => $item->id], 201);
    }

    public function update(SimpanJenisKepegawaianRequest $request, JenisKepegawaian $jenisKepegawaian): JsonResponse
    {
        $item = $this->service->ubahJenis($jenisKepegawaian, $request->validated());

        return $this->success("Perubahan \"{$item->nama}\" berhasil disimpan.", ['id' => $item->id]);
    }

    public function destroy(JenisKepegawaian $jenisKepegawaian): JsonResponse
    {
        Gate::authorize('admin');

        $this->service->hapusJenis($jenisKepegawaian);

        return $this->success("Jenis kepegawaian \"{$jenisKepegawaian->nama}\" berhasil dihapus.");
    }
}
