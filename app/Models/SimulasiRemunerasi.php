<?php

namespace App\Models;

use Database\Factories\SimulasiRemunerasiFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Table('simulasi_remunerasi')]
#[Fillable([
    'user_id', 'tahun_anggaran_id', 'jabatan_id', 'rubrik_remunerasi_id', 'nama_skenario', 'aktor',
    'nama_jabatan', 'grade', 'isian_iki', 'hasil',
])]
class SimulasiRemunerasi extends Model
{
    /** @use HasFactory<SimulasiRemunerasiFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    protected function casts(): array
    {
        return [
            'isian_iki' => 'array',
            'hasil' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tahunAnggaran(): BelongsTo
    {
        return $this->belongsTo(TahunAnggaran::class);
    }

    public function rubrikRemunerasi(): BelongsTo
    {
        return $this->belongsTo(RubrikRemunerasi::class);
    }

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class);
    }
}
