<?php

namespace App\Services;

use App\Models\TahunAnggaran;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Tahun anggaran yang sedang dipilih pengguna (disimpan di session).
 * Default: baris tahun_anggaran dengan aktif = true. Modul memakai ini untuk memfilter data per tahun.
 */
class TahunAnggaranAktif
{
    public const SESSION_KEY = 'tahun_anggaran_id';

    private const CACHE_KEY = 'tahun_anggaran.daftar';

    /**
     * @return Collection<int, TahunAnggaran>
     */
    public function daftar(): Collection
    {
        // Cache hanya boleh berisi array/skalar: Laravel 13 tidak meng-unserialize objek dari cache
        // (config/cache.php serializable_classes = false). Model dibentuk ulang dengan hydrate() tanpa query.
        $rows = Cache::remember(
            self::CACHE_KEY,
            3600,
            fn () => TahunAnggaran::query()
                ->orderBy('tahun')
                ->get(['id', 'tahun', 'aktif', 'terkunci'])
                ->map(fn (TahunAnggaran $t) => $t->getAttributes())
                ->all(),
        );

        return TahunAnggaran::hydrate($rows);
    }

    public function terpilih(): ?TahunAnggaran
    {
        $daftar = $this->daftar();

        return $daftar->firstWhere('id', session(self::SESSION_KEY))
            ?? $daftar->firstWhere('aktif', true)
            ?? $daftar->last();
    }

    public function pilih(TahunAnggaran $tahun): void
    {
        session([self::SESSION_KEY => $tahun->getKey()]);
    }

    /** Panggil setelah data tahun_anggaran diubah. */
    public static function lupakanCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
