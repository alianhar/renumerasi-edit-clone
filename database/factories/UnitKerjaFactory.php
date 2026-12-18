<?php

namespace Database\Factories;

use App\Models\UnitKerja;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UnitKerja>
 */
class UnitKerjaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'kode_unit' => 'UK-'.fake()->unique()->numerify('####'),
            'nama_unit' => 'Unit '.fake()->unique()->words(2, true),
        ];
    }
}
