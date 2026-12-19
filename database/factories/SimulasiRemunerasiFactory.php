<?php

namespace Database\Factories;

use App\Enums\AktorIki;
use App\Models\JabatanRemunerasi;
use App\Models\KebijakanRemunerasi;
use App\Models\RubrikRemunerasi;
use App\Models\SimulasiRemunerasi;
use App\Models\TahunAnggaran;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SimulasiRemunerasi> */
class SimulasiRemunerasiFactory extends Factory
{
    protected $model = SimulasiRemunerasi::class;

    public function definition(): array
    {
        $tahun = TahunAnggaran::factory();
        $jabatan = JabatanRemunerasi::factory();

        return [
            'user_id' => User::factory(),
            'tahun_anggaran_id' => $tahun,
            'rubrik_remunerasi_id' => RubrikRemunerasi::factory([
                'kebijakan_remunerasi_id' => KebijakanRemunerasi::factory([
                    'tahun_anggaran_id' => $tahun,
                ]),
                'jabatan_remunerasi_id' => $jabatan,
            ]),
            'nama_skenario' => fake()->sentence(3),
            'aktor' => AktorIki::Dosen->value,
            'nama_jabatan' => 'Asisten Ahli',
            'grade' => 'Grade 10',
            'isian_iki' => [],
            'hasil' => [],
        ];
    }
}
