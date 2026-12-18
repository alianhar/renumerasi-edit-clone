<?php

namespace App\Models;

use Database\Factories\SifatKomponenFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Table('sifat_komponen')]
#[Fillable(['nama_komponen'])]
class SifatKomponen extends Model
{
    /** @use HasFactory<SifatKomponenFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    /** @return HasMany<Iki, $this> */
    public function iki(): HasMany
    {
        return $this->hasMany(Iki::class);
    }

    /** @return HasMany<SubIki, $this> */
    public function subIki(): HasMany
    {
        return $this->hasMany(SubIki::class);
    }
}
