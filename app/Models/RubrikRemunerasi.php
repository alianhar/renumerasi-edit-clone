<?php

namespace App\Models;

use Database\Factories\RubrikRemunerasiFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Table('rubrik_remunerasi')]
#[Fillable([
    'kebijakan_remunerasi_id', 'jabatan_remunerasi_id', 'grade_remunerasi_id', 'nilai_jv',
    'p2_maks_pengali', 'p2_200_min_skor', 'p2_200_syarat',
    'target_iki_3a', 'ketentuan_bkd',
])]
class RubrikRemunerasi extends Model
{
    /** @use HasFactory<RubrikRemunerasiFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    protected function casts(): array
    {
        return [
            'nilai_jv' => 'decimal:4',
            'p2_maks_pengali' => 'decimal:2',
            'p2_200_min_skor' => 'decimal:2',
        ];
    }

    public function kebijakan(): BelongsTo
    {
        return $this->belongsTo(KebijakanRemunerasi::class, 'kebijakan_remunerasi_id');
    }

    public function jabatanRemunerasi(): BelongsTo
    {
        return $this->belongsTo(JabatanRemunerasi::class);
    }

    public function gradeRemunerasi(): BelongsTo
    {
        return $this->belongsTo(GradeRemunerasi::class);
    }
}
