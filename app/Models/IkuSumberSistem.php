<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Pivot IKU <-> sumber sistem. Kelas pivot khusus agar attach()/sync() mengisi UUID.
 */
#[Table('iku_sumber_sistem')]
class IkuSumberSistem extends Pivot
{
    use HasUuids;
}
