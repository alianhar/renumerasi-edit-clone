<?php

namespace Database\Factories;

use App\Models\Iki;
use App\Models\SubIki;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubIki>
 */
class SubIkiFactory extends Factory
{
    public function definition(): array
    {
        return [
            'iki_id' => Iki::factory(),
            'kode' => 'IKI-SUB-'.fake()->unique()->numerify('###'),
            'klaster' => fake()->words(3, true),
            'kriteria' => fake()->paragraph(),
            'bobot' => 10,
        ];
    }
}
