<?php

namespace App\Models;

use Database\Factories\SasaranIndikatorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Sasaran / Indikator Induk KONKIN. Kelompok indikator ada di IKU, bukan di sini.
 */
#[Table('sasaran_indikator')]
#[Fillable(['nama'])]
class SasaranIndikator extends Model
{
    /** @use HasFactory<SasaranIndikatorFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    /** @return HasMany<Iku, $this> */
    public function iku(): HasMany
    {
        return $this->hasMany(Iku::class);
    }
}
