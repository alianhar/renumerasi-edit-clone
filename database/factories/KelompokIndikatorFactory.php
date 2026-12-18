<?php

namespace Database\Factories;

use App\Models\KelompokIndikator;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KelompokIndikator>
 */
class KelompokIndikatorFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nama' => 'Kelompok '.fake()->unique()->words(2, true),
        ];
    }
}
