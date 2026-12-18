<?php

namespace Database\Factories;

use App\Models\SifatKomponen;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SifatKomponen>
 */
class SifatKomponenFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nama_komponen' => 'Sifat '.fake()->unique()->word(),
        ];
    }
}
