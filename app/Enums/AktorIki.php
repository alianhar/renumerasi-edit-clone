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
}
