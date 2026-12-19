<?php

namespace App\Models;

use App\Enums\AktorIki;
use Database\Factories\JabatanRemunerasiFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Table('jabatan_remunerasi')]
#[Fillable(['aktor', 'nama_jabatan'])]
class JabatanRemunerasi extends Model
{
    /** @use HasFactory<JabatanRemunerasiFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    protected function casts(): array
    {
        return ['aktor' => AktorIki::class];
    }

    public function rubrik(): HasMany
    {
        return $this->hasMany(RubrikRemunerasi::class);
    }
}
