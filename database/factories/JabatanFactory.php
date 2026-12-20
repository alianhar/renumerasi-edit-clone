<?php

namespace Database\Factories;

use App\Models\Jabatan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Jabatan>
 */
class JabatanFactory extends Factory
{
    public function definition(): array
    {
        return [
            'kode_jabatan' => 'JBT-'.fake()->unique()->numerify('9###'),
            'nama_jabatan' => 'Jabatan '.fake()->unique()->words(2, true),
            'klasifikasi' => fake()->randomElement(['Struktural', 'Fungsional', 'Pelaksana']),
        ];
    }
}
