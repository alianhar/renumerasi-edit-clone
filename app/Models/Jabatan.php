<?php

namespace App\Models;

use Database\Factories\JabatanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Table('jabatan')]
#[Fillable(['kode_jabatan', 'nama_jabatan'])]
class Jabatan extends Model
{
    /** @use HasFactory<JabatanFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    /** IKU yang menjadikan jabatan ini PIC (level pada pivot). */
    public function iku(): BelongsToMany
    {
        return $this->belongsToMany(Iku::class, 'iku_jabatan')
            ->using(IkuJabatan::class)
            ->withPivot('level_pic')
            ->withTimestamps();
    }
}
