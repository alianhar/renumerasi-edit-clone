<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Table('riwayat_jabatan')]
#[Fillable(['profile_pegawai_id', 'jabatan_id', 'tmt_mulai', 'tmt_selesai', 'is_active'])]
class RiwayatJabatan extends Model
{
    use HasUuids, SoftDeletes;

    protected function casts(): array
    {
        return [
            'tmt_mulai' => 'date',
            'tmt_selesai' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(ProfilePegawai::class, 'profile_pegawai_id');
    }

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class);
    }
}
