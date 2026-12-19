<?php

namespace App\Models;

use Database\Factories\TahunAnggaranFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Table('tahun_anggaran')]
#[Fillable(['tahun', 'aktif', 'terkunci'])]
class TahunAnggaran extends Model
{
    /** @use HasFactory<TahunAnggaranFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'aktif' => 'boolean',
            'terkunci' => 'boolean',
        ];
    }

    /** @return HasMany<Iku, $this> */
    public function iku(): HasMany
    {
        return $this->hasMany(Iku::class);
    }
}
