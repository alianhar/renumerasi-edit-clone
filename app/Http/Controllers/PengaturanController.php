<?php

namespace App\Http\Controllers;

use App\Http\Requests\Pengaturan\SimpanPengaturanRequest;
use App\Services\PengaturanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pengaturan umum aplikasi (khusus admin): identitas, deskripsi singkat, dan logo.
 */
class PengaturanController extends Controller
{
    public function __construct(private readonly PengaturanService $service) {}

    public function index(): View
    {
        Gate::authorize('admin');

        return view('pengaturan.index', [
            'pageTitle' => 'Pengaturan Umum',
            'pengaturan' => $this->service->saatIni(),
        ]);
    }

    public function update(SimpanPengaturanRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $pengaturan = $this->service->perbarui(
            $validated,
            $request->file('logo'),
            $request->boolean('hapus_logo'),
        );

        $pesan = 'Pengaturan umum berhasil disimpan.';
        session()->flash('status', $pesan);

        return $this->success($pesan, $pengaturan);
    }

    public function logo(): StreamedResponse
    {
        $path = $this->service->saatIni()['logo_path'];
        abort_unless($path && Storage::disk('public')->exists($path), 404);

        return Storage::disk('public')->response($path, null, [
            'Cache-Control' => 'public, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
