<?php

namespace App\Services\Master;

use App\Enums\AksiAudit;
use App\Models\Satuan;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Logika bisnis Satuan. Contoh rujukan pola Service untuk semua modul:
 * daftar terbatas + withCount, tulis dalam transaksi + audit, optimistic lock, tolak hapus bila masih dipakai.
 */
class SatuanService
{
    /** Batas keras baris untuk DataTables client-side (ENGINEERING.md §5). */
    public const BATAS_BARIS = 2000;

    /** Kolom yang boleh masuk audit_log. */
    private const AUDIT_KOLOM = ['nama_satuan', 'keterangan'];

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @return Collection<int, Satuan>
     */
    public function daftar(): Collection
    {
        return Satuan::query()
            ->select(['id', 'nama_satuan', 'keterangan', 'updated_at'])
            ->withCount('iku')
            ->orderBy('nama_satuan')
            ->limit(self::BATAS_BARIS)
            ->get();
    }

    /**
     * @param  array{nama_satuan: string, keterangan?: ?string}  $data
     */
    public function simpan(array $data): Satuan
    {
        return DB::transaction(function () use ($data): Satuan {
            $satuan = Satuan::create([
                'nama_satuan' => $data['nama_satuan'],
                'keterangan' => $data['keterangan'] ?? null,
            ]);
            $this->audit->catat(AksiAudit::Create, $satuan, sesudah: $satuan->only(self::AUDIT_KOLOM));

            return $satuan;
        });
    }

    /**
     * @param  array{nama_satuan: string, keterangan?: ?string, updated_at: string}  $data
     */
    public function ubah(Satuan $satuan, array $data): Satuan
    {
        return DB::transaction(function () use ($satuan, $data): Satuan {
            $satuan = Satuan::query()->whereKey($satuan->getKey())->lockForUpdate()->firstOrFail();

            if (! $satuan->updated_at->equalTo(Carbon::parse($data['updated_at']))) {
                throw new ConflictHttpException('Data satuan ini sudah diubah pengguna lain. Daftar akan dimuat ulang; silakan ulangi perubahan Anda.');
            }

            $sebelum = $satuan->only(self::AUDIT_KOLOM);
            $satuan->update([
                'nama_satuan' => $data['nama_satuan'],
                'keterangan' => $data['keterangan'] ?? null,
            ]);
            $this->audit->catat(AksiAudit::Update, $satuan, $sebelum, $satuan->only(self::AUDIT_KOLOM));

            return $satuan;
        });
    }

    public function hapus(Satuan $satuan): void
    {
        DB::transaction(function () use ($satuan): void {
            $dipakai = $satuan->iku()->count();

            if ($dipakai > 0) {
                throw ValidationException::withMessages([
                    'satuan' => "Satuan \"{$satuan->nama_satuan}\" masih dipakai oleh {$dipakai} IKU, jadi tidak dapat dihapus.",
                ]);
            }

            $sebelum = $satuan->only(self::AUDIT_KOLOM);
            $satuan->delete();
            $this->audit->catat(AksiAudit::Delete, $satuan, sebelum: $sebelum);
        });
    }
}
