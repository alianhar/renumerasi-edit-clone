<?php

namespace App\Models;

use App\Enums\AktorIki;
use Database\Factories\IkiFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * IKI (klaster). bobot = bobot maksimal klaster, dalam persen.
 * Kolom kriteria/pengukuran dipakai bila klaster tidak dipecah menjadi sub IKI.
 */
#[Table('iki')]
#[Fillable([
    'kode', 'klaster', 'kriteria', 'bobot', 'aktor', 'sifat_komponen_id',
    'label_pengukuran_1', 'deskripsi_pengukuran_1', 'nilai_pengukuran_1_max', 'nilai_pengukuran_1_min', 'skor_pengukuran_1',
    'label_pengukuran_2', 'deskripsi_pengukuran_2', 'nilai_pengukuran_2_max', 'nilai_pengukuran_2_min', 'skor_pengukuran_2',
    'label_pengukuran_3', 'deskripsi_pengukuran_3', 'nilai_pengukuran_3_max', 'nilai_pengukuran_3_min', 'skor_pengukuran_3',
])]
class Iki extends Model
{
    /** @use HasFactory<IkiFactory> */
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

    /**
     * Muat kolom yang dipakai simulator beserta sub-komponen tanpa query per baris.
     *
     * @param  Builder<Iki>  $query
     * @return Builder<Iki>
     */
    public function scopeSkemaSimulasi(Builder $query, AktorIki $aktor): Builder
    {
        $kolom = [
            'id', 'aktor', 'kode', 'klaster', 'kriteria', 'bobot',
            'label_pengukuran_1', 'deskripsi_pengukuran_1', 'nilai_pengukuran_1_min', 'nilai_pengukuran_1_max', 'skor_pengukuran_1',
            'label_pengukuran_2', 'deskripsi_pengukuran_2', 'nilai_pengukuran_2_min', 'nilai_pengukuran_2_max', 'skor_pengukuran_2',
            'label_pengukuran_3', 'deskripsi_pengukuran_3', 'nilai_pengukuran_3_min', 'nilai_pengukuran_3_max', 'skor_pengukuran_3',
        ];

        return $query
            ->where('aktor', $aktor->value)
            ->select($kolom)
            ->with(['subIki' => fn ($sub) => $sub
                ->select(['id', 'iki_id', 'aktor', 'kode', 'klaster', 'kriteria', 'bobot', ...array_slice($kolom, 6)])
                ->orderBy('kode')])
            ->orderBy('kode');
    }

    public function sifatKomponen(): BelongsTo
    {
        return $this->belongsTo(SifatKomponen::class);
    }

    public function subIki(): HasMany
    {
        return $this->hasMany(SubIki::class);
    }

    /** Sistem bukti tingkat IKI (tidak termasuk milik sub IKI). */
    public function sistemBukti(): HasMany
    {
        return $this->hasMany(IkiSistemBukti::class)->whereNull('sub_iki_id');
    }

    public function iku(): BelongsToMany
    {
        return $this->belongsToMany(Iku::class, 'iki_iku')
            ->using(IkiIku::class)
            ->withTimestamps();
    }
}
