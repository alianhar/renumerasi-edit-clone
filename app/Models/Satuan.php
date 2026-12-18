<?php

namespace App\Models;

use Database\Factories\SatuanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Table('satuan')]
#[Fillable(['nama_satuan', 'keterangan'])]
class Satuan extends Model
{
    /** @use HasFactory<SatuanFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    /** @return HasMany<Iku, $this> */
    public function iku(): HasMany
    {
        return $this->hasMany(Iku::class);
    }
}
