<?php

namespace App\Services\Master;

use App\Enums\AksiAudit;
use App\Models\TahunAnggaran;
use App\Services\AuditLogger;
use App\Services\TahunAnggaranAktif;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Logika bisnis Tahun Anggaran. Satu tahun saja yang boleh aktif; tahun aktif menjadi
 * pilihan awal filter tahun. Cache daftar tahun dibersihkan setiap kali data berubah.
 */
class TahunAnggaranService
{
    /** Batas keras baris untuk DataTables client-side (ENGINEERING.md §5). */
    public const BATAS_BARIS = 2000;

    /** Kolom yang boleh masuk audit_log. */
    private const AUDIT_KOLOM = ['tahun', 'aktif', 'terkunci'];

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @return Collection<int, TahunAnggaran>
     */
    public function daftar(): Collection
    {
        return TahunAnggaran::query()
            ->select(['id', 'tahun', 'aktif', 'terkunci', 'updated_at'])
            ->orderBy('tahun')
            ->limit(self::BATAS_BARIS)
            ->get();
    }

    /**
     * @param  array{tahun: int|string, aktif?: bool, terkunci?: bool}  $data
     */
    public function simpan(array $data): TahunAnggaran
    {
        $tahun = DB::transaction(function () use ($data): TahunAnggaran {
            $aktif = (bool) ($data['aktif'] ?? false);

            $tahun = TahunAnggaran::create([
                'tahun' => (int) $data['tahun'],
                'aktif' => $aktif,
                'terkunci' => (bool) ($data['terkunci'] ?? false),
            ]);
            $this->audit->catat(AksiAudit::Create, $tahun, sesudah: $tahun->only(self::AUDIT_KOLOM));

            if ($aktif) {
                $this->nonaktifkanLain($tahun->getKey());
            }

            return $tahun;
        });

        TahunAnggaranAktif::lupakanCache();

        return $tahun;
    }

    /**
     * @param  array{tahun: int|string, aktif?: bool, terkunci?: bool, updated_at: string}  $data
     */
    public function ubah(TahunAnggaran $tahunAnggaran, array $data): TahunAnggaran
    {
        $tahun = DB::transaction(function () use ($tahunAnggaran, $data): TahunAnggaran {
            $tahun = TahunAnggaran::query()->whereKey($tahunAnggaran->getKey())->lockForUpdate()->firstOrFail();

            if (! $tahun->updated_at->equalTo(Carbon::parse($data['updated_at']))) {
                throw new ConflictHttpException('Data tahun anggaran ini sudah diubah pengguna lain. Daftar akan dimuat ulang; silakan ulangi perubahan Anda.');
            }

            $aktif = (bool) ($data['aktif'] ?? false);

            // Minimal satu tahun harus aktif agar pilihan awal tahun selalu tersedia.
            if ($tahun->aktif && ! $aktif
                && ! TahunAnggaran::query()->where('aktif', true)->whereKeyNot($tahun->getKey())->exists()) {
                throw ValidationException::withMessages([
                    'aktif' => 'Minimal satu tahun anggaran harus berstatus aktif.',
                ]);
            }

            $sebelum = $tahun->only(self::AUDIT_KOLOM);
            $tahun->update([
                'tahun' => (int) $data['tahun'],
                'aktif' => $aktif,
                'terkunci' => (bool) ($data['terkunci'] ?? false),
            ]);
            $this->audit->catat(AksiAudit::Update, $tahun, $sebelum, $tahun->only(self::AUDIT_KOLOM));

            if ($aktif) {
                $this->nonaktifkanLain($tahun->getKey());
            }

            return $tahun;
        });

        TahunAnggaranAktif::lupakanCache();

        return $tahun;
    }

    public function hapus(TahunAnggaran $tahunAnggaran): void
    {
        DB::transaction(function () use ($tahunAnggaran): void {
            $tahun = TahunAnggaran::query()->whereKey($tahunAnggaran->getKey())->lockForUpdate()->firstOrFail();
            $this->hapusItem($tahun);
        });

        TahunAnggaranAktif::lupakanCache();
    }

    /**
     * Hapus banyak (soft delete) dalam satu transaksi. Bila salah satu masih dipakai atau aktif, semua dibatalkan.
     *
     * @param  array<int, string>  $ids
     */
    public function hapusBanyak(array $ids): int
    {
        $ids = array_values(array_unique($ids));

        $jumlah = DB::transaction(function () use ($ids): int {
            $daftar = TahunAnggaran::query()->whereKey($ids)->lockForUpdate()->get();

            if ($daftar->count() !== count($ids)) {
                throw ValidationException::withMessages([
                    'ids' => 'Sebagian data yang dipilih tidak ditemukan atau sudah dihapus. Muat ulang daftar lalu coba lagi.',
                ]);
            }

            foreach ($daftar as $tahun) {
                $this->hapusItem($tahun);
            }

            return $daftar->count();
        });

        TahunAnggaranAktif::lupakanCache();

        return $jumlah;
    }

    private function hapusItem(TahunAnggaran $tahun): void
    {
        $dipakai = $tahun->iku()->count();

        if ($dipakai > 0) {
            throw ValidationException::withMessages([
                'tahun_anggaran' => "Tahun anggaran {$tahun->tahun} masih dipakai oleh {$dipakai} IKU, jadi tidak dapat dihapus.",
            ]);
        }

        if ($tahun->aktif) {
            throw ValidationException::withMessages([
                'tahun_anggaran' => "Tahun anggaran {$tahun->tahun} sedang aktif, jadi tidak dapat dihapus. Jadikan tahun lain aktif terlebih dahulu.",
            ]);
        }

        $sebelum = $tahun->only(self::AUDIT_KOLOM);
        $tahun->delete();
        $this->audit->catat(AksiAudit::Delete, $tahun, sebelum: $sebelum);
    }

    /**
     * Pastikan hanya satu tahun berstatus aktif. Perubahan tiap baris ikut dicatat di audit.
     */
    private function nonaktifkanLain(string $kecualiId): void
    {
        $lain = TahunAnggaran::query()
            ->where('aktif', true)
            ->whereKeyNot($kecualiId)
            ->lockForUpdate()
            ->get();

        foreach ($lain as $tahun) {
            $sebelum = $tahun->only(self::AUDIT_KOLOM);
            $tahun->update(['aktif' => false]);
            $this->audit->catat(AksiAudit::Update, $tahun, $sebelum, $tahun->only(self::AUDIT_KOLOM));
        }
    }
}
