<?php

namespace App\Services\Iku;

use App\Enums\Polaritas;

/**
 * Satu-satunya tempat rumus capaian IKU (ENGINEERING.md §7). Murni: tanpa database.
 *
 * Rumus mengikuti SK Rektor Lampiran II:
 *  - Naik  (37 dari 40 IKU) : (Realisasi / Target) x 100%
 *  - Turun (IKU 27 dan 39)  : (Target / Realisasi) x 100%
 * Capaian tidak dibatasi 100% dan tidak diberi predikat: dokumen tidak menetapkannya.
 */
class CapaianIku
{
    /**
     * @return float|null capaian dalam persen (2 desimal), atau null bila belum bisa dihitung
     *                    (target/realisasi kosong, atau pembagi nol)
     */
    public function hitung(Polaritas $polaritas, string|int|float|null $target, string|int|float|null $realisasi): ?float
    {
        if ($target === null || $realisasi === null || $target === '' || $realisasi === '') {
            return null;
        }

        $t = (float) $target;
        $r = (float) $realisasi;

        if ($polaritas === Polaritas::Naik) {
            return $t == 0.0 ? null : round($r / $t * 100, 2);
        }

        return $r == 0.0 ? null : round($t / $r * 100, 2);
    }

    /**
     * Rumus dalam kalimat sederhana untuk ditampilkan ke pengguna.
     */
    public function rumus(Polaritas $polaritas): string
    {
        return $polaritas === Polaritas::Naik
            ? 'Capaian = Realisasi ÷ Target × 100%'
            : 'Capaian = Target ÷ Realisasi × 100% (semakin kecil realisasi, semakin baik)';
    }

    /**
     * Peringatan bila teks formula SK menyebut "penyesuaian" (mis. IKU 04: insentif/disinsentif).
     * Aturan penyesuaiannya tidak ada di dokumen, jadi tidak ikut dihitung.
     */
    public function catatanRumus(?string $formula): ?string
    {
        if ($formula !== null && mb_stripos($formula, 'penyesuaian') !== false) {
            return 'Rumus IKU ini memiliki penyesuaian (insentif/disinsentif) yang aturannya belum tersedia, '
                .'sehingga capaian di sini dihitung tanpa penyesuaian.';
        }

        return null;
    }
}
