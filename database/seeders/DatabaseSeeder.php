<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Urutan penting: master -> IKU -> IKI (IKI memetakan ke IKU).
     * DemoSeeder hanya jalan di local/testing.
     */
    public function run(): void
    {
        $this->call([
            SuperAdminSeeder::class,
            TahunAnggaranSeeder::class,
            MasterSeeder::class,
            IkuSeeder::class,
            IkiSeeder::class,
            RubrikRemunerasiSeeder::class,
        ]);

        if (app()->environment(['local', 'testing'])) {
            $this->call(DemoSeeder::class);
        }
    }
}
