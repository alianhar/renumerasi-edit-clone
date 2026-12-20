<?php

namespace Database\Seeders;

use App\Models\Jabatan;
use App\Models\JenisKepegawaian;
use App\Models\KategoriPegawai;
use App\Models\KelompokIndikator;
use App\Models\PangkatGolongan;
use App\Models\SasaranIndikator;
use App\Models\Satuan;
use App\Models\SifatKomponen;
use App\Models\SumberSistem;
use App\Models\UnitKerja;
use Database\Seeders\Concerns\ReadsSeedData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data master referensi dari database/seeders/data/*.json.
 * Idempoten: kunci alami dipakai untuk updateOrCreate, jadi isi JSON adalah sumber kebenaran.
 */
class MasterSeeder extends Seeder
{
    use ReadsSeedData;

    /** file JSON => [model, kolom kunci alami] */
    private const SOURCES = [
        'unit_kerja.json' => [UnitKerja::class, 'kode_unit'],
        'jabatan.json' => [Jabatan::class, 'kode_jabatan'],
        'pangkat_golongan.json' => [PangkatGolongan::class, 'kode'],
        'jenis_kepegawaian.json' => [JenisKepegawaian::class, 'nama'],
        'kategori_pegawai.json' => [KategoriPegawai::class, 'nama'],
        'satuan.json' => [Satuan::class, 'nama_satuan'],
        'sumber_sistem.json' => [SumberSistem::class, 'nama'],
        'kelompok_indikator.json' => [KelompokIndikator::class, 'nama'],
        'sifat_komponen.json' => [SifatKomponen::class, 'nama_komponen'],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            foreach (self::SOURCES as $file => [$model, $key]) {
                foreach ($this->readSeedData($file) as $row) {
                    $model::withTrashed()->updateOrCreate([$key => $row[$key]], $row);
                }
            }

            $kelompok = KelompokIndikator::query()->pluck('id', 'nama');

            foreach ($this->readSeedData('sasaran_indikator.json') as $row) {
                $kelompokId = $this->idFor($kelompok, $row['kelompok_indikator'], 'kelompok indikator', $row['nama']);

                SasaranIndikator::withTrashed()->updateOrCreate(
                    [
                        'kelompok_indikator_id' => $kelompokId,
                        'nama' => $row['nama'],
                    ],
                    [
                        'kelompok_indikator_id' => $kelompokId,
                        'nama' => $row['nama'],
                    ],
                );
            }
        });
    }
}
