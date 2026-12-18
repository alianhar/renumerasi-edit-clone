<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Pivot IKU <-> unit kerja verifikator. Kelas pivot khusus agar attach()/sync() mengisi UUID.
 */
#[Table('verifikator')]
class Verifikator extends Pivot
{
    use HasUuids;
}
