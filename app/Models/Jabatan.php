<?php

namespace App\Models;

use Database\Factories\JabatanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Table('jabatan')]
#[Fillable(['kode_jabatan', 'nama_jabatan', 'klasifikasi', 'grade_remunerasi_id', 'jv'])]
class Jabatan extends Model
{
    /** @use HasFactory<JabatanFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    protected function casts(): array
    {
        return ['jv' => 'decimal:4'];
    }

    public function gradeRemunerasi(): BelongsTo
    {
        return $this->belongsTo(GradeRemunerasi::class);
    }

    /** IKU yang menjadikan jabatan ini PIC (level pada pivot). */
    public function iku(): BelongsToMany
    {
        return $this->belongsToMany(Iku::class, 'iku_jabatan')
            ->using(IkuJabatan::class)
            ->withPivot('level_pic')
            ->withTimestamps();
    }
}
