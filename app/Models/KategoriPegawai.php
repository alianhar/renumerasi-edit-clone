<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Table('kategori_pegawai')]
#[Fillable(['nama'])]
class KategoriPegawai extends Model
{
    use HasUuids, SoftDeletes;

    public function pegawai(): HasMany
    {
        return $this->hasMany(ProfilePegawai::class);
    }
}
