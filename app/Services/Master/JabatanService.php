<?php

namespace App\Services\Master;

use App\Enums\AksiAudit;
use App\Models\GradeRemunerasi;
use App\Models\Jabatan;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Logika bisnis Jabatan: daftar terbatas, tulis dalam transaksi + audit,
 * optimistic lock, dan tolak hapus bila masih dipakai sebagai PIC IKU.
 */
class JabatanService
{
    /** Batas keras baris untuk DataTables client-side (ENGINEERING.md §5). */
    public const BATAS_BARIS = 2000;

    /** Kolom yang boleh masuk audit_log. */
    private const AUDIT_KOLOM = ['kodejab', 'namajab', 'klasifikasi', 'grade_remunerasi_id', 'jv'];

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @return Collection<int, Jabatan>
     */
    public function daftar(): Collection
    {
        return Jabatan::query()
            ->select(['id', 'kodejab', 'namajab', 'klasifikasi', 'grade_remunerasi_id', 'jv', 'updated_at'])
            ->with('gradeRemunerasi:id,nama')
            ->orderBy('kodejab')
            ->limit(self::BATAS_BARIS)
            ->get();
    }

    /** @return Collection<int, GradeRemunerasi> */
    public function daftarGrade(): Collection
    {
        return GradeRemunerasi::query()
            ->select(['id', 'nama'])
            ->orderBy('nama')
            ->limit(self::BATAS_BARIS)
            ->get();
    }

    /**
     * @param  array{kodejab?: ?string, namajab: string, klasifikasi?: ?string, grade_remunerasi_id?: ?string, jv?: mixed}  $data
     */
    public function simpan(array $data): Jabatan
    {
        return DB::transaction(function () use ($data): Jabatan {
            $jabatan = Jabatan::create([
                'kodejab' => $data['kodejab'] ?? null,
                'namajab' => $data['namajab'],
                'klasifikasi' => $data['klasifikasi'] ?? null,
                'grade_remunerasi_id' => $data['grade_remunerasi_id'] ?? null,
                'jv' => $data['jv'] ?? null,
            ]);
            $this->audit->catat(AksiAudit::Create, $jabatan, sesudah: $jabatan->only(self::AUDIT_KOLOM));

            return $jabatan;
        });
    }

    /**
     * @param  array{kodejab?: ?string, namajab: string, klasifikasi?: ?string, grade_remunerasi_id?: ?string, jv?: mixed, updated_at: string}  $data
     */
    public function ubah(Jabatan $jabatan, array $data): Jabatan
    {
        return DB::transaction(function () use ($jabatan, $data): Jabatan {
            $jabatan = Jabatan::query()->whereKey($jabatan->getKey())->lockForUpdate()->firstOrFail();

            if (! $jabatan->updated_at->equalTo(Carbon::parse($data['updated_at']))) {
                throw new ConflictHttpException('Data jabatan ini sudah diubah pengguna lain. Daftar akan dimuat ulang; silakan ulangi perubahan Anda.');
            }

            $sebelum = $jabatan->only(self::AUDIT_KOLOM);
            $jabatan->update([
                'kodejab' => $data['kodejab'] ?? null,
                'namajab' => $data['namajab'],
                'klasifikasi' => $data['klasifikasi'] ?? null,
                'grade_remunerasi_id' => $data['grade_remunerasi_id'] ?? null,
                'jv' => $data['jv'] ?? null,
            ]);
            $this->audit->catat(AksiAudit::Update, $jabatan, $sebelum, $jabatan->only(self::AUDIT_KOLOM));

            return $jabatan;
        });
    }

    public function hapus(Jabatan $jabatan): void
    {
        DB::transaction(function () use ($jabatan): void {
            $item = Jabatan::query()->whereKey($jabatan->getKey())->lockForUpdate()->firstOrFail();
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
            $daftar = Jabatan::query()->whereKey($ids)->lockForUpdate()->get();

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

    private function hapusItem(Jabatan $jabatan): void
    {
        $dipakai = $jabatan->iku()->count();

        if ($dipakai > 0) {
            throw ValidationException::withMessages([
                'jabatan' => "Jabatan \"{$jabatan->namajab}\" masih dipakai oleh {$dipakai} data IKU, jadi tidak dapat dihapus.",
            ]);
        }

        $sebelum = $jabatan->only(self::AUDIT_KOLOM);
        $jabatan->delete();
        $this->audit->catat(AksiAudit::Delete, $jabatan, sebelum: $sebelum);
    }
}
