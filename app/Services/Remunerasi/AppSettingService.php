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
    private const AUDIT_KOLOM = ['pir', 'p2_plafon_persen'];

    public function __construct(private readonly AuditLogger $audit) {}

    public function global(): AppSetting
    {
        return AppSetting::query()->where('setting_key', AppSetting::GLOBAL_KEY)->firstOrFail();
    }

    /** @param array{pir: string, p2_plafon_persen: string, updated_at: string} $data */
    public function ubah(AppSetting $setting, array $data): AppSetting
    {
        return DB::transaction(function () use ($setting, $data): AppSetting {
            $item = AppSetting::query()->whereKey($setting->getKey())->lockForUpdate()->firstOrFail();

            if (! $item->updated_at->equalTo(Carbon::parse($data['updated_at']))) {
                throw new ConflictHttpException('Pengaturan remunerasi sudah diubah pengguna lain. Muat ulang sebelum mencoba lagi.');
            }

            $sebelum = $item->only(self::AUDIT_KOLOM);
            $item->update([
                'pir' => $data['pir'],
                'p2_plafon_persen' => $data['p2_plafon_persen'],
            ]);
            $this->audit->catat(AksiAudit::Update, $item, $sebelum, $item->only(self::AUDIT_KOLOM));

            return $item;
        });
    }
}
