<?php

namespace App\Services;

use App\Enums\AksiAudit;
use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Menulis audit_log. Panggil DI DALAM transaksi Service yang mengubah data.
 * $sebelum/$sesudah wajib hanya berisi kolom whitelist (mis. $model->only(self::AUDIT_KOLOM)),
 * jangan pernah password, token, atau $request->all().
 */
class AuditLogger
{
    public function __construct(private readonly Request $request) {}

    /**
     * @param  array<string, mixed>  $sebelum
     * @param  array<string, mixed>  $sesudah
     */
    public function catat(
        AksiAudit $aksi,
        ?Model $entitas = null,
        array $sebelum = [],
        array $sesudah = [],
        ?string $userId = null,
    ): AuditLog {
        return AuditLog::create([
            'user_id' => $userId ?? $this->request->user()?->getKey(),
            'aksi' => $aksi->value,
            'entitas_tabel' => $entitas?->getTable(),
            'entitas_id' => $entitas?->getKey(),
            'payload_diff' => $this->diff($sebelum, $sesudah),
        ]);
    }

    /**
     * Hanya kolom yang berubah.
     *
     * @param  array<string, mixed>  $sebelum
     * @param  array<string, mixed>  $sesudah
     * @return array<string, array<string, mixed>>|null
     */
    private function diff(array $sebelum, array $sesudah): ?array
    {
        $kunci = array_unique([...array_keys($sebelum), ...array_keys($sesudah)]);
        $berubah = array_values(array_filter(
            $kunci,
            fn (string $k) => ($sebelum[$k] ?? null) !== ($sesudah[$k] ?? null),
        ));

        if ($berubah === []) {
            return null;
        }

        return [
            'sebelum' => array_intersect_key($sebelum, array_flip($berubah)),
            'sesudah' => array_intersect_key($sesudah, array_flip($berubah)),
        ];
    }
}
