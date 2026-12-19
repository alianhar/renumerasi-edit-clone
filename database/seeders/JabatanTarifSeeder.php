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
                $jabatan = Jabatan::withTrashed()->firstOrNew(['nama_jabatan' => $row['nama_jabatan']]);

                if (! $jabatan->exists) {
                    $jabatan->fill([
                        'kode_jabatan' => $row['kode_jabatan'],
                        'nama_jabatan' => $row['nama_jabatan'],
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
     * @return list<array{kode_jabatan: string, nama_jabatan: string, grade: string, jv: string}>
     */
    private function jabatanTarif(): array
    {
        return [
            ['kode_jabatan' => 'REM-REKTOR', 'nama_jabatan' => 'Rektor', 'grade' => 'Grade 17', 'jv' => '3000.0000'],
            ['kode_jabatan' => 'REM-WAKIL-REKTOR', 'nama_jabatan' => 'Wakil Rektor', 'grade' => 'Grade 16', 'jv' => '2800.0000'],
            ['kode_jabatan' => 'REM-KEPALA-BIRO', 'nama_jabatan' => 'Kepala Biro', 'grade' => 'Grade 15', 'jv' => '2800.0000'],
            ['kode_jabatan' => 'JBT-004', 'nama_jabatan' => 'Direktur Pascasarjana', 'grade' => 'Grade 14', 'jv' => '2600.0000'],
        ];
    }
}
