<?php

namespace App\Models;

use Database\Factories\KebijakanRemunerasiFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('kebijakan_remunerasi')]
#[Fillable(['tahun_anggaran_id', 'indeks_penyesuaian_p2', 'pir'])]
class KebijakanRemunerasi extends Model
{
    /** @use HasFactory<KebijakanRemunerasiFactory> */
    use HasFactory, HasUuids;

    protected function casts(): array
    {
        return [
            'indeks_penyesuaian_p2' => 'decimal:2',
            'pir' => 'decimal:4',
        ];
    }

    public function tahunAnggaran(): BelongsTo
    {
        return $this->belongsTo(TahunAnggaran::class);
    }

    public function rubrik(): HasMany
    {
        return $this->hasMany(RubrikRemunerasi::class);
    }
}
