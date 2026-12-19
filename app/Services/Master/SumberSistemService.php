<?php

namespace App\Services\Master;

use App\Enums\AksiAudit;
use App\Models\SumberSistem;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Logika bisnis Sumber Sistem: daftar terbatas, tulis dalam transaksi + audit,
 * optimistic lock, dan tolak hapus bila masih dipakai IKU atau sistem bukti IKI.
 */
class SumberSistemService
{
    /** Batas keras baris untuk DataTables client-side (ENGINEERING.md §5). */
    public const BATAS_BARIS = 2000;

    /** Kolom yang boleh masuk audit_log. */
    private const AUDIT_KOLOM = ['nama', 'link'];

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @return Collection<int, SumberSistem>
     */
    public function daftar(): Collection
    {
        return SumberSistem::query()
            ->select(['id', 'nama', 'link', 'updated_at'])
            ->orderBy('nama')
            ->limit(self::BATAS_BARIS)
            ->get();
    }

    /**
     * @param  array{nama: string, link?: ?string}  $data
     */
    public function simpan(array $data): SumberSistem
    {
        return DB::transaction(function () use ($data): SumberSistem {
            $sumber = SumberSistem::create([
                'nama' => $data['nama'],
                'link' => $data['link'] ?? null,
            ]);
            $this->audit->catat(AksiAudit::Create, $sumber, sesudah: $sumber->only(self::AUDIT_KOLOM));

            return $sumber;
        });
    }

    /**
     * @param  array{nama: string, link?: ?string, updated_at: string}  $data
     */
    public function ubah(SumberSistem $sumberSistem, array $data): SumberSistem
    {
        return DB::transaction(function () use ($sumberSistem, $data): SumberSistem {
            $sumber = SumberSistem::query()->whereKey($sumberSistem->getKey())->lockForUpdate()->firstOrFail();

            if (! $sumber->updated_at->equalTo(Carbon::parse($data['updated_at']))) {
                throw new ConflictHttpException('Data sumber sistem ini sudah diubah pengguna lain. Daftar akan dimuat ulang; silakan ulangi perubahan Anda.');
            }

            $sebelum = $sumber->only(self::AUDIT_KOLOM);
            $sumber->update([
                'nama' => $data['nama'],
                'link' => $data['link'] ?? null,
            ]);
            $this->audit->catat(AksiAudit::Update, $sumber, $sebelum, $sumber->only(self::AUDIT_KOLOM));

            return $sumber;
        });
    }

    public function hapus(SumberSistem $sumberSistem): void
    {
        DB::transaction(function () use ($sumberSistem): void {
            $item = SumberSistem::query()->whereKey($sumberSistem->getKey())->lockForUpdate()->firstOrFail();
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
            $daftar = SumberSistem::query()->whereKey($ids)->lockForUpdate()->get();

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

    private function hapusItem(SumberSistem $sumber): void
    {
        $dipakai = $sumber->iku()->count() + $sumber->ikiSistemBukti()->count();

        if ($dipakai > 0) {
            throw ValidationException::withMessages([
                'sumber_sistem' => "Sumber sistem \"{$sumber->nama}\" masih dipakai oleh {$dipakai} data IKU atau IKI, jadi tidak dapat dihapus.",
            ]);
        }

        $sebelum = $sumber->only(self::AUDIT_KOLOM);
        $sumber->delete();
        $this->audit->catat(AksiAudit::Delete, $sumber, sebelum: $sebelum);
    }
}
