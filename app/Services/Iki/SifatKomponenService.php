<?php

namespace App\Services\Iki;

use App\Enums\AksiAudit;
use App\Models\SifatKomponen;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Logika bisnis Sifat Komponen IKI (Wajib Dasar, Wajib, Opsional, Pilihan Strategis, dsb.).
 */
class SifatKomponenService
{
    public const BATAS_BARIS = 2000;

    private const AUDIT_KOLOM = ['nama_komponen'];

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @return Collection<int, SifatKomponen>
     */
    public function daftar(): Collection
    {
        return SifatKomponen::query()
            ->select(['id', 'nama_komponen', 'updated_at'])
            ->withCount(['iki', 'subIki'])
            ->orderBy('nama_komponen')
            ->limit(self::BATAS_BARIS)
            ->get();
    }

    /**
     * @param  array{nama_komponen: string}  $data
     */
    public function simpan(array $data): SifatKomponen
    {
        return DB::transaction(function () use ($data): SifatKomponen {
            $item = SifatKomponen::create(['nama_komponen' => $data['nama_komponen']]);
            $this->audit->catat(AksiAudit::Create, $item, sesudah: $item->only(self::AUDIT_KOLOM));

            return $item;
        });
    }

    /**
     * @param  array{nama_komponen: string, updated_at: string}  $data
     */
    public function ubah(SifatKomponen $sifatKomponen, array $data): SifatKomponen
    {
        return DB::transaction(function () use ($sifatKomponen, $data): SifatKomponen {
            $item = SifatKomponen::query()->whereKey($sifatKomponen->getKey())->lockForUpdate()->firstOrFail();

            if (! $item->updated_at->equalTo(Carbon::parse($data['updated_at']))) {
                throw new ConflictHttpException('Data sifat komponen ini sudah diubah pengguna lain. Daftar akan dimuat ulang; silakan ulangi perubahan Anda.');
            }

            $sebelum = $item->only(self::AUDIT_KOLOM);
            $item->update(['nama_komponen' => $data['nama_komponen']]);
            $this->audit->catat(AksiAudit::Update, $item, $sebelum, $item->only(self::AUDIT_KOLOM));

            return $item;
        });
    }

    public function hapus(SifatKomponen $sifatKomponen): void
    {
        DB::transaction(function () use ($sifatKomponen): void {
            $item = SifatKomponen::query()->whereKey($sifatKomponen->getKey())->lockForUpdate()->firstOrFail();
            $dipakai = $item->iki()->count() + $item->subIki()->count();

            if ($dipakai > 0) {
                throw ValidationException::withMessages([
                    'sifat_komponen' => "Sifat komponen \"{$item->nama_komponen}\" masih dipakai oleh {$dipakai} data IKI/Sub IKI, jadi tidak dapat dihapus.",
                ]);
            }

            $sebelum = $item->only(self::AUDIT_KOLOM);
            $item->delete();
            $this->audit->catat(AksiAudit::Delete, $item, sebelum: $sebelum);
        });
    }
}
