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

    /** Apakah kategori pegawai ini menggunakan pemecahan Sub IKI (A/B/C). */
    public function mendukungSub(): bool
    {
        return match ($this) {
            self::Dosen => true,
            self::Tendik => false,
        };
    }
}
