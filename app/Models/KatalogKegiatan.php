<?php

namespace App\Models;

use Database\Factories\KatalogKegiatanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Table('katalog_kegiatan')]
#[Fillable(['iku_id', 'kode_kegiatan', 'nama_kegiatan', 'output'])]
class KatalogKegiatan extends Model
{
    /** @use HasFactory<KatalogKegiatanFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    public function iku(): BelongsTo
    {
        return $this->belongsTo(Iku::class);
    }
}
