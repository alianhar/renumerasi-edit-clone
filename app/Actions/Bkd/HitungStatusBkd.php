<?php

namespace App\Actions\Bkd;

use App\Enums\KlasifikasiDosen;
use App\Enums\StatusBkd;
use App\Models\AppSetting;

/**
 * Satu sumber kebenaran status BKD (M/TM).
 * Dipakai halaman Ketentuan BKD (BkdService) dan Simulator Remunerasi (RemunerasiService),
 * agar keduanya selalu memakai aturan yang sama.
 *
 * Semua hitungan memakai satuan 1/100 SKS (integer) supaya tidak ada selisih pembulatan float.
 */
class HitungStatusBkd
{
    public const KOLOM_SKS = ['sks_pendidikan', 'sks_penelitian', 'sks_pkm', 'sks_penunjang'];

    /** @return array<string, string> */
    public static function ambang(AppSetting $setting): array
    {
        return [
            'bkd_min_total_sks' => (string) $setting->bkd_min_total_sks,
            'bkd_max_total_sks' => (string) $setting->bkd_max_total_sks,
            'bkd_min_pendidikan_sks' => (string) $setting->bkd_min_pendidikan_sks,
            'bkd_min_penelitian_sks' => (string) $setting->bkd_min_penelitian_sks,
            'bkd_min_pkm_sks' => (string) $setting->bkd_min_pkm_sks,
            'bkd_min_penunjang_sks' => (string) $setting->bkd_min_penunjang_sks,
            'bkd_dm_min_dik_lit_sks' => (string) $setting->bkd_dm_min_dik_lit_sks,
        ];
    }

    /** @param array<string, mixed> $sks */
    public function jumlahSks(array $sks): string
    {
        $total = 0;
        foreach (self::KOLOM_SKS as $kolom) {
            $total += $this->seratus($sks[$kolom] ?? 0);
        }

        return $this->format($total);
    }

    /**
     * @param  array<string, mixed>  $sks  kunci sks_pendidikan, sks_penelitian, sks_pkm, sks_penunjang
     * @param  array<string, string>  $ambang  hasil self::ambang()
     * @return array{status: StatusBkd, total_sks: string, cek: list<array{kunci: string, label: string, nilai: string, syarat: string, lulus: bool}>}
     */
    public function hitung(KlasifikasiDosen $klasifikasi, array $sks, array $ambang): array
    {
        $n = fn (string $kolom): int => $this->seratus($sks[$kolom] ?? 0);
        $a = fn (string $kunci): int => $this->seratus($ambang[$kunci] ?? 0);

        $total = $n('sks_pendidikan') + $n('sks_penelitian') + $n('sks_pkm') + $n('sks_penunjang');
        $min = $a('bkd_min_total_sks');
        $max = $a('bkd_max_total_sks');

        $cek = [
            $this->baris('total', 'Total SKS', $total, $this->format($min).'–'.$this->format($max).' SKS', $total >= $min && $total <= $max),
            $this->baris('pendidikan', 'Pendidikan', $n('sks_pendidikan'), 'min. '.$this->format($a('bkd_min_pendidikan_sks')).' SKS', $n('sks_pendidikan') >= $a('bkd_min_pendidikan_sks')),
            $this->baris('penelitian', 'Penelitian', $n('sks_penelitian'), 'min. '.$this->format($a('bkd_min_penelitian_sks')).' SKS', $n('sks_penelitian') >= $a('bkd_min_penelitian_sks')),
            $this->baris('pkm', 'Pengabdian kepada Masyarakat', $n('sks_pkm'), 'min. '.$this->format($a('bkd_min_pkm_sks')).' SKS', $n('sks_pkm') >= $a('bkd_min_pkm_sks')),
            $this->baris('penunjang', 'Penunjang', $n('sks_penunjang'), 'min. '.$this->format($a('bkd_min_penunjang_sks')).' SKS', $n('sks_penunjang') >= $a('bkd_min_penunjang_sks')),
        ];

        if ($klasifikasi === KlasifikasiDosen::DosenMurni) {
            $dikLit = $n('sks_pendidikan') + $n('sks_penelitian');
            $cek[] = $this->baris(
                'dik_lit',
                'Pendidikan + Penelitian (DM)',
                $dikLit,
                'min. '.$this->format($a('bkd_dm_min_dik_lit_sks')).' SKS',
                $dikLit >= $a('bkd_dm_min_dik_lit_sks'),
            );
        }

        $memenuhi = collect($cek)->every(fn (array $baris): bool => $baris['lulus']);

        return [
            'status' => $memenuhi ? StatusBkd::Memenuhi : StatusBkd::TidakMemenuhi,
            'total_sks' => $this->format($total),
            'cek' => $cek,
        ];
    }

    /** @param array<string, string> $ambang */
    public function pesanTidakMemenuhi(array $ambang): string
    {
        $rentang = $this->ringkas($ambang['bkd_min_total_sks'] ?? '0').'–'.$this->ringkas($ambang['bkd_max_total_sks'] ?? '0');

        return "Status BKD Tidak Memenuhi (TM). Sesuai Pedoman Remunerasi BLU UIN SU, insentif kinerja P2 tidak dapat dicairkan hingga kewajiban BKD {$rentang} SKS terpenuhi.";
    }

    /** @return array{kunci: string, label: string, nilai: string, syarat: string, lulus: bool} */
    private function baris(string $kunci, string $label, int $nilai, string $syarat, bool $lulus): array
    {
        return ['kunci' => $kunci, 'label' => $label, 'nilai' => $this->format($nilai), 'syarat' => $syarat, 'lulus' => $lulus];
    }

    private function seratus(mixed $nilai): int
    {
        return (int) round((float) str_replace(',', '.', (string) $nilai) * 100);
    }

    private function format(int $seratus): string
    {
        return intdiv($seratus, 100).'.'.str_pad((string) ($seratus % 100), 2, '0', STR_PAD_LEFT);
    }

    /** "12.00" -> "12", "12.50" -> "12,5" */
    private function ringkas(string $nilai): string
    {
        return rtrim(rtrim(number_format((float) $nilai, 2, ',', '.'), '0'), ',');
    }
}
