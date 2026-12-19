<?php

namespace Database\Seeders;

use App\Models\GradeRemunerasi;
use Illuminate\Database\Seeder;

class GradeRemunerasiSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['nama' => 'Grade 10', 'nilai_min' => 10, 'nilai_max' => 10],
            ['nama' => 'Grade 11', 'nilai_min' => 11, 'nilai_max' => 11],
            ['nama' => 'Grade 13', 'nilai_min' => 13, 'nilai_max' => 13],
            ['nama' => 'Grade 14', 'nilai_min' => 14, 'nilai_max' => 14],
            ['nama' => 'Grade 15', 'nilai_min' => 15, 'nilai_max' => 15],
            ['nama' => 'Grade 16', 'nilai_min' => 16, 'nilai_max' => 16],
            ['nama' => 'Grade 17', 'nilai_min' => 17, 'nilai_max' => 17],
        ] as $grade) {
            $item = GradeRemunerasi::withTrashed()->firstOrNew(['nama' => $grade['nama']]);

            if (! $item->exists) {
                $item->fill([
                    'nilai_min' => $grade['nilai_min'],
                    'nilai_max' => $grade['nilai_max'],
                ])->save();
            } elseif ($item->trashed()) {
                $item->restore();
            }
        }
    }
}
