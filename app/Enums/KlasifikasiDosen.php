<?php

namespace App\Enums;

enum KlasifikasiDosen: string
{
    case DosenMurni = 'dosen_murni';
    case DosenTugasTambahan = 'dosen_tugas_tambahan';

    public function label(): string
    {
        return match ($this) {
            self::DosenMurni => 'Dosen Murni (DM)',
            self::DosenTugasTambahan => 'Dosen Tugas Tambahan (DTT)',
        };
    }
}
