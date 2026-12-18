<?php

namespace App\Models;

use Database\Factories\IkuUnitKerjaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Target dan realisasi satu IKU (pada tahunnya) untuk satu unit kerja.
 */
#[Table('iku_unit_kerja')]
#[Fillable([
    'iku_id', 'unit_kerja_id', 'target', 'pembilang', 'penyebut', 'realisasi', 'catatan', 'catatan_verifikasi',
])]
class IkuUnitKerja extends Model
{
    /** @use HasFactory<IkuUnitKerjaFactory> */
    use HasFactory, HasUuids;

    protected function casts(): array
    {
        return [
            'target' => 'decimal:4',
            'pembilang' => 'decimal:4',
            'penyebut' => 'decimal:4',
            'realisasi' => 'decimal:4',
        ];
    }

    public function iku(): BelongsTo
    {
        return $this->belongsTo(Iku::class);
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class);
    }
}
