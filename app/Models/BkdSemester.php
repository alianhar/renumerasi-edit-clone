<?php

namespace App\Models;

use App\Enums\KlasifikasiDosen;
use App\Enums\StatusBkd;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('bkd_semester')]
#[Fillable([
    'profile_pegawai_id', 'tahun_anggaran_id', 'semester', 'klasifikasi_dosen',
    'sks_pendidikan', 'sks_penelitian', 'sks_pkm', 'sks_penunjang', 'total_sks',
    'status', 'ketentuan_snapshot',
])]
class BkdSemester extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return [
            'semester' => 'integer',
            'klasifikasi_dosen' => KlasifikasiDosen::class,
            'status' => StatusBkd::class,
            'sks_pendidikan' => 'decimal:2',
            'sks_penelitian' => 'decimal:2',
            'sks_pkm' => 'decimal:2',
            'sks_penunjang' => 'decimal:2',
            'total_sks' => 'decimal:2',
            'ketentuan_snapshot' => 'array',
        ];
    }

    public function profilePegawai(): BelongsTo
    {
        return $this->belongsTo(ProfilePegawai::class);
    }

    public function tahunAnggaran(): BelongsTo
    {
        return $this->belongsTo(TahunAnggaran::class);
    }
}
