<?php

namespace Database\Factories;

use App\Enums\AktorIki;
use App\Models\GradeRemunerasi;
use App\Models\Jabatan;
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
        $grade = GradeRemunerasi::factory();

        return [
            'user_id' => User::factory(),
            'tahun_anggaran_id' => $tahun,
            'jabatan_id' => Jabatan::factory()
                ->for($grade, 'gradeRemunerasi')
                ->state(['jv' => '10.0000']),
            'rubrik_remunerasi_id' => null,
            'nama_skenario' => fake()->sentence(3),
            'aktor' => AktorIki::Dosen->value,
            'nama_jabatan' => 'Asisten Ahli',
            'grade' => 'Grade 10',
            'isian_iki' => [],
            'hasil' => [],
        ];
    }
}
