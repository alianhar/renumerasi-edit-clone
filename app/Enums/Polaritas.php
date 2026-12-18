<?php

namespace App\Enums;

/**
 * Arah capaian IKU: naik = semakin besar semakin baik, turun = semakin kecil semakin baik
 * (mis. masa tunggu lulusan, peringkat).
 */
enum Polaritas: string
{
    case Naik = 'naik';
    case Turun = 'turun';

    public function label(): string
    {
        return match ($this) {
            self::Naik => 'Semakin besar semakin baik',
            self::Turun => 'Semakin kecil semakin baik',
        };
    }
}
