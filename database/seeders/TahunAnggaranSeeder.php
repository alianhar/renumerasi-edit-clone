<?php

namespace Database\Seeders;

use App\Models\TahunAnggaran;
use Illuminate\Database\Seeder;

class TahunAnggaranSeeder extends Seeder
{
    /** Periode SK Rektor tentang IKU UINSU. */
    public const TAHUN = [2026, 2027, 2028, 2029];

    public const TAHUN_AKTIF = 2026;

    public function run(): void
    {
        foreach (self::TAHUN as $tahun) {
            // firstOrCreate: status aktif/terkunci yang sudah diatur admin tidak ditimpa.
            TahunAnggaran::firstOrCreate(
                ['tahun' => $tahun],
                ['aktif' => $tahun === self::TAHUN_AKTIF, 'terkunci' => false],
            );
        }
    }
}
