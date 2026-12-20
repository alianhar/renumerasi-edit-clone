<?php

namespace Database\Factories;

use App\Models\PangkatGolongan;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PangkatGolongan> */
class PangkatGolonganFactory extends Factory
{
    protected $model = PangkatGolongan::class;

    public function definition(): array
    {
        return [
            'kode' => fake()->unique()->bothify('G##/??'),
            'nama_pangkat' => 'Pangkat '.fake()->unique()->words(2, true),
        ];
    }
}
