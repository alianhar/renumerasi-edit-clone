<?php

namespace Database\Seeders;

use App\Enums\AktorIki;
use App\Models\GradeRemunerasi;
use App\Models\JabatanRemunerasi;
use App\Models\KebijakanRemunerasi;
use App\Models\RubrikRemunerasi;
use App\Models\TahunAnggaran;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RubrikRemunerasiSeeder extends Seeder
{
    public function run(): void
    {
        $tahun = TahunAnggaran::query()->where('tahun', 2026)->firstOrFail();

        DB::transaction(function () use ($tahun): void {
            $this->call(GradeRemunerasiSeeder::class);
            $kebijakan = KebijakanRemunerasi::firstOrCreate(
                ['tahun_anggaran_id' => $tahun->id],
                ['indeks_penyesuaian_p2' => '1.00', 'pir' => '3200.0000'],
            );
            if ($kebijakan->pir === null) {
                $kebijakan->update(['pir' => '3200.0000']);
            }

            foreach ($this->tarifExcel() as $tarif) {
                $jabatan = JabatanRemunerasi::firstOrCreate([
                    'aktor' => $tarif['aktor'],
                    'nama_jabatan' => $tarif['nama_jabatan'],
                ]);
                $grade = GradeRemunerasi::query()->where('nama', $tarif['grade'])->firstOrFail();
                unset($tarif['aktor']);
                unset($tarif['nama_jabatan']);
                unset($tarif['grade']);

                RubrikRemunerasi::firstOrCreate(
                    [
                        'kebijakan_remunerasi_id' => $kebijakan->id,
                        'jabatan_remunerasi_id' => $jabatan->id,
                        'grade_remunerasi_id' => $grade->id,
                    ],
                    [
                        ...$tarif,
                        'jabatan_remunerasi_id' => $jabatan->id,
                        'grade_remunerasi_id' => $grade->id,
                    ],
                );
            }
        });
    }

    /**
     * The workbook labels Rektor and Wakil Rektor for both Dosen and Tendik.
     *
     * @return list<array<string, string|null>>
     */
    private function tarifExcel(): array
    {
        return [
            [
                'aktor' => AktorIki::Dosen->value,
                'nama_jabatan' => 'Rektor',
                'grade' => 'Grade 17',
                'nilai_jv' => '3000.0000',
                'p2_maks_pengali' => '1.50',
                'p2_200_min_skor' => null,
                'p2_200_syarat' => null,
                'target_iki_3a' => null,
                'ketentuan_bkd' => null,
            ],
            [
                'aktor' => AktorIki::Tendik->value,
                'nama_jabatan' => 'Rektor',
                'grade' => 'Grade 17',
                'nilai_jv' => '3000.0000',
                'p2_maks_pengali' => '1.50',
                'p2_200_min_skor' => null,
                'p2_200_syarat' => null,
                'target_iki_3a' => null,
                'ketentuan_bkd' => null,
            ],
            [
                'aktor' => AktorIki::Dosen->value,
                'nama_jabatan' => 'Wakil Rektor',
                'grade' => 'Grade 16',
                'nilai_jv' => '2800.0000',
                'p2_maks_pengali' => '1.50',
                'p2_200_min_skor' => null,
                'p2_200_syarat' => null,
                'target_iki_3a' => null,
                'ketentuan_bkd' => null,
            ],
            [
                'aktor' => AktorIki::Tendik->value,
                'nama_jabatan' => 'Wakil Rektor',
                'grade' => 'Grade 16',
                'nilai_jv' => '2800.0000',
                'p2_maks_pengali' => '1.50',
                'p2_200_min_skor' => null,
                'p2_200_syarat' => null,
                'target_iki_3a' => null,
                'ketentuan_bkd' => null,
            ],
            [
                'aktor' => AktorIki::Tendik->value,
                'nama_jabatan' => 'Kepala Biro',
                'grade' => 'Grade 15',
                'nilai_jv' => '2800.0000',
                'p2_maks_pengali' => '1.50',
                'p2_200_min_skor' => null,
                'p2_200_syarat' => null,
                'target_iki_3a' => null,
                'ketentuan_bkd' => null,
            ],
            [
                'aktor' => AktorIki::Tendik->value,
                'nama_jabatan' => 'Direktur Pascasarjana',
                'grade' => 'Grade 14',
                'nilai_jv' => '2600.0000',
                'p2_maks_pengali' => '1.50',
                'p2_200_min_skor' => null,
                'p2_200_syarat' => null,
                'target_iki_3a' => null,
                'ketentuan_bkd' => null,
            ],
        ];
    }
}
