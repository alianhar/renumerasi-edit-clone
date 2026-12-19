<?php

namespace App\Models;

use App\Enums\AktorIki;
use Database\Factories\SubIkiFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Sub IKI: komponen A/B dari satu klaster IKI. bobot dalam persen.
 */
#[Table('sub_iki')]
#[Fillable([
    'iki_id', 'kode', 'klaster', 'kriteria', 'bobot', 'aktor', 'sifat_komponen_id',
    'label_pengukuran_1', 'deskripsi_pengukuran_1', 'nilai_pengukuran_1_max', 'nilai_pengukuran_1_min', 'skor_pengukuran_1',
    'label_pengukuran_2', 'deskripsi_pengukuran_2', 'nilai_pengukuran_2_max', 'nilai_pengukuran_2_min', 'skor_pengukuran_2',
    'label_pengukuran_3', 'deskripsi_pengukuran_3', 'nilai_pengukuran_3_max', 'nilai_pengukuran_3_min', 'skor_pengukuran_3',
])]
class SubIki extends Model
{
    /** @use HasFactory<SubIkiFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    protected function casts(): array
    {
        return [
            'aktor' => AktorIki::class,
            'bobot' => 'decimal:2',
            'nilai_pengukuran_1_max' => 'decimal:4', 'nilai_pengukuran_1_min' => 'decimal:4', 'skor_pengukuran_1' => 'decimal:2',
            'nilai_pengukuran_2_max' => 'decimal:4', 'nilai_pengukuran_2_min' => 'decimal:4', 'skor_pengukuran_2' => 'decimal:2',
            'nilai_pengukuran_3_max' => 'decimal:4', 'nilai_pengukuran_3_min' => 'decimal:4', 'skor_pengukuran_3' => 'decimal:2',
        ];
    }

    public function iki(): BelongsTo
    {
        return $this->belongsTo(Iki::class);
    }

    public function sifatKomponen(): BelongsTo
    {
        return $this->belongsTo(SifatKomponen::class);
    }

    public function sistemBukti(): HasMany
    {
        return $this->hasMany(IkiSistemBukti::class);
    }
}
