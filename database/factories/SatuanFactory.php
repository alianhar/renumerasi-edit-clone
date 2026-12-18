<?php

namespace Database\Factories;

use App\Models\Satuan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Satuan>
 */
class SatuanFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nama_satuan' => 'Satuan '.fake()->unique()->word(),
            'keterangan' => null,
        ];
    }
}
