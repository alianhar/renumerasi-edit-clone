<?php

namespace Database\Factories;

use App\Models\GradeRemunerasi;
use App\Models\JabatanRemunerasi;
use App\Models\KebijakanRemunerasi;
use App\Models\RubrikRemunerasi;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<RubrikRemunerasi> */
class RubrikRemunerasiFactory extends Factory
{
    protected $model = RubrikRemunerasi::class;

    public function definition(): array
    {
        return [
            'kebijakan_remunerasi_id' => KebijakanRemunerasi::factory(),
            'jabatan_remunerasi_id' => JabatanRemunerasi::factory(),
            'grade_remunerasi_id' => GradeRemunerasi::factory(),
            'nilai_jv' => '3000.0000',
            'p2_maks_pengali' => '1.50',
            'p2_200_min_skor' => null,
            'p2_200_syarat' => null,
            'target_iki_3a' => null,
            'ketentuan_bkd' => null,
        ];
    }
}
