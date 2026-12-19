<?php

namespace App\Enums;

/**
 * Kategori SDM pemilik skema IKI. Skema Dosen dan Tendik berbeda.
 */
enum AktorIki: string
{
    case Dosen = 'dosen';
    case Tendik = 'tendik';

    public function label(): string
    {
        return match ($this) {
            self::Dosen => 'Tenaga Pendidik (Dosen)',
            self::Tendik => 'Tenaga Kependidikan (Tendik)',
        };
    }

    /** Prefix kode klaster IKI dinamis per kategori pegawai. */
    public function prefixKode(): string
    {
        return match ($this) {
            self::Dosen => 'IKI-',
            self::Tendik => 'IKI-T',
        };
    }

    /** Format kode IKI untuk tampilan UI (Tendik: IKI-1 -> IKI-T1 tanpa mengubah nilai DB). */
    public function formatKode(string $kode): string
    {
        $teks = trim($kode);
        if ($this === self::Tendik && preg_match('/^IKI-(\d+.*)$/i', $teks, $m)) {
            return 'IKI-T'.$m[1];
        }

        return $teks;
    }

    /** Nama route halaman daftar IKI sesuai kategori pegawai. */
    public function routeIndex(): string
    {
        return match ($this) {
            self::Dosen => 'iki.dosen.index',
            self::Tendik => 'iki.tendik.index',
        };
    }

    /** Apakah kategori pegawai ini menggunakan pemecahan Sub IKI (A/B/C). */
    public function mendukungSub(): bool
    {
        return match ($this) {
            self::Dosen => true,
            self::Tendik => false,
        };
    }
}
