<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

#[Table('app_setting')]
#[Fillable(['setting_key', 'pir', 'p2_plafon_persen'])]
class AppSetting extends Model
{
    use HasUuids;

    public const GLOBAL_KEY = 'global';

    protected function casts(): array
    {
        return [
            'pir' => 'decimal:4',
            'p2_plafon_persen' => 'decimal:2',
        ];
    }
}
