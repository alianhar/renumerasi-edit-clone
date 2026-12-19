<?php

namespace App\Services\Master;

use App\Enums\AksiAudit;
use App\Models\KelompokIndikator;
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
    private const AUDIT_KOLOM = ['kelompok_indikator_id', 'nama'];

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @return Collection<int, SasaranIndikator>
     */
    public function daftar(): Collection
    {
        return SasaranIndikator::query()
            ->select(['id', 'kelompok_indikator_id', 'nama', 'updated_at'])
            ->with('kelompokIndikator:id,nama')
            ->orderBy('nama')
            ->limit(self::BATAS_BARIS)
            ->get();
    }

    /**
     * Pilihan kelompok indikator aktif untuk dropdown di modal tambah/ubah.
     *
     * @return Collection<int, KelompokIndikator>
     */
    public function kelompokUntukOpsi(): Collection
    {
        return KelompokIndikator::query()
            ->select(['id', 'nama'])
            ->orderBy('nama')
            ->get();
    }

    /**
     * @param  array{kelompok_indikator_id: string, nama: string}  $data
     */
    public function simpan(array $data): SasaranIndikator
    {
        return DB::transaction(function () use ($data): SasaranIndikator {
            $item = SasaranIndikator::create([
                'kelompok_indikator_id' => $data['kelompok_indikator_id'],
                'nama' => $data['nama'],
            ]);
            $this->audit->catat(AksiAudit::Create, $item, sesudah: $item->only(self::AUDIT_KOLOM));

            return $item;
        });
    }

    /**
     * @param  array{kelompok_indikator_id: string, nama: string, updated_at: string}  $data
     */
    public function ubah(SasaranIndikator $sasaranIndikator, array $data): SasaranIndikator
    {
        return DB::transaction(function () use ($sasaranIndikator, $data): SasaranIndikator {
            $item = SasaranIndikator::query()->whereKey($sasaranIndikator->getKey())->lockForUpdate()->firstOrFail();

            if (! $item->updated_at->equalTo(Carbon::parse($data['updated_at']))) {
                throw new ConflictHttpException('Data sasaran indikator ini sudah diubah pengguna lain. Daftar akan dimuat ulang; silakan ulangi perubahan Anda.');
            }

            if ($item->kelompok_indikator_id !== $data['kelompok_indikator_id']) {
                $dipakai = $item->iku()->count();

                if ($dipakai > 0) {
                    throw ValidationException::withMessages([
                        'kelompok_indikator_id' => "Kelompok indikator tidak dapat diubah karena sasaran ini sudah dipakai oleh {$dipakai} IKU.",
                    ]);
                }
            }

            $sebelum = $item->only(self::AUDIT_KOLOM);
            $item->update([
                'kelompok_indikator_id' => $data['kelompok_indikator_id'],
                'nama' => $data['nama'],
            ]);
            $this->audit->catat(AksiAudit::Update, $item, $sebelum, $item->only(self::AUDIT_KOLOM));

            return $item;
        });
    }

    public function hapus(SasaranIndikator $sasaranIndikator): void
    {
        DB::transaction(function () use ($sasaranIndikator): void {
            $item = SasaranIndikator::query()->whereKey($sasaranIndikator->getKey())->lockForUpdate()->firstOrFail();
            $this->hapusItem($item);
        });
    }

    /**
     * Hapus banyak (soft delete) dalam satu transaksi. Bila salah satu masih dipakai, semua dibatalkan.
     *
     * @param  array<int, string>  $ids
     */
    public function hapusBanyak(array $ids): int
    {
        $ids = array_values(array_unique($ids));

        return DB::transaction(function () use ($ids): int {
            $daftar = SasaranIndikator::query()->whereKey($ids)->lockForUpdate()->get();

            if ($daftar->count() !== count($ids)) {
                throw ValidationException::withMessages([
                    'ids' => 'Sebagian data yang dipilih tidak ditemukan atau sudah dihapus. Muat ulang daftar lalu coba lagi.',
                ]);
            }

            foreach ($daftar as $item) {
                $this->hapusItem($item);
            }

            return $daftar->count();
        });
    }

    private function hapusItem(SasaranIndikator $item): void
    {
        $dipakai = $item->iku()->count();

        if ($dipakai > 0) {
            throw ValidationException::withMessages([
                'sasaranIndikator' => "Sasaran indikator \"{$item->nama}\" masih dipakai oleh {$dipakai} IKU, jadi tidak dapat dihapus.",
            ]);
        }

        $sebelum = $item->only(self::AUDIT_KOLOM);
        $item->delete();
        $this->audit->catat(AksiAudit::Delete, $item, sebelum: $sebelum);
    }
}
