<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Table('profile_pegawai')]
#[Fillable([
    'user_id', 'unor_id', 'jabatan_id', 'pangkat_golongan_id', 'jenis_kepegawaian_id',
    'kategori_pegawai_id', 'unit_kerja_id', 'atasan_id', 'nip', 'nama', 'instansi',
    'gelar_depan', 'gelar_belakang', 'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin',
    'tmt_cpns', 'tmt_pns',
])]
class ProfilePegawai extends Model
{
    use HasUuids, SoftDeletes;

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'tmt_cpns' => 'date',
            'tmt_pns' => 'date',
        ];
    }

    public function namaBergelar(): string
    {
        $bagian = trim(($this->gelar_depan ? $this->gelar_depan.' ' : '').$this->nama);

        return $this->gelar_belakang ? $bagian.', '.$this->gelar_belakang : $bagian;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function unor(): BelongsTo
    {
        return $this->belongsTo(Unor::class);
    }

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class);
    }

    public function pangkatGolongan(): BelongsTo
    {
        return $this->belongsTo(PangkatGolongan::class);
    }

    public function jenisKepegawaian(): BelongsTo
    {
        return $this->belongsTo(JenisKepegawaian::class);
    }

    public function kategoriPegawai(): BelongsTo
    {
        return $this->belongsTo(KategoriPegawai::class);
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class);
    }

    public function atasan(): BelongsTo
    {
        return $this->belongsTo(self::class, 'atasan_id');
    }

    public function bawahan(): HasMany
    {
        return $this->hasMany(self::class, 'atasan_id');
    }

    public function riwayatJabatan(): HasMany
    {
        return $this->hasMany(RiwayatJabatan::class)->orderByDesc('is_active')->orderByDesc('tmt_mulai');
    }

    public function riwayatPangkatGolongan(): HasMany
    {
        return $this->hasMany(RiwayatPangkatGolongan::class)->orderByDesc('is_active')->orderByDesc('tmt_mulai');
    }
}
