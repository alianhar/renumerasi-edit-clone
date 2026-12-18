<?php

namespace App\Enums;

enum PeriodeWaktu: string
{
    case Tahunan = 'tahunan';
    case Semester = 'semester';
    case Triwulan = 'triwulan';

    public function label(): string
    {
        return match ($this) {
            self::Tahunan => 'Tahunan',
            self::Semester => 'Semester',
            self::Triwulan => 'Triwulan',
        };
    }
}
