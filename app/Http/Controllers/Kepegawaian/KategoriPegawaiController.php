<?php

namespace App\Http\Controllers\Kepegawaian;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kepegawaian\SimpanKategoriPegawaiRequest;
use App\Models\KategoriPegawai;
use App\Services\Kepegawaian\MasterKepegawaianService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class KategoriPegawaiController extends Controller
{
    public function __construct(private readonly MasterKepegawaianService $service) {}

    public function index(): View
    {
        Gate::authorize('admin');

        return view('kepegawaian.referensi.index', [
            'pageTitle' => 'Kategori Pegawai',
            'deskripsi' => 'Daftar kategori pegawai (mis. Dosen, Tendik).',
            'labelEntitas' => 'Kategori Pegawai',
            'placeholderNama' => 'Contoh: Dosen, Tendik',
            'urlData' => route('kepegawaian.kategori.data'),
            'urlStore' => route('kepegawaian.kategori.store'),
            'urlItem' => route('kepegawaian.kategori.update', ['kategoriPegawai' => '__ID__']),
        ]);
    }

    public function data(): JsonResponse
    {
        Gate::authorize('admin');

        $rows = $this->service->daftarKategori()->map(fn (KategoriPegawai $k) => [
            'id' => $k->id,
            'nama' => $k->nama,
            'jumlah_pegawai' => (int) $k->pegawai_count,
            'updated_at' => $k->updated_at?->toJSON(),
        ]);

        return $this->success('Data kategori pegawai dimuat.', $rows);
    }

    public function store(SimpanKategoriPegawaiRequest $request): JsonResponse
    {
        $item = $this->service->simpanKategori($request->validated());

        return $this->success("Kategori pegawai \"{$item->nama}\" berhasil ditambahkan.", ['id' => $item->id], 201);
    }

    public function update(SimpanKategoriPegawaiRequest $request, KategoriPegawai $kategoriPegawai): JsonResponse
    {
        $item = $this->service->ubahKategori($kategoriPegawai, $request->validated());

        return $this->success("Perubahan \"{$item->nama}\" berhasil disimpan.", ['id' => $item->id]);
    }

    public function destroy(KategoriPegawai $kategoriPegawai): JsonResponse
    {
        Gate::authorize('admin');

        $this->service->hapusKategori($kategoriPegawai);

        return $this->success("Kategori pegawai \"{$kategoriPegawai->nama}\" berhasil dihapus.");
    }
}
