<?php

namespace App\Models;

use Database\Factories\GolonganPangkatFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Table('golongan_pangkat')]
#[Fillable(['kode_golongan'])]
class GolonganPangkat extends Model
{
    /** @use HasFactory<GolonganPangkatFactory> */
    use HasFactory, HasUuids, SoftDeletes;
}
