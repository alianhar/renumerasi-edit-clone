<?php

namespace App\Services\Remunerasi;

use App\Enums\AksiAudit;
use App\Enums\AktorIki;
use App\Models\JabatanRemunerasi;
use App\Models\RubrikRemunerasi;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class JabatanRemunerasiService
{
    public const BATAS_BARIS = 2000;

    private const AUDIT_KOLOM = ['aktor', 'nama_jabatan'];

    public function __construct(private readonly AuditLogger $audit) {}

    /** @return Collection<int, JabatanRemunerasi> */
    public function daftar(): Collection
    {
        return JabatanRemunerasi::query()
            ->select(['id', 'aktor', 'nama_jabatan', 'updated_at'])
            ->withCount(['rubrik as rubrik_count' => fn (Builder $query) => $query->withTrashed()])
            ->orderBy('aktor')
            ->orderBy('nama_jabatan')
            ->limit(self::BATAS_BARIS)
            ->get();
    }

    /** @param array{aktor: string, nama_jabatan: string} $data */
    public function simpan(array $data): JabatanRemunerasi
    {
        try {
            return DB::transaction(function () use ($data): JabatanRemunerasi {
                $jabatan = JabatanRemunerasi::create([
                    'aktor' => AktorIki::from($data['aktor']),
                    'nama_jabatan' => $data['nama_jabatan'],
                ]);
                $this->audit->catat(AksiAudit::Create, $jabatan, sesudah: $jabatan->only(self::AUDIT_KOLOM));

                return $jabatan;
            });
        } catch (QueryException $exception) {
            $this->terjemahkanDuplikat($exception);

            throw $exception;
        }
    }

    /** @param array{aktor: string, nama_jabatan: string, updated_at: string} $data */
    public function ubah(JabatanRemunerasi $jabatan, array $data): JabatanRemunerasi
    {
        try {
            return DB::transaction(function () use ($jabatan, $data): JabatanRemunerasi {
                $item = JabatanRemunerasi::query()->whereKey($jabatan->getKey())->lockForUpdate()->firstOrFail();

                if (! $item->updated_at->equalTo(Carbon::parse($data['updated_at']))) {
                    throw new ConflictHttpException('Data jabatan remunerasi sudah diubah pengguna lain. Muat ulang daftar sebelum mencoba lagi.');
                }

                $aktorBaru = AktorIki::from($data['aktor']);
                if ($item->aktor !== $aktorBaru && $this->jumlahRubrik($item) > 0) {
                    throw ValidationException::withMessages([
                        'aktor' => 'Kategori jabatan tidak dapat diubah karena jabatan ini sudah dipakai pada rubrik remunerasi.',
                    ]);
                }

                $sebelum = $item->only(self::AUDIT_KOLOM);
                $item->update([
                    'aktor' => $aktorBaru,
                    'nama_jabatan' => $data['nama_jabatan'],
                ]);
                $this->audit->catat(AksiAudit::Update, $item, $sebelum, $item->only(self::AUDIT_KOLOM));

                return $item;
            });
        } catch (QueryException $exception) {
            $this->terjemahkanDuplikat($exception);

            throw $exception;
        }
    }

    public function hapus(JabatanRemunerasi $jabatan): void
    {
        DB::transaction(function () use ($jabatan): void {
            $item = JabatanRemunerasi::query()->whereKey($jabatan->getKey())->lockForUpdate()->firstOrFail();
            $jumlahRubrik = $this->jumlahRubrik($item);

            if ($jumlahRubrik > 0) {
                throw ValidationException::withMessages([
                    'jabatan' => "Jabatan \"{$item->nama_jabatan}\" masih dipakai oleh {$jumlahRubrik} tarif remunerasi, jadi tidak dapat dihapus.",
                ]);
            }

            $sebelum = $item->only(self::AUDIT_KOLOM);
            $item->delete();
            $this->audit->catat(AksiAudit::Delete, $item, sebelum: $sebelum);
        });
    }

    private function jumlahRubrik(JabatanRemunerasi $jabatan): int
    {
        return RubrikRemunerasi::withTrashed()
            ->where('jabatan_remunerasi_id', $jabatan->id)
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
                'nama_jabatan' => 'Nama jabatan ini sudah ada pada kategori tersebut.',
            ]);
        }
    }
}
