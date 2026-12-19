<?php

namespace App\Services\Master;

use App\Enums\AksiAudit;
use App\Models\GolonganPangkat;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class GolonganPangkatService
{
    public const BATAS_BARIS = 2000;

    private const AUDIT_KOLOM = ['kode_golongan'];

    public function __construct(private readonly AuditLogger $audit) {}

    /** @return Collection<int, GolonganPangkat> */
    public function daftar(): Collection
    {
        return GolonganPangkat::query()
            ->select(['id', 'kode_golongan', 'updated_at'])
            ->orderBy('kode_golongan')
            ->limit(self::BATAS_BARIS)
            ->get();
    }

    /** @param array{kode_golongan: string} $data */
    public function simpan(array $data): GolonganPangkat
    {
        try {
            return DB::transaction(function () use ($data): GolonganPangkat {
                $item = GolonganPangkat::create(['kode_golongan' => $data['kode_golongan']]);
                $this->audit->catat(AksiAudit::Create, $item, sesudah: $item->only(self::AUDIT_KOLOM));

                return $item;
            });
        } catch (QueryException $exception) {
            $this->terjemahkanDuplikat($exception);

            throw $exception;
        }
    }

    /** @param array{kode_golongan: string, updated_at: string} $data */
    public function ubah(GolonganPangkat $golongan, array $data): GolonganPangkat
    {
        try {
            return DB::transaction(function () use ($golongan, $data): GolonganPangkat {
                $item = GolonganPangkat::query()->whereKey($golongan->getKey())->lockForUpdate()->firstOrFail();

                if (! $item->updated_at->equalTo(Carbon::parse($data['updated_at']))) {
                    throw new ConflictHttpException('Data golongan sudah diubah pengguna lain. Muat ulang daftar sebelum mencoba lagi.');
                }

                $sebelum = $item->only(self::AUDIT_KOLOM);
                $item->update(['kode_golongan' => $data['kode_golongan']]);
                $this->audit->catat(AksiAudit::Update, $item, $sebelum, $item->only(self::AUDIT_KOLOM));

                return $item;
            });
        } catch (QueryException $exception) {
            $this->terjemahkanDuplikat($exception);

            throw $exception;
        }
    }

    public function hapus(GolonganPangkat $golongan): void
    {
        DB::transaction(function () use ($golongan): void {
            $item = GolonganPangkat::query()->whereKey($golongan->getKey())->lockForUpdate()->firstOrFail();
            $sebelum = $item->only(self::AUDIT_KOLOM);
            $item->delete();
            $this->audit->catat(AksiAudit::Delete, $item, sebelum: $sebelum);
        });
    }

    private function terjemahkanDuplikat(QueryException $exception): void
    {
        $pesan = strtolower($exception->getMessage());
        if (str_contains($pesan, 'unique constraint') || str_contains($pesan, 'duplicate entry')) {
            throw ValidationException::withMessages([
                'kode_golongan' => 'Kode golongan ini sudah ada.',
            ]);
        }
    }
}
