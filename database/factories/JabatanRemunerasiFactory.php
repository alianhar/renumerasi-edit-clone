<?php

namespace Database\Factories;

use App\Enums\AktorIki;
use App\Models\JabatanRemunerasi;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<JabatanRemunerasi> */
class JabatanRemunerasiFactory extends Factory
{
    protected $model = JabatanRemunerasi::class;

    public function definition(): array
    {
        return [
            'aktor' => AktorIki::Dosen,
            'nama_jabatan' => fake()->unique()->jobTitle(),
        ];
    }
}
