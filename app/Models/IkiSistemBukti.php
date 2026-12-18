<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Sistem bukti IKI: melekat ke IKI (sub_iki_id null) atau ke sub IKI tertentu.
 */
#[Table('iki_sistem_bukti')]
#[Fillable(['iki_id', 'sub_iki_id', 'sumber_sistem_id'])]
class IkiSistemBukti extends Model
{
    use HasUuids;

    public function iki(): BelongsTo
    {
        return $this->belongsTo(Iki::class);
    }

    public function subIki(): BelongsTo
    {
        return $this->belongsTo(SubIki::class);
    }

    public function sumberSistem(): BelongsTo
    {
        return $this->belongsTo(SumberSistem::class);
    }
}
