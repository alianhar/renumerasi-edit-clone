<?php

namespace Database\Factories;

use App\Enums\PeriodeWaktu;
use App\Enums\Polaritas;
use App\Enums\StatusIku;
use App\Models\Iku;
use App\Models\KelompokIndikator;
use App\Models\SasaranIndikator;
use App\Models\Satuan;
use App\Models\TahunAnggaran;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Iku>
 */
class IkuFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tahun_anggaran_id' => TahunAnggaran::factory(),
            'kelompok_indikator_id' => KelompokIndikator::factory(),
            'sasaran_indikator_id' => fn (array $atribut) => SasaranIndikator::factory()->create([
                'kelompok_indikator_id' => $atribut['kelompok_indikator_id'],
            ])->id,
            'satuan_id' => Satuan::factory(),
            'kode_iku' => 'IKU.TEST.'.fake()->unique()->numerify('###'),
            'indikator_sasaran_program' => fake()->sentence(8),
            'deskripsi_indikator_sasaran_program' => fake()->paragraph(),
            'formula_perhitungan' => 'Capaian: (Realisasi / Target) x 100%',
            'polaritas' => Polaritas::Naik,
            'periode_waktu' => PeriodeWaktu::Triwulan,
            'status' => StatusIku::Aktif,
            'target' => fake()->randomFloat(2, 10, 100),
        ];
    }
}
