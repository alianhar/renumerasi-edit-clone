<?php

namespace App\Services\Iku;

use App\Enums\AksiAudit;
use App\Models\Iku;
use App\Services\AuditLogger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Realisasi IKU level universitas (satu nilai per tahun, ditimpa saat diperbarui; riwayat ada di audit log)
 * dan kalkulator simulasi capaian. Capaian dihitung HANYA oleh CapaianIku (satu sumber kebenaran).
 */
class IkuRealisasiService
{
    /** Kolom yang boleh masuk audit_log. */
    private const AUDIT_KOLOM = ['realisasi', 'catatan'];

    public function __construct(
        private readonly AuditLogger $audit,
        private readonly IkuTahunGuard $guard,
        private readonly CapaianIku $capaian,
    ) {}

    /**
     * Simulasi capaian: tidak menyimpan apa pun dan boleh dipakai di tahun terkunci.
     * $target kosong = pakai target IKU; isi = skenario "bagaimana jika target diubah".
     *
     * @return array<string, mixed>
     */
    public function simulasi(Iku $iku, string|float|int|null $realisasi, string|float|int|null $target = null): array
    {
        $dipakai = $target === null || $target === '' ? $iku->target : $target;

        return [
            'realisasi' => $realisasi,
            'target' => $dipakai,
            'target_dari_skenario' => $target !== null && $target !== '',
            'capaian' => $this->capaian->hitung($iku->polaritas, $dipakai, $realisasi),
            'rumus' => $this->capaian->rumus($iku->polaritas),
            'catatan_rumus' => $this->capaian->catatanRumus($iku->formula_perhitungan),
        ];
    }

    /**
     * @param  array{realisasi?: string|float|int|null, catatan?: ?string, updated_at: string}  $data
     * @return array<string, mixed>
     */
    public function simpan(Iku $iku, array $data): array
    {
        $iku = DB::transaction(function () use ($iku, $data): Iku {
            $iku = Iku::query()->whereKey($iku->getKey())->lockForUpdate()->firstOrFail();

            $this->guard->pastikanTerbuka($iku->tahun_anggaran_id);

            if (! $iku->updated_at->equalTo(Carbon::parse($data['updated_at']))) {
                throw new ConflictHttpException('Data IKU ini sudah diubah pengguna lain. Muat ulang halaman, lalu isi realisasi kembali.');
            }

            $sebelum = $iku->only(self::AUDIT_KOLOM);
            $realisasi = $data['realisasi'] ?? null;
            $iku->update([
                'realisasi' => $realisasi === '' ? null : $realisasi,
                'catatan' => $data['catatan'] ?? null,
            ]);
            $this->audit->catat(AksiAudit::Update, $iku, $sebelum, $iku->refresh()->only(self::AUDIT_KOLOM));

            return $iku;
        });

        return [
            'id' => $iku->id,
            'realisasi' => $iku->realisasi,
            'capaian' => $this->capaian->hitung($iku->polaritas, $iku->target, $iku->realisasi),
            'updated_at' => $iku->updated_at?->toJSON(),
        ];
    }
}
