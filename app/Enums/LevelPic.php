<?php

namespace App\Enums;

enum LevelPic: int
{
    case Pic1 = 1;
    case Pic2 = 2;
    case Pic3 = 3;

    public function label(): string
    {
        return match ($this) {
            self::Pic1 => 'PIC 1 (Wakil Rektor)',
            self::Pic2 => 'PIC 2 (Pimpinan Unit/Dekan/Biro)',
            self::Pic3 => 'PIC 3 (Pelaksana Teknis)',
        };
    }
}
