<?php

namespace Database\Factories;

use App\Models\SumberSistem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SumberSistem>
 */
class SumberSistemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nama' => 'Sistem '.fake()->unique()->words(2, true),
            'link' => null,
        ];
    }
}
