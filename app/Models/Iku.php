<?php

namespace App\Models;

use App\Enums\PeriodeWaktu;
use App\Enums\Polaritas;
use App\Enums\StatusIku;
use Database\Factories\IkuFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Indikator Kinerja Utama per tahun anggaran (satu baris per kode_iku per tahun).
 * Target/realisasi = level universitas; level unit kerja ada di IkuUnitKerja.
 */
#[Table('iku')]
#[Fillable([
    'tahun_anggaran_id', 'kelompok_indikator_id', 'sasaran_indikator_id', 'satuan_id',
    'kode_iku', 'indikator_sasaran_program', 'deskripsi_indikator_sasaran_program', 'formula_perhitungan',
    'polaritas', 'periode_waktu', 'status',
    'target', 'pembilang', 'deskripsi_pembilang', 'penyebut', 'deskripsi_penyebut', 'realisasi',
    'catatan', 'catatan_verifikasi',
])]
class Iku extends Model
{
    /** @use HasFactory<IkuFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    protected function casts(): array
    {
        return [
            'polaritas' => Polaritas::class,
            'periode_waktu' => PeriodeWaktu::class,
            'status' => StatusIku::class,
            'target' => 'decimal:4',
            'pembilang' => 'decimal:4',
            'penyebut' => 'decimal:4',
            'realisasi' => 'decimal:4',
        ];
    }

    public function tahunAnggaran(): BelongsTo
    {
        return $this->belongsTo(TahunAnggaran::class);
    }

    public function kelompokIndikator(): BelongsTo
    {
        return $this->belongsTo(KelompokIndikator::class);
    }

    public function sasaranIndikator(): BelongsTo
    {
        return $this->belongsTo(SasaranIndikator::class);
    }

    public function satuan(): BelongsTo
    {
        return $this->belongsTo(Satuan::class);
    }

    public function ikuUnitKerja(): HasMany
    {
        return $this->hasMany(IkuUnitKerja::class);
    }

    public function katalogKegiatan(): HasMany
    {
        return $this->hasMany(KatalogKegiatan::class);
    }

    public function dokumenBukti(): HasMany
    {
        return $this->hasMany(DokumenBukti::class);
    }

    /** Unit kerja verifikator IKU ini. */
    public function verifikator(): BelongsToMany
    {
        return $this->belongsToMany(UnitKerja::class, 'verifikator')
            ->using(Verifikator::class)
            ->withTimestamps();
    }

    public function sumberSistem(): BelongsToMany
    {
        return $this->belongsToMany(SumberSistem::class, 'iku_sumber_sistem')
            ->using(IkuSumberSistem::class)
            ->withTimestamps();
    }

    /** Jabatan PIC; level ada di pivot (level_pic 1/2/3). */
    public function jabatanPic(): BelongsToMany
    {
        return $this->belongsToMany(Jabatan::class, 'iku_jabatan')
            ->using(IkuJabatan::class)
            ->withPivot('level_pic')
            ->withTimestamps();
    }

    public function iki(): BelongsToMany
    {
        return $this->belongsToMany(Iki::class, 'iki_iku')
            ->using(IkiIku::class)
            ->withTimestamps();
    }
}
