<?php

namespace Database\Factories;

use App\Models\TahunAnggaran;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TahunAnggaran>
 */
class TahunAnggaranFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tahun' => fake()->unique()->numberBetween(2026, 2099),
            'aktif' => false,
            'terkunci' => false,
        ];
    }
}
