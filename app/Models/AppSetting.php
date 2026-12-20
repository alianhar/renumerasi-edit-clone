<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

#[Table('app_setting')]
#[Fillable([
    'setting_key', 'pir', 'p2_plafon_persen', 'bkd_min_total_sks', 'bkd_max_total_sks',
    'bkd_min_pendidikan_sks', 'bkd_min_penelitian_sks', 'bkd_min_pkm_sks',
    'bkd_min_penunjang_sks', 'bkd_dm_min_dik_lit_sks',
])]
class AppSetting extends Model
{
    use HasUuids;

    public const GLOBAL_KEY = 'global';

    protected function casts(): array
    {
        return [
            'pir' => 'decimal:4',
            'p2_plafon_persen' => 'decimal:2',
            'bkd_min_total_sks' => 'decimal:2',
            'bkd_max_total_sks' => 'decimal:2',
            'bkd_min_pendidikan_sks' => 'decimal:2',
            'bkd_min_penelitian_sks' => 'decimal:2',
            'bkd_min_pkm_sks' => 'decimal:2',
            'bkd_min_penunjang_sks' => 'decimal:2',
            'bkd_dm_min_dik_lit_sks' => 'decimal:2',
        ];
    }
}
