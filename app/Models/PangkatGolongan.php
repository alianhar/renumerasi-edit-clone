<?php

namespace App\Models;

use Database\Factories\PangkatGolonganFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Table('pangkat_golongan')]
#[Fillable(['kode', 'nama_pangkat'])]
class PangkatGolongan extends Model
{
    /** @use HasFactory<PangkatGolonganFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    public function label(): string
    {
        return $this->nama_pangkat.' ('.$this->kode.')';
    }

    public function pegawai(): HasMany
    {
        return $this->hasMany(ProfilePegawai::class);
    }

    public function riwayatPangkat(): HasMany
    {
        return $this->hasMany(RiwayatPangkatGolongan::class);
    }
}
