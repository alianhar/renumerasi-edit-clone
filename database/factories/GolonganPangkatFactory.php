<?php

namespace Database\Factories;

use App\Models\GolonganPangkat;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<GolonganPangkat> */
class GolonganPangkatFactory extends Factory
{
    protected $model = GolonganPangkat::class;

    public function definition(): array
    {
        return ['kode_golongan' => fake()->unique()->bothify('##/??')];
    }
}
