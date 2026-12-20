<?php

namespace App\Services\Master;

use App\Enums\AksiAudit;
use App\Models\UnitKerja;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Logika bisnis Unit Kerja: daftar terbatas, tulis dalam transaksi + audit,
 * optimistic lock, dan tolak hapus bila masih direferensikan IKU.
 */
class UnitKerjaService
{
    /** Batas keras baris untuk DataTables client-side (ENGINEERING.md §5). */
    public const BATAS_BARIS = 2000;

    /** Kolom yang boleh masuk audit_log. */
    private const AUDIT_KOLOM = ['kode_unit', 'nama_unit'];

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @return Collection<int, UnitKerja>
     */
    public function daftar(): Collection
    {
        return UnitKerja::query()
            ->select(['id', 'kode_unit', 'nama_unit', 'updated_at'])
            ->orderBy('kode_unit')
            ->limit(self::BATAS_BARIS)
            ->get();
    }

    /**
     * @param  array{kode_unit: string, nama_unit: string}  $data
     */
    public function simpan(array $data): UnitKerja
    {
        return DB::transaction(function () use ($data): UnitKerja {
            $unit = UnitKerja::create([
                'kode_unit' => $data['kode_unit'],
                'nama_unit' => $data['nama_unit'],
            ]);
            $this->audit->catat(AksiAudit::Create, $unit, sesudah: $unit->only(self::AUDIT_KOLOM));

            return $unit;
        });
    }

    /**
     * @param  array{kode_unit: string, nama_unit: string, updated_at: string}  $data
     */
    public function ubah(UnitKerja $unitKerja, array $data): UnitKerja
    {
        return DB::transaction(function () use ($unitKerja, $data): UnitKerja {
            $unit = UnitKerja::query()->whereKey($unitKerja->getKey())->lockForUpdate()->firstOrFail();

            if (! $unit->updated_at->equalTo(Carbon::parse($data['updated_at']))) {
                throw new ConflictHttpException('Data unit kerja ini sudah diubah pengguna lain. Daftar akan dimuat ulang; silakan ulangi perubahan Anda.');
            }

            $sebelum = $unit->only(self::AUDIT_KOLOM);
            $unit->update([
                'kode_unit' => $data['kode_unit'],
                'nama_unit' => $data['nama_unit'],
            ]);
            $this->audit->catat(AksiAudit::Update, $unit, $sebelum, $unit->only(self::AUDIT_KOLOM));

            return $unit;
        });
    }

    public function hapus(UnitKerja $unitKerja): void
    {
        DB::transaction(function () use ($unitKerja): void {
            $item = UnitKerja::query()->whereKey($unitKerja->getKey())->lockForUpdate()->firstOrFail();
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
            $daftar = UnitKerja::query()->whereKey($ids)->lockForUpdate()->get();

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

    private function hapusItem(UnitKerja $unit): void
    {
        $dipakai = $unit->ikuUnitKerja()->count() + $unit->ikuDiverifikasi()->count();

        if ($dipakai > 0) {
            throw ValidationException::withMessages([
                'unit_kerja' => "Unit kerja \"{$unit->nama_unit}\" masih dipakai oleh {$dipakai} data IKU, jadi tidak dapat dihapus.",
            ]);
        }

        $sebelum = $unit->only(self::AUDIT_KOLOM);
        $unit->delete();
        $this->audit->catat(AksiAudit::Delete, $unit, sebelum: $sebelum);
    }
}
