<?php

namespace Database\Factories;

use App\Models\Iku;
use App\Models\IkuUnitKerja;
use App\Models\UnitKerja;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IkuUnitKerja>
 */
class IkuUnitKerjaFactory extends Factory
{
    public function definition(): array
    {
        $target = fake()->randomFloat(2, 10, 100);

        return [
            'iku_id' => Iku::factory(),
            'unit_kerja_id' => UnitKerja::factory(),
            'target' => $target,
            'realisasi' => round($target * fake()->randomFloat(2, 0.5, 1.1), 2),
        ];
    }
}
