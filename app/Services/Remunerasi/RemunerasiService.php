<?php

namespace App\Services\Remunerasi;

use App\Actions\Iki\SkorIki;
use App\Enums\AksiAudit;
use App\Enums\AktorIki;
use App\Enums\StatusBkd;
use App\Models\AppSetting;
use App\Models\Iki;
use App\Models\Jabatan;
use App\Models\SimulasiRemunerasi;
use App\Services\AuditLogger;
use App\Services\TahunAnggaranAktif;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RemunerasiService
{
    public const BATAS_BARIS = 2000;

    public function __construct(
        private readonly TahunAnggaranAktif $tahunAktif,
        private readonly SkorIki $skorIki,
        private readonly AuditLogger $audit,
    ) {}

    /** @return array{tahun: ?int, pir: ?string, plafon: ?string, konfigurasi_lengkap: bool} */
    public function informasiPeriode(): array
    {
        $tahun = $this->tahunAktif->terpilih();
        $setting = $this->pengaturan();

        return [
            'tahun' => $tahun?->tahun,
            'pir' => $setting?->pir,
            'plafon' => $setting?->p2_plafon_persen,
            'konfigurasi_lengkap' => $setting !== null && $setting->pir !== null,
        ];
    }

    /**
     * @return array{tahun: ?int, pir: ?string, plafon: ?string, konfigurasi_lengkap: bool, rows: Collection<int, array<string, mixed>>}
     */
    public function daftar(): array
    {
        $tahun = $this->tahunAktif->terpilih();
        $setting = $this->pengaturan();
        $rows = new Collection;

        if ($setting?->pir !== null) {
            $rows = Jabatan::query()
                ->whereNotNull('jv')
                ->whereNotNull('grade_remunerasi_id')
                ->with('gradeRemunerasi:id,nama')
                ->select(['id', 'nama_jabatan', 'grade_remunerasi_id', 'jv'])
                ->orderBy('nama_jabatan')
                ->limit(self::BATAS_BARIS)
                ->get()
                ->map(function (Jabatan $jabatan) use ($setting): array {
                    $dasar = $this->jumlahRemun($jabatan->jv, $setting->pir);

                    return [
                        'id' => $jabatan->id,
                        'nama_jabatan' => $jabatan->nama_jabatan,
                        'grade' => $jabatan->gradeRemunerasi->nama,
                        'nilai_jv' => $jabatan->jv,
                        'pir' => $setting->pir,
                        'jumlah_remun_100' => $this->formatTerskala($dasar),
                        'p1_tetap_bulanan' => $this->formatTerskala($this->terapkanFaktor($dasar, 3000)),
                        'p2_dasar' => $this->formatTerskala($this->terapkanFaktor($dasar, 7000)),
                        'p2_plafon' => $this->formatTerskala(
                            $this->terapkanFaktor($dasar, $this->faktorP2((int) round((float) $setting->p2_plafon_persen * 100))),
                        ),
                    ];
                });
        }

        return [
            'tahun' => $tahun?->tahun,
            'pir' => $setting?->pir,
            'plafon' => $setting?->p2_plafon_persen,
            'konfigurasi_lengkap' => $setting !== null && $setting->pir !== null,
            'rows' => $rows,
        ];
    }

    /** @return list<array<string, mixed>> */
    public function struktur(AktorIki $aktor): array
    {
        $skema = Iki::query()->skemaSimulasi($aktor)->get();

        return $this->skorIki->strukturSkema($skema);
    }

    /**
     * @param  array{klaster?: array<string, mixed>, sub?: array<string, mixed>}  $isian
     * @return array<string, mixed>
     */
    public function simulasi(
        AktorIki $aktor,
        string $jabatanId,
        StatusBkd $statusBkd,
        array $isian,
    ): array {
        $setting = $this->pengaturanLengkap();
        $jabatan = $this->jabatanUntukSimulasi($jabatanId);
        $skema = Iki::query()->skemaSimulasi($aktor)->get();

        if ($skema->isEmpty()) {
            throw ValidationException::withMessages([
                'aktor' => 'Skema IKI untuk kategori ini belum tersedia.',
            ]);
        }

        $plafon = (float) $setting->p2_plafon_persen;
        $hasilIki = $this->skorIki->hitungSkema($skema, $isian, $plafon);
        $skorBasisPoin = min((int) round($plafon * 100), (int) round($hasilIki['total_skor'] * 100));
        $plafonBasisPoin = (int) round($plafon * 100);
        $faktorP2 = $this->faktorP2($skorBasisPoin);
        $faktorPlafonP2 = $this->faktorP2($plafonBasisPoin);

        $dasar = $this->jumlahRemun($jabatan->jv, $setting->pir);
        $p1 = $this->terapkanFaktor($dasar, 3000);
        $p2Dasar = $this->terapkanFaktor($dasar, 7000);
        $p2Plafon = $this->terapkanFaktor($dasar, $faktorPlafonP2);
        $p2 = $this->terapkanFaktor($dasar, $faktorP2);

        if ($statusBkd === StatusBkd::BelumDiketahui) {
            $statusPencairan = 'Estimasi P2 ditahan sampai status BKD diketahui.';
            $p2Dibayar = null;
            $total = null;
        } elseif ($statusBkd === StatusBkd::TidakMemenuhi) {
            $statusPencairan = 'P2 tidak dibayarkan karena status BKD Tidak Memenuhi (TM).';
            $p2Dibayar = 0;
            $total = $p1;
        } else {
            $statusPencairan = 'P2 dihitung proporsional sesuai skor IKI dan plafon yang ditetapkan.';
            $p2Dibayar = $p2;
            $total = $p1 + $p2;
        }

        return [
            'nama_jabatan' => $jabatan->nama_jabatan,
            'grade' => $jabatan->gradeRemunerasi->nama,
            'nilai_jv' => $jabatan->jv,
            'pir' => $setting->pir,
            'skor_skp' => $hasilIki['skor_skp'],
            'skor_insentif' => $hasilIki['skor_insentif'],
            'total_skor' => $hasilIki['total_skor'],
            'plafon_skor' => $plafon,
            'persentase_p2' => round(($skorBasisPoin / $plafonBasisPoin) * 100, 2),
            'faktor_pengali' => round($skorBasisPoin / 10000, 4),
            'jumlah_remun_100' => $this->formatTerskala($dasar),
            'p1_tetap_bulanan' => $this->formatTerskala($p1),
            'p2_dasar' => $this->formatTerskala($p2Dasar),
            'p2_plafon' => $this->formatTerskala($p2Plafon),
            'p2_dibayar' => $p2Dibayar === null ? null : $this->formatTerskala($p2Dibayar),
            'total_estimasi' => $total === null ? $this->formatTerskala($p1 + $p2) : $this->formatTerskala($total),
            'total_dibayar' => $total === null ? null : $this->formatTerskala($total),
            'status_bkd' => $statusBkd->value,
            'status_pencairan' => $statusPencairan,
            'bkd_menahan_p2' => $statusBkd !== StatusBkd::Memenuhi,
        ];
    }

    /**
     * @param  array{klaster?: array<string, mixed>, sub?: array<string, mixed>}  $isian
     * @return array<string, mixed>
     */
    public function simpanPerbandingan(
        string $userId,
        ?string $namaSkenario,
        AktorIki $aktor,
        string $jabatanId,
        StatusBkd $statusBkd,
        array $isian,
    ): array {
        $tahun = $this->tahunAktif->terpilih();
        if (! $tahun) {
            throw ValidationException::withMessages([
                'tahun_anggaran' => 'Pilih tahun anggaran sebelum menyimpan perbandingan.',
            ]);
        }

        $jabatan = $this->jabatanUntukSimulasi($jabatanId);
        $hasil = $this->simulasi($aktor, $jabatanId, $statusBkd, $isian);
        $namaSkenario = trim((string) $namaSkenario) ?: 'Simulasi '.$aktor->label().' - '.$jabatan->nama_jabatan;

        $perbandingan = DB::transaction(function () use (
            $userId,
            $namaSkenario,
            $aktor,
            $jabatan,
            $tahun,
            $isian,
            $hasil,
        ): SimulasiRemunerasi {
            $perbandingan = SimulasiRemunerasi::create([
                'user_id' => $userId,
                'tahun_anggaran_id' => $tahun->id,
                'jabatan_id' => $jabatan->id,
                'rubrik_remunerasi_id' => null,
                'nama_skenario' => $namaSkenario,
                'aktor' => $aktor->value,
                'nama_jabatan' => $jabatan->nama_jabatan,
                'grade' => $jabatan->gradeRemunerasi->nama,
                'isian_iki' => $isian,
                'hasil' => $hasil,
            ]);

            $this->audit->catat(AksiAudit::Create, $perbandingan, sesudah: [
                'nama_skenario' => $namaSkenario,
                'tahun' => $tahun->tahun,
                'aktor' => $aktor->value,
                'nama_jabatan' => $jabatan->nama_jabatan,
            ]);

            $perbandingan->setRelation('tahunAnggaran', $tahun);

            return $perbandingan;
        });

        return $this->formatPerbandingan($perbandingan);
    }

    /**
     * @return array{rows: Collection<int, array<string, mixed>>, terpotong: bool}
     */
    public function daftarPerbandingan(string $userId): array
    {
        $rows = SimulasiRemunerasi::query()
            ->where('user_id', $userId)
            ->with('tahunAnggaran:id,tahun')
            ->select([
                'id', 'tahun_anggaran_id', 'nama_skenario', 'aktor', 'nama_jabatan', 'grade', 'hasil', 'created_at',
            ])
            ->orderByDesc('created_at')
            ->limit(self::BATAS_BARIS)
            ->get()
            ->map(fn (SimulasiRemunerasi $perbandingan) => $this->formatPerbandingan($perbandingan));

        return ['rows' => $rows, 'terpotong' => $rows->count() >= self::BATAS_BARIS];
    }

    public function hapusPerbandingan(string $id, string $userId): void
    {
        DB::transaction(function () use ($id, $userId): void {
            $perbandingan = SimulasiRemunerasi::query()
                ->where('user_id', $userId)
                ->whereKey($id)
                ->firstOrFail();

            $sebelum = $perbandingan->only(['nama_skenario', 'aktor', 'nama_jabatan', 'grade']);
            $perbandingan->delete();
            $this->audit->catat(AksiAudit::Delete, $perbandingan, sebelum: $sebelum);
        });
    }

    private function pengaturan(): ?AppSetting
    {
        return AppSetting::query()->where('setting_key', AppSetting::GLOBAL_KEY)->first();
    }

    private function pengaturanLengkap(): AppSetting
    {
        $setting = $this->pengaturan();

        if (! $setting || $setting->pir === null || (float) $setting->p2_plafon_persen <= 0) {
            throw ValidationException::withMessages([
                'pengaturan' => 'Lengkapi PIR dan plafon P2 pada Pengaturan Remunerasi sebelum menghitung.',
            ]);
        }

        return $setting;
    }

    private function jabatanUntukSimulasi(string $jabatanId): Jabatan
    {
        $jabatan = Jabatan::query()
            ->with('gradeRemunerasi:id,nama')
            ->whereKey($jabatanId)
            ->whereNotNull('jv')
            ->whereNotNull('grade_remunerasi_id')
            ->first();

        if (! $jabatan) {
            throw ValidationException::withMessages([
                'jabatan_id' => 'Jabatan harus memiliki grade dan nilai JV sebelum dapat disimulasikan.',
            ]);
        }

        return $jabatan;
    }

    /**
     * @return array<string, mixed>
     */
    private function formatPerbandingan(SimulasiRemunerasi $perbandingan): array
    {
        $hasil = $perbandingan->hasil;

        return [
            'id' => $perbandingan->id,
            'nama_skenario' => $perbandingan->nama_skenario,
            'tahun' => $perbandingan->tahunAnggaran->tahun,
            'aktor' => $perbandingan->aktor,
            'nama_jabatan' => $perbandingan->nama_jabatan,
            'grade' => $perbandingan->grade,
            'total_skor' => $hasil['total_skor'] ?? null,
            'predikat' => $hasil['predikat'] ?? null,
            'status_bkd' => $hasil['status_bkd'] ?? null,
            'p1_tetap_bulanan' => $hasil['p1_tetap_bulanan'] ?? null,
            'p2_dibayar' => $hasil['p2_dibayar'] ?? null,
            'total_estimasi' => $hasil['total_estimasi'] ?? null,
            'created_at' => $perbandingan->created_at?->toIso8601String(),
        ];
    }

    private function nilaiTerskala(string $nilai): int
    {
        [$rupiah, $pecahan] = array_pad(explode('.', $nilai, 2), 2, '');

        return ((int) $rupiah * 10000) + (int) str_pad(substr($pecahan, 0, 4), 4, '0');
    }

    private function jumlahRemun(string $nilaiJv, string $pir): int
    {
        $jvTerskala = $this->nilaiTerskala($nilaiJv);
        $pirTerskala = $this->nilaiTerskala($pir);

        return intdiv(($jvTerskala * $pirTerskala) + 5000, 10000);
    }

    private function faktorP2(int $skorBasisPoin): int
    {
        return intdiv((7000 * $skorBasisPoin) + 5000, 10000);
    }

    private function terapkanFaktor(int $nilaiTerskala, int $faktor): int
    {
        $rupiah = intdiv($nilaiTerskala, 10000);
        $pecahan = $nilaiTerskala % 10000;

        return ($rupiah * $faktor) + intdiv(($pecahan * $faktor) + 5000, 10000);
    }

    private function formatTerskala(int $nilaiTerskala): string
    {
        return intdiv($nilaiTerskala, 10000).'.'.str_pad((string) ($nilaiTerskala % 10000), 4, '0', STR_PAD_LEFT);
    }
}
