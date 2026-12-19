<?php

namespace App\Services\Remunerasi;

use App\Actions\Iki\SkorIki;
use App\Enums\AksiAudit;
use App\Enums\AktorIki;
use App\Enums\StatusBkd;
use App\Models\GradeRemunerasi;
use App\Models\Iki;
use App\Models\KebijakanRemunerasi;
use App\Models\RubrikRemunerasi;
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

    /** @return array{tahun: ?int, indeks: ?string} */
    public function informasiPeriode(): array
    {
        $tahun = $this->tahunAktif->terpilih();
        $kebijakan = $tahun
            ? KebijakanRemunerasi::query()->where('tahun_anggaran_id', $tahun->id)->first()
            : null;

        return ['tahun' => $tahun?->tahun, 'indeks' => $kebijakan?->indeks_penyesuaian_p2];
    }

    /**
     * @return array{tahun: ?int, indeks: ?string, rows: Collection<int, array<string, mixed>>}
     */
    public function daftar(AktorIki $aktor): array
    {
        $tahun = $this->tahunAktif->terpilih();
        $kebijakan = $tahun
            ? KebijakanRemunerasi::query()->where('tahun_anggaran_id', $tahun->id)->first()
            : null;

        $rows = $kebijakan && $kebijakan->pir !== null
            ? $kebijakan->rubrik()
                ->whereHas('jabatanRemunerasi', fn ($query) => $query->where('aktor', $aktor->value))
                ->whereNotNull('nilai_jv')
                ->with('jabatanRemunerasi:id,aktor,nama_jabatan')
                ->with('gradeRemunerasi:id,nama')
                ->select([
                    'id', 'jabatan_remunerasi_id', 'grade_remunerasi_id', 'nilai_jv',
                    'p2_maks_pengali', 'p2_200_min_skor', 'p2_200_syarat',
                    'target_iki_3a', 'ketentuan_bkd', 'updated_at',
                ])
                ->orderBy(GradeRemunerasi::select('nama')
                    ->whereColumn('grade_remunerasi.id', 'rubrik_remunerasi.grade_remunerasi_id'))
                ->orderBy('jabatan_remunerasi_id')
                ->limit(self::BATAS_BARIS)
                ->get()
            : new Collection;

        $rows = $rows->map(function (RubrikRemunerasi $tarif) use ($kebijakan): array {
            $jumlahRemun = $this->jumlahRemun($tarif->nilai_jv, $kebijakan->pir);

            return [
                'id' => $tarif->id,
                'nama_jabatan' => $tarif->jabatanRemunerasi->nama_jabatan,
                'grade' => $tarif->gradeRemunerasi->nama,
                'nilai_jv' => $tarif->nilai_jv,
                'pir' => $kebijakan->pir,
                'jumlah_remun_100' => $this->formatTerskala($jumlahRemun),
                'p1_tetap_bulanan' => $this->formatTerskala($this->terapkanFaktor($jumlahRemun, 3000)),
                'p2_dasar' => $this->formatTerskala($jumlahRemun),
                'p2_plafon_150' => $this->formatTerskala(
                    $this->terapkanFaktor($jumlahRemun, $this->faktorDenganIndeks($kebijakan, 15000)),
                ),
                'p2_maks_pengali' => $tarif->p2_maks_pengali,
                'p2_200_min_skor' => $tarif->p2_200_min_skor,
                'p2_200_syarat' => $tarif->p2_200_syarat,
                'target_iki_3a' => $tarif->target_iki_3a,
                'ketentuan_bkd' => $tarif->ketentuan_bkd,
            ];
        });

        return [
            'tahun' => $tahun?->tahun,
            'indeks' => $kebijakan?->indeks_penyesuaian_p2,
            'rows' => $rows,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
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
        string $tarifId,
        StatusBkd $statusBkd,
        array $isian,
        bool $syarat200Terpenuhi,
    ): array {
        $tahun = $this->tahunAktif->terpilih();
        $kebijakan = $tahun
            ? KebijakanRemunerasi::query()->where('tahun_anggaran_id', $tahun->id)->first()
            : null;
        $tarif = $kebijakan?->pir !== null
            ? $kebijakan->rubrik()
                ->whereKey($tarifId)
                ->whereNotNull('nilai_jv')
                ->whereHas('jabatanRemunerasi', fn ($query) => $query->where('aktor', $aktor->value))
                ->with(['jabatanRemunerasi', 'gradeRemunerasi'])
                ->first()
            : null;

        if (! $kebijakan || ! $tarif) {
            throw ValidationException::withMessages([
                'tarif_id' => 'Tarif tidak tersedia pada tahun anggaran dan kategori pegawai yang dipilih.',
            ]);
        }

        $skema = Iki::query()->skemaSimulasi($aktor)->get();
        if ($skema->isEmpty()) {
            throw ValidationException::withMessages([
                'aktor' => 'Skema IKI untuk kategori ini belum tersedia.',
            ]);
        }

        $hasilIki = $this->skorIki->hitungSkema($skema, $isian);
        $skorPerseratus = (int) round($hasilIki['total_skor'] * 100);
        [$predikat, $faktorPredikat] = $this->predikat($skorPerseratus);
        $maksPengali = (int) round((float) $tarif->p2_maks_pengali * 10000);
        $faktor = min($faktorPredikat, $maksPengali);
        $layak200 = $maksPengali >= 20000
            && $tarif->p2_200_min_skor !== null
            && $tarif->p2_200_syarat !== null
            && $tarif->p2_200_syarat !== ''
            && $skorPerseratus >= (int) round((float) $tarif->p2_200_min_skor * 100)
            && $statusBkd === StatusBkd::Memenuhi
            && $syarat200Terpenuhi;

        if ($layak200) {
            $faktor = 20000;
        }

        $jumlahRemun = $this->jumlahRemun($tarif->nilai_jv, $kebijakan->pir);
        $p1 = $this->terapkanFaktor($jumlahRemun, 3000);
        $p2Dasar = $jumlahRemun;
        $faktorP2 = $this->faktorDenganIndeks($kebijakan, $faktor);
        $p2 = $this->terapkanFaktor($p2Dasar, $faktorP2);

        if ($statusBkd === StatusBkd::BelumDiketahui) {
            $statusPencairan = 'Simulasi ditahan sampai status BKD diketahui.';
            $p2Dibayar = null;
            $total = null;
        } elseif ($statusBkd === StatusBkd::TidakMemenuhi) {
            $statusPencairan = 'P2 ditahan karena status BKD Tidak Memenuhi (TM).';
            $p2Dibayar = 0;
            $total = $p1;
        } else {
            $statusPencairan = $faktor === 0
                ? 'P2 tidak cair karena skor IKI di bawah 70%.'
                : 'P2 dihitung berdasarkan skor IKI dan indeks penyesuaian.';
            $p2Dibayar = $p2;
            $total = $p1 + $p2;
        }

        return [
            'skor_skp' => $hasilIki['skor_skp'],
            'skor_insentif' => $hasilIki['skor_insentif'],
            'total_skor' => $hasilIki['total_skor'],
            'predikat' => $predikat,
            'faktor_pengali' => match ($statusBkd) {
                StatusBkd::BelumDiketahui => null,
                StatusBkd::TidakMemenuhi => 0.0,
                StatusBkd::Memenuhi => $faktor / 10000,
            },
            'indeks_penyesuaian' => $kebijakan->indeks_penyesuaian_p2,
            'jumlah_remun_100' => $this->formatTerskala($jumlahRemun),
            'p1_tetap_bulanan' => $this->formatTerskala($p1),
            'p2_dasar' => $this->formatTerskala($p2Dasar),
            'p2_hasil_pengali' => $statusBkd === StatusBkd::Memenuhi ? $this->formatTerskala($p2) : null,
            'p2_dibayar' => $p2Dibayar === null ? null : $this->formatTerskala($p2Dibayar),
            'total_estimasi' => $total === null ? null : $this->formatTerskala($total),
            'status_bkd' => $statusBkd->value,
            'status_pencairan' => $statusPencairan,
            'bkd_menahan_p2' => $statusBkd !== StatusBkd::Memenuhi,
            'pengali_200_tersedia' => $maksPengali >= 20000
                && $tarif->p2_200_min_skor !== null
                && $tarif->p2_200_syarat !== null
                && $tarif->p2_200_syarat !== '',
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
        string $tarifId,
        StatusBkd $statusBkd,
        array $isian,
        bool $syarat200Terpenuhi,
    ): array {
        $tahun = $this->tahunAktif->terpilih();
        $kebijakan = $tahun
            ? KebijakanRemunerasi::query()->where('tahun_anggaran_id', $tahun->id)->first()
            : null;
        $tarif = $kebijakan?->pir !== null
            ? $kebijakan->rubrik()
                ->whereKey($tarifId)
                ->whereNotNull('nilai_jv')
                ->whereHas('jabatanRemunerasi', fn ($query) => $query->where('aktor', $aktor->value))
                ->with(['jabatanRemunerasi', 'gradeRemunerasi'])
                ->first()
            : null;

        if (! $tahun || ! $tarif) {
            throw ValidationException::withMessages([
                'tarif_id' => 'Tarif tidak tersedia pada tahun anggaran dan kategori pegawai yang dipilih.',
            ]);
        }

        $hasil = $this->simulasi($aktor, $tarifId, $statusBkd, $isian, $syarat200Terpenuhi);
        $namaSkenario = trim((string) $namaSkenario) ?: 'Simulasi '.$aktor->label().' - '.$tarif->jabatanRemunerasi->nama_jabatan;

        $perbandingan = DB::transaction(function () use (
            $userId,
            $namaSkenario,
            $aktor,
            $tarif,
            $tahun,
            $isian,
            $hasil,
        ): SimulasiRemunerasi {
            $perbandingan = SimulasiRemunerasi::create([
                'user_id' => $userId,
                'tahun_anggaran_id' => $tahun->id,
                'rubrik_remunerasi_id' => $tarif->id,
                'nama_skenario' => $namaSkenario,
                'aktor' => $aktor->value,
                'nama_jabatan' => $tarif->jabatanRemunerasi->nama_jabatan,
                'grade' => $tarif->gradeRemunerasi->nama,
                'isian_iki' => $isian,
                'hasil' => $hasil,
            ]);

            $this->audit->catat(AksiAudit::Create, $perbandingan, sesudah: [
                'nama_skenario' => $namaSkenario,
                'tahun' => $tahun->tahun,
                'aktor' => $aktor->value,
                'nama_jabatan' => $tarif->jabatanRemunerasi->nama_jabatan,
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

    /**
     * @return array{string, int}
     */
    private function predikat(int $skorPerseratus): array
    {
        return match (true) {
            $skorPerseratus < 7000 => ['Kurang / Tertunda', 0],
            $skorPerseratus < 9000 => ['Cukup', 7500],
            $skorPerseratus < 11000 => ['Baik', 10000],
            $skorPerseratus < 13000 => ['Sangat Baik', 12500],
            default => ['Istimewa', 15000],
        };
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

    private function terapkanFaktor(int $nilaiTerskala, int $faktor): int
    {
        $rupiah = intdiv($nilaiTerskala, 10000);
        $pecahan = $nilaiTerskala % 10000;

        return ($rupiah * $faktor) + intdiv(($pecahan * $faktor) + 5000, 10000);
    }

    private function faktorDenganIndeks(KebijakanRemunerasi $kebijakan, int $faktor): int
    {
        $index = (int) round((float) $kebijakan->indeks_penyesuaian_p2 * 100);

        return intdiv(($index * $faktor) + 50, 100);
    }

    private function formatTerskala(int $nilaiTerskala): string
    {
        return intdiv($nilaiTerskala, 10000).'.'.str_pad((string) ($nilaiTerskala % 10000), 4, '0', STR_PAD_LEFT);
    }
}
