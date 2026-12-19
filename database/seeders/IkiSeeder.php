<?php

namespace Database\Seeders;

use App\Enums\AktorIki;
use App\Models\Iki;
use App\Models\IkiIku;
use App\Models\IkiSistemBukti;
use App\Models\Iku;
use App\Models\SifatKomponen;
use App\Models\SubIki;
use App\Models\SumberSistem;
use Database\Seeders\Concerns\ReadsSeedData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * IKI Dosen & Tendik (Referensi IKI), sub IKI, skala pengukuran, sistem bukti, dan pemetaan ke IKU.
 * Sumber: database/seeders/data/iki.json. Bobot dan skor dalam persen.
 */
class IkiSeeder extends Seeder
{
    use ReadsSeedData;

    public function run(): void
    {
        $sifat = SifatKomponen::query()->pluck('id', 'nama_komponen');
        $sumber = SumberSistem::query()->pluck('id', 'nama');
        $ikuPerKode = Iku::query()->get(['id', 'kode_iku'])->groupBy('kode_iku');

        DB::transaction(function () use ($sifat, $sumber, $ikuPerKode): void {
            foreach ($this->readSeedData('iki.json') as $row) {
                $aktor = AktorIki::from(strtolower($row['aktor']));
                $label = "{$row['aktor']} {$row['kode']}";

                $iki = Iki::withTrashed()->updateOrCreate(
                    ['aktor' => $aktor->value, 'kode' => $row['kode']],
                    [
                        'klaster' => $row['klaster'],
                        'kriteria' => $row['kriteria'],
                        'bobot' => $row['bobot'],
                        'sifat_komponen_id' => $this->sifatId($sifat, $row['sifat_komponen'], $label),
                        ...$this->pengukuran($row['pengukuran'], $label),
                    ],
                );

                $this->attachSistemBukti($sumber, $row['sistem_bukti'], $iki->id, null, $label);

                foreach ($row['sub_iki'] as $sub) {
                    $subLabel = "{$row['aktor']} {$sub['kode']}";
                    $subIki = SubIki::withTrashed()->updateOrCreate(
                        ['iki_id' => $iki->id, 'kode' => $sub['kode']],
                        [
                            'klaster' => $sub['klaster'],
                            'kriteria' => $sub['kriteria'],
                            'bobot' => $sub['bobot'],
                            'aktor' => $aktor,
                            'sifat_komponen_id' => $this->sifatId($sifat, $sub['sifat_komponen'], $subLabel),
                            ...$this->pengukuran($sub['pengukuran'], $subLabel),
                        ],
                    );

                    $this->attachSistemBukti($sumber, $sub['sistem_bukti'], $iki->id, $subIki->id, $subLabel);
                }

                foreach ($row['iku'] as $kodeIku) {
                    $ikuRows = $ikuPerKode->get($kodeIku)
                        ?? throw new RuntimeException("Seeder: IKU '{$kodeIku}' tidak ditemukan (dipakai oleh {$label}).");

                    // IKI tidak bertahun; dipetakan ke baris IKU di setiap tahun anggaran.
                    foreach ($ikuRows as $iku) {
                        IkiIku::firstOrCreate(['iki_id' => $iki->id, 'iku_id' => $iku->id]);
                    }
                }
            }
        });
    }

    /**
     * @param  Collection<string, string>  $sifat
     */
    private function sifatId(Collection $sifat, ?string $nama, string $label): ?string
    {
        return $nama === null ? null : $this->idFor($sifat, $nama, 'sifat komponen', $label);
    }

    /**
     * Ubah daftar tier [{label,min,max,skor}] ke kolom label/deskripsi/nilai/skor_pengukuran_1..3.
     *
     * @param  array<int, array{label: string, min: string, max: string, skor: string, deskripsi?: string}>  $tiers
     * @return array<string, string|null>
     */
    private function pengukuran(array $tiers, string $label): array
    {
        if (count($tiers) > 3) {
            throw new RuntimeException("Seeder: {$label} punya lebih dari 3 tingkat pengukuran.");
        }

        $kolom = [];
        foreach ([1, 2, 3] as $n) {
            $tier = $tiers[$n - 1] ?? null;
            $kolom["label_pengukuran_{$n}"] = $tier['label'] ?? null;
            $kolom["deskripsi_pengukuran_{$n}"] = $tier['deskripsi'] ?? $tier['label'] ?? null;
            $kolom["nilai_pengukuran_{$n}_min"] = $tier['min'] ?? null;
            $kolom["nilai_pengukuran_{$n}_max"] = $tier['max'] ?? null;
            $kolom["skor_pengukuran_{$n}"] = $tier['skor'] ?? null;
        }

        return $kolom;
    }

    /**
     * @param  Collection<string, string>  $sumber
     * @param  array<int, string>  $namaSistem
     */
    private function attachSistemBukti(Collection $sumber, array $namaSistem, string $ikiId, ?string $subIkiId, string $label): void
    {
        foreach ($namaSistem as $nama) {
            IkiSistemBukti::firstOrCreate([
                'iki_id' => $ikiId,
                'sub_iki_id' => $subIkiId,
                'sumber_sistem_id' => $this->idFor($sumber, $nama, 'sumber sistem', $label),
            ]);
        }
    }
}
