<?php

namespace Database\Factories;

use App\Models\GradeRemunerasi;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<GradeRemunerasi> */
class GradeRemunerasiFactory extends Factory
{
    protected $model = GradeRemunerasi::class;

    public function definition(): array
    {
        $grade = fake()->numberBetween(1, 17);

        return [
            'nama' => "Grade {$grade} ".strtoupper(fake()->unique()->lexify('????????')),
            'nilai_min' => $grade,
            'nilai_max' => $grade,
        ];
    }
}
