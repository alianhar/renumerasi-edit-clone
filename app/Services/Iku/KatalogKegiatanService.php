<?php

namespace App\Services\Iku;

use App\Enums\AksiAudit;
use App\Models\Iku;
use App\Models\KatalogKegiatan;
use App\Models\TahunAnggaran;
use App\Services\AuditLogger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Katalog kegiatan per IKU (tahun yang dipilih). Tulis: transaksi + kunci tahun + audit.
 */
class KatalogKegiatanService
{
    /** Batas keras baris untuk DataTables client-side (ENGINEERING.md §5). */
    public const BATAS_BARIS = 2000;

    /** Kolom yang boleh masuk audit_log. */
    private const AUDIT_KOLOM = ['iku_id', 'kode_kegiatan', 'nama_kegiatan', 'output'];

    public function __construct(
        private readonly AuditLogger $audit,
        private readonly IkuTahunGuard $guard,
    ) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function daftarBaris(TahunAnggaran $tahun): array
    {
        return KatalogKegiatan::query()
            ->join('iku', 'iku.id', '=', 'katalog_kegiatan.iku_id')
            ->where('iku.tahun_anggaran_id', $tahun->getKey())
            ->whereNull('iku.deleted_at')
            ->select([
                'katalog_kegiatan.id', 'katalog_kegiatan.iku_id', 'katalog_kegiatan.kode_kegiatan',
                'katalog_kegiatan.nama_kegiatan', 'katalog_kegiatan.output', 'katalog_kegiatan.updated_at',
                'iku.kode_iku', 'iku.indikator_sasaran_program as indikator_iku',
            ])
            ->orderBy('iku.kode_iku')
            ->orderBy('katalog_kegiatan.kode_kegiatan')
            ->limit(self::BATAS_BARIS)
            ->get()
            ->map(fn (KatalogKegiatan $kegiatan) => [
                'id' => $kegiatan->id,
                'iku_id' => $kegiatan->iku_id,
                'kode_iku' => $kegiatan->kode_iku,
                'kode_kegiatan' => $kegiatan->kode_kegiatan,
                'nama_kegiatan' => $kegiatan->nama_kegiatan,
                'output' => $kegiatan->output,
                'updated_at' => $kegiatan->updated_at?->toJSON(),
            ])
            ->all();
    }

    /**
     * IKU pada tahun terpilih untuk pilihan di filter dan modal.
     *
     * @return array<int, array{id: string, kode: string, indikator: string, kode_berikutnya: string}>
     */
    public function pilihanIku(TahunAnggaran $tahun): array
    {
        $daftar = Iku::query()
            ->where('tahun_anggaran_id', $tahun->getKey())
            ->orderBy('kode_iku')
            ->limit(self::BATAS_BARIS)
            ->get(['id', 'kode_iku', 'indikator_sasaran_program']);

        $maksimal = $this->petaNomorTerakhir(
            KatalogKegiatan::withTrashed()->pluck('kode_kegiatan')->all()
        );

        return $daftar
            ->map(fn (Iku $iku) => [
                'id' => $iku->id,
                'kode' => $iku->kode_iku,
                'indikator' => $iku->indikator_sasaran_program,
                'kode_berikutnya' => $this->formatKode(
                    $iku->kode_iku,
                    ($maksimal[strtolower($iku->kode_iku)] ?? 0) + 1
                ),
            ])
            ->all();
    }

    /**
     * Kode kegiatan berikutnya untuk sebuah IKU: {kode_iku}-KEG-XX, XX = nomor tertinggi + 1.
     */
    public function kodeBerikutnya(Iku $iku): string
    {
        $daftarKode = KatalogKegiatan::withTrashed()->pluck('kode_kegiatan')->all();

        return $this->formatKode($iku->kode_iku, $this->nomorTerakhir($iku->kode_iku, $daftarKode) + 1);
    }

    /**
     * @param  array{iku_id: string, nama_kegiatan: string, output?: ?string}  $data
     */
    public function simpan(array $data): KatalogKegiatan
    {
        return DB::transaction(function () use ($data): KatalogKegiatan {
            $iku = Iku::query()
                ->whereKey($data['iku_id'])
                ->lockForUpdate()
                ->firstOrFail(['id', 'tahun_anggaran_id', 'kode_iku']);
            $this->guard->pastikanTerbuka($iku->tahun_anggaran_id);

            // Kunci baris katalog agar dua admin tidak mendapat nomor urut yang sama.
            $daftarKode = KatalogKegiatan::withTrashed()->lockForUpdate()->pluck('kode_kegiatan')->all();
            $kode = $this->formatKode($iku->kode_iku, $this->nomorTerakhir($iku->kode_iku, $daftarKode) + 1);

            $kegiatan = KatalogKegiatan::create([
                'iku_id' => $iku->getKey(),
                'kode_kegiatan' => $kode,
                'nama_kegiatan' => $data['nama_kegiatan'],
                'output' => $data['output'] ?? null,
            ]);
            $this->audit->catat(AksiAudit::Create, $kegiatan, sesudah: $kegiatan->only(self::AUDIT_KOLOM));

            return $kegiatan;
        });
    }

    /**
     * @param  array{kode_kegiatan: string, nama_kegiatan: string, output?: ?string, updated_at: string}  $data
     */
    public function ubah(KatalogKegiatan $kegiatan, array $data): KatalogKegiatan
    {
        return DB::transaction(function () use ($kegiatan, $data): KatalogKegiatan {
            $kegiatan = KatalogKegiatan::query()->whereKey($kegiatan->getKey())->lockForUpdate()->firstOrFail();
            $this->guard->pastikanTerbuka($this->tahunId($kegiatan));

            if (! $kegiatan->updated_at->equalTo(Carbon::parse($data['updated_at']))) {
                throw new ConflictHttpException('Data kegiatan ini sudah diubah pengguna lain. Daftar akan dimuat ulang; silakan ulangi perubahan Anda.');
            }

            $sebelum = $kegiatan->only(self::AUDIT_KOLOM);
            $kegiatan->update([
                'kode_kegiatan' => $data['kode_kegiatan'],
                'nama_kegiatan' => $data['nama_kegiatan'],
                'output' => $data['output'] ?? null,
            ]);
            $this->audit->catat(AksiAudit::Update, $kegiatan, $sebelum, $kegiatan->refresh()->only(self::AUDIT_KOLOM));

            return $kegiatan;
        });
    }

    public function hapus(KatalogKegiatan $kegiatan): void
    {
        DB::transaction(function () use ($kegiatan): void {
            $this->guard->pastikanTerbuka($this->tahunId($kegiatan));

            $sebelum = $kegiatan->only(self::AUDIT_KOLOM);
            $kegiatan->delete();
            $this->audit->catat(AksiAudit::Delete, $kegiatan, sebelum: $sebelum);
        });
    }

    private function tahunId(KatalogKegiatan $kegiatan): string
    {
        return Iku::withTrashed()->whereKey($kegiatan->iku_id)->value('tahun_anggaran_id');
    }

    /**
     * @param  array<int, string>  $daftarKode
     */
    private function nomorTerakhir(string $kodeIku, array $daftarKode): int
    {
        $pola = '/^'.preg_quote($kodeIku.'-KEG-', '/').'(\d+)$/i';
        $maksimal = 0;
        foreach ($daftarKode as $kode) {
            if (preg_match($pola, (string) $kode, $cocok)) {
                $maksimal = max($maksimal, (int) $cocok[1]);
            }
        }

        return $maksimal;
    }

    /**
     * @param  array<int, string>  $daftarKode
     * @return array<string, int>
     */
    private function petaNomorTerakhir(array $daftarKode): array
    {
        $peta = [];
        foreach ($daftarKode as $kode) {
            if (preg_match('/^(.+)-KEG-(\d+)$/i', (string) $kode, $cocok)) {
                $prefix = strtolower($cocok[1]);
                $peta[$prefix] = max($peta[$prefix] ?? 0, (int) $cocok[2]);
            }
        }

        return $peta;
    }

    private function formatKode(string $kodeIku, int $nomor): string
    {
        return $kodeIku.'-KEG-'.str_pad((string) $nomor, 2, '0', STR_PAD_LEFT);
    }
}
