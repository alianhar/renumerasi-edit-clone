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
            'sub_komponen' => fake()->unique()->numerify('####'),
            'nama_unit' => 'Unit '.fake()->unique()->words(2, true),
            'nip' => fake()->numerify('##################'),
            'namapejabat' => fake()->name(),
            'alamat' => fake()->streetAddress(),
            'jabatan' => fake()->randomElement(['Kepala Unit', 'Sekretaris Unit', 'Staf Unit']),
        ];
    }
}
