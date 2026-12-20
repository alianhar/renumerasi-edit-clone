<?php

namespace App\Services\Remunerasi;

use App\Enums\AksiAudit;
use App\Models\GradeRemunerasi;
use App\Models\Jabatan;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class GradeRemunerasiService
{
    public const BATAS_BARIS = 2000;

    private const AUDIT_KOLOM = ['nama'];

    public function __construct(private readonly AuditLogger $audit) {}

    /** @return Collection<int, GradeRemunerasi> */
    public function daftar(): Collection
    {
        return GradeRemunerasi::query()
            ->select(['id', 'nama', 'updated_at'])
            ->withCount(['jabatan as jabatan_count' => fn (Builder $query) => $query->withTrashed()])
            ->orderBy('nama')
            ->limit(self::BATAS_BARIS)
            ->get();
    }

    /** @param array{nama: string} $data */
    public function simpan(array $data): GradeRemunerasi
    {
        try {
            return DB::transaction(function () use ($data): GradeRemunerasi {
                $grade = GradeRemunerasi::create($data);
                $this->audit->catat(AksiAudit::Create, $grade, sesudah: $grade->only(self::AUDIT_KOLOM));

                return $grade;
            });
        } catch (QueryException $exception) {
            $this->terjemahkanDuplikat($exception);

            throw $exception;
        }
    }

    /** @param array{nama: string, updated_at: string} $data */
    public function ubah(GradeRemunerasi $grade, array $data): GradeRemunerasi
    {
        try {
            return DB::transaction(function () use ($grade, $data): GradeRemunerasi {
                $item = GradeRemunerasi::query()->whereKey($grade->getKey())->lockForUpdate()->firstOrFail();

                if (! $item->updated_at->equalTo(Carbon::parse($data['updated_at']))) {
                    throw new ConflictHttpException('Grade remunerasi sudah diubah pengguna lain. Muat ulang daftar sebelum mencoba lagi.');
                }

                $perubahan = $item->nama !== $data['nama'];

                if ($perubahan && $this->jumlahJabatan($item) > 0) {
                    throw ValidationException::withMessages([
                        'grade' => 'Grade ini sudah dipakai oleh jabatan, jadi namanya tidak dapat diubah.',
                    ]);
                }

                $sebelum = $item->only(self::AUDIT_KOLOM);
                $item->update(['nama' => $data['nama']]);
                $this->audit->catat(AksiAudit::Update, $item, $sebelum, $item->only(self::AUDIT_KOLOM));

                return $item;
            });
        } catch (QueryException $exception) {
            $this->terjemahkanDuplikat($exception);

            throw $exception;
        }
    }

    public function hapus(GradeRemunerasi $grade): void
    {
        DB::transaction(function () use ($grade): void {
            $item = GradeRemunerasi::query()->whereKey($grade->getKey())->lockForUpdate()->firstOrFail();
            $this->hapusItem($item);
        });
    }

    /**
     * Hapus banyak (soft delete) dalam satu transaksi. Bila salah satu masih dipakai jabatan, semua dibatalkan.
     *
     * @param  array<int, string>  $ids
     */
    public function hapusBanyak(array $ids): int
    {
        $ids = array_values(array_unique($ids));

        return DB::transaction(function () use ($ids): int {
            $daftar = GradeRemunerasi::query()->whereKey($ids)->lockForUpdate()->get();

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

    private function hapusItem(GradeRemunerasi $item): void
    {
        $jumlahJabatan = $this->jumlahJabatan($item);

        if ($jumlahJabatan > 0) {
            throw ValidationException::withMessages([
                'grade' => "Grade \"{$item->nama}\" masih dipakai oleh {$jumlahJabatan} jabatan, jadi tidak dapat dihapus.",
            ]);
        }

        $sebelum = $item->only(self::AUDIT_KOLOM);
        $item->delete();
        $this->audit->catat(AksiAudit::Delete, $item, sebelum: $sebelum);
    }

    private function jumlahJabatan(GradeRemunerasi $grade): int
    {
        return Jabatan::withTrashed()
            ->where('grade_remunerasi_id', $grade->id)
            ->count();
    }

    private function terjemahkanDuplikat(QueryException $exception): void
    {
        $pesan = strtolower($exception->getMessage());
        $duplikat = str_contains($pesan, 'unique constraint')
            || str_contains($pesan, 'duplicate entry')
            || str_contains($pesan, 'duplicate key');

        if ($duplikat) {
            throw ValidationException::withMessages([
                'nama' => 'Nama grade ini sudah ada.',
            ]);
        }
    }
}
