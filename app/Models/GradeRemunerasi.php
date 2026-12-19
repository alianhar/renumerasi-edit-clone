<?php

namespace App\Models;

use Database\Factories\GradeRemunerasiFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Table('grade_remunerasi')]
#[Fillable(['nama', 'nilai_min', 'nilai_max'])]
class GradeRemunerasi extends Model
{
    /** @use HasFactory<GradeRemunerasiFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    protected function casts(): array
    {
        return [
            'nilai_min' => 'integer',
            'nilai_max' => 'integer',
        ];
    }

    public function rubrik(): HasMany
    {
        return $this->hasMany(RubrikRemunerasi::class);
    }

    public function jabatan(): HasMany
    {
        return $this->hasMany(Jabatan::class);
    }
}
