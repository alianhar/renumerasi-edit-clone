<?php

namespace App\Services\Iku;

use App\Enums\AksiAudit;
use App\Models\Iku;
use App\Models\IkuUnitKerja;
use App\Models\UnitKerja;
use App\Services\AuditLogger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Target dan realisasi satu IKU untuk tiap unit kerja (cascading). Satu nilai realisasi per tahun,
 * ditimpa saat diperbarui. Tulis: transaksi + kunci tahun + audit.
 */
class IkuUnitKerjaService
{
    /** Batas keras baris untuk DataTables client-side (ENGINEERING.md §5). */
    public const BATAS_BARIS = 2000;

    /** Kolom yang boleh masuk audit_log. */
    private const AUDIT_KOLOM = ['unit_kerja_id', 'target', 'realisasi', 'catatan'];

    public function __construct(
        private readonly AuditLogger $audit,
        private readonly IkuTahunGuard $guard,
        private readonly CapaianIku $capaian,
    ) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function daftarBaris(Iku $iku): array
    {
        return IkuUnitKerja::query()
            ->where('iku_id', $iku->getKey())
            ->select(['id', 'iku_id', 'unit_kerja_id', 'target', 'realisasi', 'catatan', 'updated_at'])
            ->with('unitKerja:id,sub_komponen,nama_unit')
            ->limit(self::BATAS_BARIS)
            ->get()
            ->sortBy(fn (IkuUnitKerja $baris) => $baris->unitKerja?->nama_unit)
            ->values()
            ->map(fn (IkuUnitKerja $baris) => $this->keBaris($iku, $baris))
            ->all();
    }

    /**
     * Pilihan unit kerja untuk modal tambah (JS menonaktifkan yang sudah dipakai).
     *
     * @return array<int, array{id: string, nama: string}>
     */
    public function pilihanUnit(): array
    {
        return UnitKerja::query()->orderBy('nama_unit')->get(['id', 'nama_unit'])
            ->map(fn (UnitKerja $unit) => ['id' => $unit->id, 'nama' => $unit->nama_unit])
            ->all();
    }

    /**
     * @param  array{unit_kerja_id: string, target?: mixed, realisasi?: mixed, catatan?: ?string}  $data
     * @return array<string, mixed>
     */
    public function simpan(Iku $iku, array $data): array
    {
        return DB::transaction(function () use ($iku, $data): array {
            $this->guard->pastikanTerbuka($iku->tahun_anggaran_id);

            $baris = IkuUnitKerja::create([
                'iku_id' => $iku->getKey(),
                'unit_kerja_id' => $data['unit_kerja_id'],
                ...$this->nilai($data),
            ]);
            $this->audit->catat(AksiAudit::Create, $baris, sesudah: $baris->only(self::AUDIT_KOLOM));

            return $this->keBaris($iku, $baris->load('unitKerja:id,sub_komponen,nama_unit'));
        });
    }

    /**
     * @param  array{target?: mixed, realisasi?: mixed, catatan?: ?string, updated_at: string}  $data
     * @return array<string, mixed>
     */
    public function ubah(Iku $iku, IkuUnitKerja $baris, array $data): array
    {
        return DB::transaction(function () use ($iku, $baris, $data): array {
            $this->guard->pastikanTerbuka($iku->tahun_anggaran_id);
            $baris = IkuUnitKerja::query()->whereKey($baris->getKey())->lockForUpdate()->firstOrFail();

            if (! $baris->updated_at->equalTo(Carbon::parse($data['updated_at']))) {
                throw new ConflictHttpException('Data unit kerja ini sudah diubah pengguna lain. Daftar akan dimuat ulang; silakan ulangi perubahan Anda.');
            }

            $sebelum = $baris->only(self::AUDIT_KOLOM);
            $baris->update($this->nilai($data));
            $this->audit->catat(AksiAudit::Update, $baris, $sebelum, $baris->refresh()->only(self::AUDIT_KOLOM));

            return $this->keBaris($iku, $baris->load('unitKerja:id,sub_komponen,nama_unit'));
        });
    }

    public function hapus(Iku $iku, IkuUnitKerja $baris): void
    {
        DB::transaction(function () use ($iku, $baris): void {
            $this->guard->pastikanTerbuka($iku->tahun_anggaran_id);

            $sebelum = $baris->only(self::AUDIT_KOLOM);
            $baris->delete();
            $this->audit->catat(AksiAudit::Delete, $baris, sebelum: $sebelum);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{target: mixed, realisasi: mixed, catatan: mixed}
     */
    private function nilai(array $data): array
    {
        $kosongKeNull = fn ($nilai) => $nilai === '' ? null : $nilai;

        return [
            'target' => $kosongKeNull($data['target'] ?? null),
            'realisasi' => $kosongKeNull($data['realisasi'] ?? null),
            'catatan' => $kosongKeNull($data['catatan'] ?? null),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function keBaris(Iku $iku, IkuUnitKerja $baris): array
    {
        return [
            'id' => $baris->id,
            'unit_kerja_id' => $baris->unit_kerja_id,
            'sub_komponen' => $baris->unitKerja?->sub_komponen,
            'nama_unit' => $baris->unitKerja?->nama_unit,
            'target' => $baris->target,
            'realisasi' => $baris->realisasi,
            'capaian' => $this->capaian->hitung($iku->polaritas, $baris->target, $baris->realisasi),
            'catatan' => $baris->catatan,
            'updated_at' => $baris->updated_at?->toJSON(),
        ];
    }
}
