<?php

namespace App\Http\Controllers;

use App\Models\TahunAnggaran;
use App\Services\TahunAnggaranAktif;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TahunAnggaranController extends Controller
{
    public function __construct(private readonly TahunAnggaranAktif $tahunAktif) {}

    /**
     * Pilih tahun anggaran yang ditampilkan (pil tahun di header).
     */
    public function pilih(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tahun_anggaran_id' => ['required', 'uuid', 'exists:tahun_anggaran,id'],
        ]);

        $tahun = TahunAnggaran::query()->findOrFail($data['tahun_anggaran_id']);
        $this->tahunAktif->pilih($tahun);

        return back()->with('status', "Tahun anggaran {$tahun->tahun} ditampilkan.");
    }
}
