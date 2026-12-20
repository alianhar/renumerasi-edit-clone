<?php

namespace App\Enums;

enum StatusBkd: string
{
    case Memenuhi = 'memenuhi';
    case TidakMemenuhi = 'tidak_memenuhi';
    case BelumDiketahui = 'belum_diketahui';
    case TidakBerlaku = 'tidak_berlaku';

    public function label(): string
    {
        return match ($this) {
            self::Memenuhi => 'Memenuhi (M)',
            self::TidakMemenuhi => 'Tidak Memenuhi (TM)',
            self::BelumDiketahui => 'Belum diketahui',
            self::TidakBerlaku => 'Tidak berlaku',
        };
    }
}
