<?php

namespace Database\Factories;

use App\Enums\AktorIki;
use App\Models\Iki;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Iki>
 */
class IkiFactory extends Factory
{
    public function definition(): array
    {
        return [
            'kode' => 'IKI-'.fake()->unique()->numerify('9##'),
            'klaster' => fake()->sentence(4),
            'kriteria' => fake()->paragraph(),
            'bobot' => 20,
            'aktor' => AktorIki::Dosen,
        ];
    }
}
