<?php

namespace App\Models;

use Database\Factories\SumberSistemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Table('sumber_sistem')]
#[Fillable(['nama', 'link'])]
class SumberSistem extends Model
{
    /** @use HasFactory<SumberSistemFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    public function iku(): BelongsToMany
    {
        return $this->belongsToMany(Iku::class, 'iku_sumber_sistem')
            ->using(IkuSumberSistem::class)
            ->withTimestamps();
    }

    /** Sistem bukti IKI yang memakai sumber ini (IKI atau sub IKI). */
    public function ikiSistemBukti(): HasMany
    {
        return $this->hasMany(IkiSistemBukti::class);
    }
}
