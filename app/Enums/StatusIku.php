<?php

namespace App\Enums;

/**
 * Status IKU: nonaktif dipakai saat IKU sudah tidak digunakan lagi (note.txt).
 */
enum StatusIku: string
{
    case Aktif = 'aktif';
    case Nonaktif = 'nonaktif';

    public function label(): string
    {
        return match ($this) {
            self::Aktif => 'Aktif',
            self::Nonaktif => 'Nonaktif',
        };
    }
}
