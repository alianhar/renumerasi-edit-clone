<?php

namespace Database\Seeders;

use App\Models\GradeRemunerasi;
use App\Models\Jabatan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class JabatanTarifSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $this->call(GradeRemunerasiSeeder::class);

            foreach ($this->jabatanTarif() as $row) {
                $grade = GradeRemunerasi::query()->where('nama', $row['grade'])->firstOrFail();
                $jabatan = Jabatan::withTrashed()->firstOrNew(['namajab' => $row['namajab']]);

                if (! $jabatan->exists) {
                    $jabatan->fill([
                        'kodejab' => $row['kodejab'],
                        'namajab' => $row['namajab'],
                        'grade_remunerasi_id' => $grade->id,
                        'jv' => $row['jv'],
                    ])->save();
                } elseif ($jabatan->grade_remunerasi_id === null && $jabatan->jv === null) {
                    $jabatan->update([
                        'grade_remunerasi_id' => $grade->id,
                        'jv' => $row['jv'],
                    ]);
                }

                if ($jabatan->trashed()) {
                    $jabatan->restore();
                }
            }
        });
    }

    /**
     * The old tariff rows were split by actor; the unified job master stores each role once.
     *
     * @return list<array{kodejab: string, namajab: string, grade: string, jv: string}>
     */
    private function jabatanTarif(): array
    {
        return [
            ['kodejab' => 'REKTR', 'namajab' => 'Rektor', 'grade' => 'Grade 17', 'jv' => '3000.0000'],
            ['kodejab' => 'WREKT', 'namajab' => 'Wakil Rektor', 'grade' => 'Grade 16', 'jv' => '2800.0000'],
            ['kodejab' => 'KABIR', 'namajab' => 'Kepala Biro', 'grade' => 'Grade 15', 'jv' => '2800.0000'],
            ['kodejab' => 'J004', 'namajab' => 'Direktur Pascasarjana', 'grade' => 'Grade 14', 'jv' => '2600.0000'],
        ];
    }
}
