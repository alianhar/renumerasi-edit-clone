<?php

namespace Database\Factories;

use App\Models\KebijakanRemunerasi;
use App\Models\TahunAnggaran;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<KebijakanRemunerasi> */
class KebijakanRemunerasiFactory extends Factory
{
    protected $model = KebijakanRemunerasi::class;

    public function definition(): array
    {
        return [
            'tahun_anggaran_id' => TahunAnggaran::factory(),
            'indeks_penyesuaian_p2' => '1.00',
            'pir' => '3200.0000',
        ];
    }
}
