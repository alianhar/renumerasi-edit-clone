<?php

namespace App\Models;

use Database\Factories\KelompokIndikatorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Table('kelompok_indikator')]
#[Fillable(['nama'])]
class KelompokIndikator extends Model
{
    /** @use HasFactory<KelompokIndikatorFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    /** @return HasMany<Iku, $this> */
    public function iku(): HasMany
    {
        return $this->hasMany(Iku::class);
    }
}
