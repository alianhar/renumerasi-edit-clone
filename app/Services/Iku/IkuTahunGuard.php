<?php

namespace App\Services\Iku;

use App\Models\TahunAnggaran;
use Illuminate\Validation\ValidationException;

/**
 * Penegak "kunci periode": data IKU (definisi, realisasi, target unit, katalog) pada tahun anggaran
 * yang terkunci tidak boleh diubah. Panggil di DALAM transaksi setiap Service yang menulis data IKU.
 */
class IkuTahunGuard
{
    /**
     * @param  TahunAnggaran|string  $tahun  model atau id tahun anggaran
     *
     * @throws ValidationException
     */
    public function pastikanTerbuka(TahunAnggaran|string $tahun): void
    {
        $id = $tahun instanceof TahunAnggaran ? $tahun->getKey() : $tahun;

        // Dibaca ulang dari database agar status kunci yang baru diubah admin lain langsung berlaku.
        $baris = TahunAnggaran::query()->whereKey($id)->first(['id', 'tahun', 'terkunci']);

        if ($baris?->terkunci) {
            throw ValidationException::withMessages([
                'tahun_anggaran' => "Tahun anggaran {$baris->tahun} terkunci, jadi data IKU pada tahun ini tidak dapat diubah. "
                    .'Buka kunci periode di Data Master › Tahun Anggaran bila perubahan memang diperlukan.',
            ]);
        }
    }
}
