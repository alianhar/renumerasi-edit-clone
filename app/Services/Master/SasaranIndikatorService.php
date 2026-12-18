<?php

namespace App\Services\Master;

use App\Enums\AksiAudit;
use App\Models\SasaranIndikator;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Logika bisnis Sasaran Indikator: daftar terbatas, tulis dalam transaksi + audit,
 * optimistic lock, dan tolak hapus bila masih dipakai IKU.
 */
class SasaranIndikatorService
{
    /** Batas keras baris untuk DataTables client-side (ENGINEERING.md §5). */
    public const BATAS_BARIS = 2000;

    /** Kolom yang boleh masuk audit_log. */
    private const AUDIT_KOLOM = ['nama'];

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @return Collection<int, SasaranIndikator>
     */
    public function daftar(): Collection
    {
        return SasaranIndikator::query()
            ->select(['id', 'nama', 'updated_at'])
            ->orderBy('nama')
            ->limit(self::BATAS_BARIS)
            ->get();
    }

    /**
     * @param  array{nama: string}  $data
     */
    public function simpan(array $data): SasaranIndikator
    {
        return DB::transaction(function () use ($data): SasaranIndikator {
            $item = SasaranIndikator::create(['nama' => $data['nama']]);
            $this->audit->catat(AksiAudit::Create, $item, sesudah: $item->only(self::AUDIT_KOLOM));

            return $item;
        });
    }

    /**
     * @param  array{nama: string, updated_at: string}  $data
     */
    public function ubah(SasaranIndikator $sasaranIndikator, array $data): SasaranIndikator
    {
        return DB::transaction(function () use ($sasaranIndikator, $data): SasaranIndikator {
            $item = SasaranIndikator::query()->whereKey($sasaranIndikator->getKey())->lockForUpdate()->firstOrFail();

            if (! $item->updated_at->equalTo(Carbon::parse($data['updated_at']))) {
                throw new ConflictHttpException('Data sasaran indikator ini sudah diubah pengguna lain. Daftar akan dimuat ulang; silakan ulangi perubahan Anda.');
            }

            $sebelum = $item->only(self::AUDIT_KOLOM);
            $item->update(['nama' => $data['nama']]);
            $this->audit->catat(AksiAudit::Update, $item, $sebelum, $item->only(self::AUDIT_KOLOM));

            return $item;
        });
    }

    public function hapus(SasaranIndikator $sasaranIndikator): void
    {
        DB::transaction(function () use ($sasaranIndikator): void {
            $dipakai = $sasaranIndikator->iku()->count();

            if ($dipakai > 0) {
                throw ValidationException::withMessages([
                    'sasaranIndikator' => "Sasaran indikator \"{$sasaranIndikator->nama}\" masih dipakai oleh {$dipakai} IKU, jadi tidak dapat dihapus.",
                ]);
            }

            $sebelum = $sasaranIndikator->only(self::AUDIT_KOLOM);
            $sasaranIndikator->delete();
            $this->audit->catat(AksiAudit::Delete, $sasaranIndikator, sebelum: $sebelum);
        });
    }
}
