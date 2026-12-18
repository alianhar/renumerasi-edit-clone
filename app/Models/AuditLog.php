<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Jejak audit. Hanya ditambah; tidak diubah/dihapus dari aplikasi.
 * payload_diff wajib berisi kolom whitelist saja (lihat SECURITY.md).
 */
#[Table('audit_log')]
#[Fillable(['user_id', 'aksi', 'entitas_tabel', 'entitas_id', 'payload_diff', 'ip_address', 'user_agent'])]
class AuditLog extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'payload_diff' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
