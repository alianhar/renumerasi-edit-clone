<?php

namespace App\Models;

use Database\Factories\UnitKerjaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Unit kerja (mengikuti struktur simpra.mstunitkerja dengan konvensi Laravel).
 */
#[Table('unit_kerja')]
#[Fillable(['sub_komponen', 'nama_unit', 'nip', 'namapejabat', 'alamat', 'jabatan'])]
class UnitKerja extends Model
{
    /** @use HasFactory<UnitKerjaFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    /** Target & realisasi IKU milik unit ini. */
    public function ikuUnitKerja(): HasMany
    {
        return $this->hasMany(IkuUnitKerja::class);
    }

    /** IKU yang diverifikasi oleh unit ini. */
    public function ikuDiverifikasi(): BelongsToMany
    {
        return $this->belongsToMany(Iku::class, 'verifikator')
            ->using(Verifikator::class)
            ->withTimestamps();
    }
}
