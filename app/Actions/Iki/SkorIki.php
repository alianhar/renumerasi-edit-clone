<?php

namespace App\Actions\Iki;

use App\Enums\AktorIki;
use App\Models\Iki;
use App\Models\SubIki;
use Illuminate\Support\Collection;

/**
 * Satu sumber kebenaran perhitungan skor IKI (ENGINEERING.md §7, DATABASE.md §2).
 * Tanpa eval: menggunakan 4 strategi terkode (persen_skp, proporsional_alpa, tier, checklist)
 * dengan batas skor total yang dapat diatur pada pengaturan remunerasi.
 */
class SkorIki
{
    public const PLAFON_TOTAL = 200.0;

    /** Jumlah hari kerja pembagi rumus kehadiran Tendik IKI-2A (DATABASE.md §2). */
    public const HARI_KERJA_ALPA = 21;

    /**
     * Tentukan jenis mekanisme input & perhitungan untuk satu klaster mandiri atau sub IKI.
     *
     * @return 'proporsional_alpa'|'tier'|'persen_skp'|'checklist'
     */
    public function strategiItem(Iki|SubIki $item): string
    {
        $aktor = $item->aktor instanceof AktorIki ? $item->aktor->value : (string) $item->aktor;
        $kode = strtoupper((string) $item->kode);

        if ($aktor === AktorIki::Tendik->value && $kode === 'IKI-2A') {
            return 'proporsional_alpa';
        }

        if ($this->tierItem($item) !== []) {
            return 'tier';
        }

        if (in_array($kode, ['IKI-1', 'IKI-T1'], true)) {
            return 'persen_skp';
        }

        return 'checklist';
    }

    /**
     * Ekstrak daftar tingkat pengukuran (1..3) yang terisi pada item IKI/Sub IKI.
     *
     * @return list<array{slot: int, label: string, deskripsi: string, min: ?float, max: ?float, skor: float}>
     */
    public function tierItem(Iki|SubIki $item): array
    {
        $tiers = [];
        foreach ([1, 2, 3] as $n) {
            $label = $item->{"label_pengukuran_{$n}"};
            $skor = $item->{"skor_pengukuran_{$n}"};

            if ($label === null || $label === '' || $skor === null) {
                continue;
            }

            $min = $item->{"nilai_pengukuran_{$n}_min"};
            $max = $item->{"nilai_pengukuran_{$n}_max"};

            $tiers[] = [
                'slot' => $n,
                'label' => (string) $label,
                'deskripsi' => (string) ($item->{"deskripsi_pengukuran_{$n}"} ?: $label),
                'min' => $min !== null ? (float) $min : null,
                'max' => $max !== null ? (float) $max : null,
                'skor' => round((float) $skor, 2),
            ];
        }

        return $tiers;
    }

    /**
     * Hitung skor satu item (klaster mandiri atau sub IKI) berdasarkan strateginya.
     */
    public function hitungItem(Iki|SubIki $item, mixed $masukan): float
    {
        $bobot = max(0.0, (float) ($item->bobot ?? 0));
        $strategi = $this->strategiItem($item);

        return match ($strategi) {
            'proporsional_alpa' => $this->hitungAlpa($bobot, $masukan),
            'tier' => $this->hitungTier($this->tierItem($item), $masukan),
            'persen_skp' => $this->hitungPersenSkp($bobot, $masukan),
            'checklist' => $this->keBool($masukan) ? round($bobot, 2) : 0.0,
        };
    }

    /**
     * Hitung keseluruhan simulasi IKI untuk satu aktor (Dosen atau Tendik).
     * Klaster yang memiliki Sub IKI hanya menjumlahkan sub-nya bila klaster induk diaktifkan
     * (dan dibatasi oleh bobot plafon klaster induk).
     *
     * @param  Collection<int, Iki>  $daftarIki  sudah eager-load `subIki`
     * @param  array{klaster?: array<string, mixed>, sub?: array<string, mixed>}  $isian
     * @return array<string, mixed>
     */
    public function hitungSkema(Collection $daftarIki, array $isian, float $plafonTotal = self::PLAFON_TOTAL): array
    {
        $isianKlaster = is_array($isian['klaster'] ?? null) ? $isian['klaster'] : [];
        $isianSub = is_array($isian['sub'] ?? null) ? $isian['sub'] : [];

        $rincian = [];
        $skorSkp = 0.0;
        $skorInsentif = 0.0;
        $plafonSkp = 0.0;
        $plafonInsentif = 0.0;

        foreach ($daftarIki as $iki) {
            $bobotKlaster = round(max(0.0, (float) ($iki->bobot ?? 0)), 2);
            $subs = $iki->subIki->sortBy('kode')->values();
            $punyaSub = $subs->isNotEmpty();

            if ($punyaSub) {
                $klasterAktif = array_key_exists($iki->id, $isianKlaster)
                    ? $this->keBool($isianKlaster[$iki->id])
                    : true;

                $detailSub = [];
                $jumlahSub = 0.0;

                foreach ($subs as $sub) {
                    $nilaiSub = $isianSub[$sub->id] ?? null;
                    $skorSub = $klasterAktif ? $this->hitungItem($sub, $nilaiSub) : 0.0;
                    $jumlahSub += $skorSub;

                    $detailSub[] = [
                        'id' => $sub->id,
                        'kode' => $sub->kode,
                        'klaster' => $sub->klaster,
                        'bobot' => round((float) $sub->bobot, 2),
                        'strategi' => $this->strategiItem($sub),
                        'skor' => $skorSub,
                    ];
                }

                $skorKlaster = $klasterAktif ? round(min($bobotKlaster, $jumlahSub), 2) : 0.0;
            } else {
                $klasterAktif = true;
                $detailSub = [];
                $skorKlaster = $this->hitungItem($iki, $isianKlaster[$iki->id] ?? null);
            }

            if (in_array(strtoupper((string) $iki->kode), ['IKI-1', 'IKI-T1'], true)) {
                $skorSkp += $skorKlaster;
                $plafonSkp += $bobotKlaster;
            } else {
                $skorInsentif += $skorKlaster;
                $plafonInsentif += $bobotKlaster;
            }

            $aktorEnum = $iki->aktor instanceof AktorIki ? $iki->aktor : AktorIki::tryFrom((string) $iki->aktor);
            $kodeTampil = $aktorEnum ? $aktorEnum->formatKode((string) $iki->kode) : (string) $iki->kode;

            $rincian[] = [
                'id' => $iki->id,
                'kode' => $iki->kode,
                'kode_tampil' => $kodeTampil,
                'klaster' => $iki->klaster,
                'bobot' => $bobotKlaster,
                'punya_sub' => $punyaSub,
                'aktif' => $klasterAktif,
                'strategi' => $punyaSub ? 'klaster_sub' : $this->strategiItem($iki),
                'skor' => $skorKlaster,
                'sub_iki' => $detailSub,
            ];
        }

        $skorSkp = round(min($plafonSkp, $skorSkp), 2);
        $skorInsentif = round(min($plafonInsentif, $skorInsentif), 2);
        $plafonSkp = round($plafonSkp, 2);
        $plafonInsentif = round($plafonInsentif, 2);
        $plafonTotal = max(0.0, $plafonTotal);
        $totalSkor = round(min($plafonTotal, $skorSkp + $skorInsentif), 2);

        return [
            'skor_skp' => $skorSkp,
            'skor_insentif' => $skorInsentif,
            'total_skor' => $totalSkor,
            'plafon_skp' => $plafonSkp,
            'plafon_insentif' => $plafonInsentif,
            'plafon_total' => $plafonTotal,
            'klaster' => $rincian,
        ];
    }

    /**
     * Struktur kontrol input untuk simulator IKI dan remunerasi.
     *
     * @param  Collection<int, Iki>  $daftarIki  sudah eager-load `subIki`
     * @return list<array<string, mixed>>
     */
    public function strukturSkema(Collection $daftarIki): array
    {
        return $daftarIki->map(function (Iki $iki): array {
            $subs = $iki->subIki->sortBy('kode')->values();
            $punyaSub = $subs->isNotEmpty();

            $aktorEnum = $iki->aktor instanceof AktorIki ? $iki->aktor : AktorIki::tryFrom((string) $iki->aktor);
            $kodeTampil = $aktorEnum ? $aktorEnum->formatKode((string) $iki->kode) : (string) $iki->kode;

            return [
                'id' => $iki->id,
                'kode' => $iki->kode,
                'kode_tampil' => $kodeTampil,
                'klaster' => $iki->klaster,
                'kriteria' => $iki->kriteria,
                'bobot' => round((float) $iki->bobot, 2),
                'punya_sub' => $punyaSub,
                'strategi' => $punyaSub ? 'klaster_sub' : $this->strategiItem($iki),
                'tiers' => $punyaSub ? [] : $this->tierItem($iki),
                'sub_iki' => $subs->map(fn (SubIki $sub) => [
                    'id' => $sub->id,
                    'kode' => $sub->kode,
                    'klaster' => $sub->klaster,
                    'kriteria' => $sub->kriteria,
                    'bobot' => round((float) $sub->bobot, 2),
                    'strategi' => $this->strategiItem($sub),
                    'tiers' => $this->tierItem($sub),
                ])->all(),
            ];
        })->all();
    }

    /**
     * Rumus kehadiran Tendik IKI-2A: bobot * (1 - alpa / 21), dibatasi [0, bobot].
     */
    private function hitungAlpa(float $bobot, mixed $masukan): float
    {
        if ($masukan === null || $masukan === '' || ! is_numeric($masukan)) {
            return 0.0;
        }

        $alpa = max(0.0, (float) $masukan);
        $rasio = max(0.0, 1.0 - ($alpa / self::HARI_KERJA_ALPA));

        return round($bobot * $rasio, 2);
    }

    /**
     * @param  list<array{slot: int, label: string, min: ?float, max: ?float, skor: float}>  $tiers
     */
    private function hitungTier(array $tiers, mixed $masukan): float
    {
        if ($masukan === null || $masukan === '' || ! is_numeric($masukan)) {
            return 0.0;
        }

        $nilai = (float) $masukan;

        foreach ($tiers as $tier) {
            $cocokMin = $tier['min'] === null || $nilai >= $tier['min'];
            $cocokMax = $tier['max'] === null || $nilai <= $tier['max'];

            if ($cocokMin && $cocokMax) {
                return $tier['skor'];
            }
        }

        return 0.0;
    }

    private function hitungPersenSkp(float $bobot, mixed $masukan): float
    {
        if ($masukan === null || $masukan === '' || ! is_numeric($masukan)) {
            return 0.0;
        }

        $persen = min(100.0, max(0.0, (float) $masukan));

        return round($bobot * ($persen / 100.0), 2);
    }

    private function keBool(mixed $nilai): bool
    {
        if (is_bool($nilai)) {
            return $nilai;
        }
        if (is_numeric($nilai)) {
            return (float) $nilai > 0;
        }
        if (is_string($nilai)) {
            return in_array(strtolower(trim($nilai)), ['1', 'true', 'ya', 'on'], true);
        }

        return false;
    }
}
