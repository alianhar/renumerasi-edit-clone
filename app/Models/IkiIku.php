<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Pemetaan kode IKU <-> IKI. Kelas pivot khusus agar attach()/sync() mengisi UUID.
 */
#[Table('iki_iku')]
class IkiIku extends Pivot
{
    use HasUuids;
}
