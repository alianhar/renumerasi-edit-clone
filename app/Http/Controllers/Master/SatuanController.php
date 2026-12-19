<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\HapusBanyakRequest;
use App\Http\Requests\Master\SimpanSatuanRequest;
use App\Models\Satuan;
use App\Services\Master\SatuanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * CONTOH RUJUKAN pola modul (ENGINEERING.md §2–4): controller tipis, otorisasi Policy,
 * validasi FormRequest, logika di Service, respons JSON seragam lewat success().
 */
class SatuanController extends Controller
{
    public function __construct(private readonly SatuanService $service) {}

    public function index(): View
    {
        Gate::authorize('viewAny', Satuan::class);

        return view('master.satuan.index', ['pageTitle' => 'Satuan']);
    }

    public function data(): JsonResponse
    {
        Gate::authorize('viewAny', Satuan::class);

        $rows = $this->service->daftar()->map(fn (Satuan $s) => [
            'id' => $s->id,
            'nama_satuan' => $s->nama_satuan,
            'keterangan' => $s->keterangan,
            'jumlah_iku' => $s->iku_count,
            'updated_at' => $s->updated_at?->toJSON(),
        ]);

        return $this->success('Data satuan dimuat.', $rows, meta: [
            'terpotong' => $rows->count() >= SatuanService::BATAS_BARIS,
        ]);
    }

    public function store(SimpanSatuanRequest $request): JsonResponse
    {
        $satuan = $this->service->simpan($request->validated());

        return $this->success("Satuan \"{$satuan->nama_satuan}\" berhasil ditambahkan.", ['id' => $satuan->id], 201);
    }

    public function update(SimpanSatuanRequest $request, Satuan $satuan): JsonResponse
    {
        $satuan = $this->service->ubah($satuan, $request->validated());

        return $this->success("Perubahan satuan \"{$satuan->nama_satuan}\" berhasil disimpan.", ['id' => $satuan->id]);
    }

    public function hapusBanyak(HapusBanyakRequest $request): JsonResponse
    {
        Gate::authorize('deleteAny', Satuan::class);

        $jumlah = $this->service->hapusBanyak($request->validated('ids'));

        return $this->success("{$jumlah} satuan berhasil dihapus.", ['jumlah' => $jumlah]);
    }

    public function destroy(Satuan $satuan): JsonResponse
    {
        Gate::authorize('delete', $satuan);

        $this->service->hapus($satuan);

        return $this->success("Satuan \"{$satuan->nama_satuan}\" berhasil dihapus.");
    }
}
