<?php

namespace App\Models;

use Database\Factories\SasaranIndikatorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Sasaran / Indikator Induk KONKIN yang berada di bawah satu Kelompok Indikator.
 */
#[Table('sasaran_indikator')]
#[Fillable(['kelompok_indikator_id', 'nama'])]
class SasaranIndikator extends Model
{
    /** @use HasFactory<SasaranIndikatorFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    /** @return BelongsTo<KelompokIndikator, $this> */
    public function kelompokIndikator(): BelongsTo
    {
        return $this->belongsTo(KelompokIndikator::class);
    }

    /** @return HasMany<Iku, $this> */
    public function iku(): HasMany
    {
        return $this->hasMany(Iku::class);
    }
}
