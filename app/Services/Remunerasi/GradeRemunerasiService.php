<?php

namespace App\Services\Remunerasi;

use App\Enums\AksiAudit;
use App\Models\GradeRemunerasi;
use App\Models\RubrikRemunerasi;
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

    private const AUDIT_KOLOM = ['nama', 'nilai_min', 'nilai_max'];

    public function __construct(private readonly AuditLogger $audit) {}

    /** @return Collection<int, GradeRemunerasi> */
    public function daftar(): Collection
    {
        return GradeRemunerasi::query()
            ->select(['id', 'nama', 'nilai_min', 'nilai_max', 'updated_at'])
            ->withCount(['rubrik as rubrik_count' => fn (Builder $query) => $query->withTrashed()])
            ->orderBy('nilai_min')
            ->orderBy('nilai_max')
            ->limit(self::BATAS_BARIS)
            ->get();
    }

    /** @param array{nama: string, nilai_min: int, nilai_max: int} $data */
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

    /** @param array{nama: string, nilai_min: int, nilai_max: int, updated_at: string} $data */
    public function ubah(GradeRemunerasi $grade, array $data): GradeRemunerasi
    {
        try {
            return DB::transaction(function () use ($grade, $data): GradeRemunerasi {
                $item = GradeRemunerasi::query()->whereKey($grade->getKey())->lockForUpdate()->firstOrFail();

                if (! $item->updated_at->equalTo(Carbon::parse($data['updated_at']))) {
                    throw new ConflictHttpException('Grade remunerasi sudah diubah pengguna lain. Muat ulang daftar sebelum mencoba lagi.');
                }

                $perubahan = $item->only(self::AUDIT_KOLOM) !== [
                    'nama' => $data['nama'],
                    'nilai_min' => (int) $data['nilai_min'],
                    'nilai_max' => (int) $data['nilai_max'],
                ];

                if ($perubahan && $this->jumlahRubrik($item) > 0) {
                    throw ValidationException::withMessages([
                        'grade' => 'Grade ini sudah dipakai pada tarif remunerasi, jadi nilainya tidak dapat diubah.',
                    ]);
                }

                $sebelum = $item->only(self::AUDIT_KOLOM);
                $item->update([
                    'nama' => $data['nama'],
                    'nilai_min' => $data['nilai_min'],
                    'nilai_max' => $data['nilai_max'],
                ]);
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
            $jumlahRubrik = $this->jumlahRubrik($item);

            if ($jumlahRubrik > 0) {
                throw ValidationException::withMessages([
                    'grade' => "Grade \"{$item->nama}\" masih dipakai oleh {$jumlahRubrik} tarif remunerasi, jadi tidak dapat dihapus.",
                ]);
            }

            $sebelum = $item->only(self::AUDIT_KOLOM);
            $item->delete();
            $this->audit->catat(AksiAudit::Delete, $item, sebelum: $sebelum);
        });
    }

    private function jumlahRubrik(GradeRemunerasi $grade): int
    {
        return RubrikRemunerasi::withTrashed()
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
