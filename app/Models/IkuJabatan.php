<?php

namespace App\Models;

use App\Enums\LevelPic;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Pivot IKU <-> jabatan (PIC IKU) dengan level_pic. Kelas pivot khusus agar attach()/sync() mengisi UUID.
 */
#[Table('iku_jabatan')]
class IkuJabatan extends Pivot
{
    use HasUuids;

    protected function casts(): array
    {
        return [
            'level_pic' => LevelPic::class,
        ];
    }
}
