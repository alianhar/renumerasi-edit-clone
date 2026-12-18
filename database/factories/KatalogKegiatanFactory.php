<?php

namespace Database\Factories;

use App\Models\Iku;
use App\Models\KatalogKegiatan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KatalogKegiatan>
 */
class KatalogKegiatanFactory extends Factory
{
    public function definition(): array
    {
        return [
            'iku_id' => Iku::factory(),
            'kode_kegiatan' => 'KEG-'.fake()->unique()->numerify('####'),
            'nama_kegiatan' => fake()->sentence(6),
            'output' => fake()->sentence(4),
        ];
    }
}
