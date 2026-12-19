<?php

namespace App\Services\Master;

use App\Enums\AksiAudit;
use App\Models\KelompokIndikator;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Logika bisnis Kelompok Indikator: daftar terbatas, tulis dalam transaksi + audit,
 * optimistic lock, dan tolak hapus bila masih dipakai IKU.
 */
class KelompokIndikatorService
{
    /** Batas keras baris untuk DataTables client-side (ENGINEERING.md §5). */
    public const BATAS_BARIS = 2000;

    /** Kolom yang boleh masuk audit_log. */
    private const AUDIT_KOLOM = ['nama'];

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @return Collection<int, KelompokIndikator>
     */
    public function daftar(): Collection
    {
        return KelompokIndikator::query()
            ->select(['id', 'nama', 'updated_at'])
            ->orderBy('nama')
            ->limit(self::BATAS_BARIS)
            ->get();
    }

    /**
     * @param  array{nama: string}  $data
     */
    public function simpan(array $data): KelompokIndikator
    {
        return DB::transaction(function () use ($data): KelompokIndikator {
            $item = KelompokIndikator::create(['nama' => $data['nama']]);
            $this->audit->catat(AksiAudit::Create, $item, sesudah: $item->only(self::AUDIT_KOLOM));

            return $item;
        });
    }

    /**
     * @param  array{nama: string, updated_at: string}  $data
     */
    public function ubah(KelompokIndikator $kelompokIndikator, array $data): KelompokIndikator
    {
        return DB::transaction(function () use ($kelompokIndikator, $data): KelompokIndikator {
            $item = KelompokIndikator::query()->whereKey($kelompokIndikator->getKey())->lockForUpdate()->firstOrFail();

            if (! $item->updated_at->equalTo(Carbon::parse($data['updated_at']))) {
                throw new ConflictHttpException('Data kelompok indikator ini sudah diubah pengguna lain. Daftar akan dimuat ulang; silakan ulangi perubahan Anda.');
            }

            $sebelum = $item->only(self::AUDIT_KOLOM);
            $item->update(['nama' => $data['nama']]);
            $this->audit->catat(AksiAudit::Update, $item, $sebelum, $item->only(self::AUDIT_KOLOM));

            return $item;
        });
    }

    public function hapus(KelompokIndikator $kelompokIndikator): void
    {
        DB::transaction(function () use ($kelompokIndikator): void {
            $dipakaiIku = $kelompokIndikator->iku()->count();

            if ($dipakaiIku > 0) {
                throw ValidationException::withMessages([
                    'kelompokIndikator' => "Kelompok indikator \"{$kelompokIndikator->nama}\" masih dipakai oleh {$dipakaiIku} IKU, jadi tidak dapat dihapus.",
                ]);
            }

            $dipakaiSasaran = $kelompokIndikator->sasaranIndikator()->count();

            if ($dipakaiSasaran > 0) {
                throw ValidationException::withMessages([
                    'kelompokIndikator' => "Kelompok indikator \"{$kelompokIndikator->nama}\" masih dipakai oleh {$dipakaiSasaran} sasaran indikator, jadi tidak dapat dihapus.",
                ]);
            }

            $sebelum = $kelompokIndikator->only(self::AUDIT_KOLOM);
            $kelompokIndikator->delete();
            $this->audit->catat(AksiAudit::Delete, $kelompokIndikator, sebelum: $sebelum);
        });
    }
}
