<?php

namespace Database\Factories;

use App\Models\KelompokIndikator;
use App\Models\SasaranIndikator;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SasaranIndikator>
 */
class SasaranIndikatorFactory extends Factory
{
    public function definition(): array
    {
        return [
            'kelompok_indikator_id' => KelompokIndikator::factory(),
            'nama' => 'Sasaran '.fake()->unique()->sentence(4),
        ];
    }
}
