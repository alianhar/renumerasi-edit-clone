<?php

namespace Database\Factories;

use App\Models\DokumenBukti;
use App\Models\Iku;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DokumenBukti>
 */
class DokumenBuktiFactory extends Factory
{
    public function definition(): array
    {
        return [
            'iku_id' => Iku::factory(),
            'nama_dokumen' => 'Dokumen '.fake()->words(3, true),
        ];
    }
}
