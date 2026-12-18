<?php

namespace App\Models;

use Database\Factories\DokumenBuktiFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('dokumen_bukti')]
#[Fillable(['iku_id', 'nama_dokumen'])]
class DokumenBukti extends Model
{
    /** @use HasFactory<DokumenBuktiFactory> */
    use HasFactory, HasUuids;

    public function iku(): BelongsTo
    {
        return $this->belongsTo(Iku::class);
    }
}
