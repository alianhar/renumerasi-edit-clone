<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Table('jenis_kepegawaian')]
#[Fillable(['nama'])]
class JenisKepegawaian extends Model
{
    use HasUuids, SoftDeletes;

    public function pegawai(): HasMany
    {
        return $this->hasMany(ProfilePegawai::class);
    }
}
