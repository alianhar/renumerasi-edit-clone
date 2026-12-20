<?php

namespace App\Services\Remunerasi;

use App\Enums\AksiAudit;
use App\Models\AppSetting;
use App\Services\AuditLogger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class AppSettingService
{
    private const AUDIT_KOLOM = [
        'pir',
        'p2_plafon_persen',
        'bkd_min_total_sks',
        'bkd_max_total_sks',
        'bkd_min_pendidikan_sks',
        'bkd_min_penelitian_sks',
        'bkd_min_pkm_sks',
        'bkd_min_penunjang_sks',
        'bkd_dm_min_dik_lit_sks',
    ];

    public function __construct(private readonly AuditLogger $audit) {}

    public function global(): AppSetting
    {
        return AppSetting::query()->where('setting_key', AppSetting::GLOBAL_KEY)->firstOrFail();
    }

    /** @param array<string, string> $data */
    public function ubah(AppSetting $setting, array $data): AppSetting
    {
        return DB::transaction(function () use ($setting, $data): AppSetting {
            $item = AppSetting::query()->whereKey($setting->getKey())->lockForUpdate()->firstOrFail();

            if (! $item->updated_at->equalTo(Carbon::parse($data['updated_at']))) {
                throw new ConflictHttpException('Pengaturan remunerasi sudah diubah pengguna lain. Muat ulang sebelum mencoba lagi.');
            }

            $sebelum = $item->only(self::AUDIT_KOLOM);
            $item->update(collect(self::AUDIT_KOLOM)->mapWithKeys(
                fn (string $key): array => [$key => $data[$key]],
            )->all());
            $this->audit->catat(AksiAudit::Update, $item, $sebelum, $item->only(self::AUDIT_KOLOM));

            return $item;
        });
    }
}
