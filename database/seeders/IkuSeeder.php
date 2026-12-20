<?php

namespace Database\Seeders;

use App\Models\Iku;
use App\Models\IkuJabatan;
use App\Models\IkuSumberSistem;
use App\Models\Jabatan;
use App\Models\KelompokIndikator;
use App\Models\SasaranIndikator;
use App\Models\Satuan;
use App\Models\SumberSistem;
use App\Models\TahunAnggaran;
use Database\Seeders\Concerns\ReadsSeedData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * 40 IKU dari SK Rektor, satu baris per tahun anggaran (2026-2029) dengan target universitas,
 * beserta PIC 1/2/3 (iku_jabatan) dan sumber sistem. Sumber: database/seeders/data/iku.json.
 */
class IkuSeeder extends Seeder
{
    use ReadsSeedData;

    public function run(): void
    {
        $tahun = TahunAnggaran::query()->pluck('id', 'tahun');
        $kelompok = KelompokIndikator::query()->pluck('id', 'nama');
        $sasaran = SasaranIndikator::query()
            ->get(['id', 'kelompok_indikator_id', 'nama'])
            ->mapWithKeys(fn (SasaranIndikator $s) => ["{$s->kelompok_indikator_id}|{$s->nama}" => $s->id]);
        $satuan = Satuan::query()->pluck('id', 'nama_satuan');
        $jabatan = Jabatan::query()->pluck('id', 'kode_jabatan');
        $sumber = SumberSistem::query()->pluck('id', 'nama');

        DB::transaction(function () use ($tahun, $kelompok, $sasaran, $satuan, $jabatan, $sumber): void {
            foreach ($this->readSeedData('iku.json') as $row) {
                $kode = $row['kode_iku'];
                $kelompokId = $this->idFor($kelompok, $row['kelompok_indikator'], 'kelompok indikator', $kode);
                $sasaranId = $this->idFor($sasaran, "{$kelompokId}|{$row['sasaran_indikator']}", 'sasaran indikator', $kode);

                foreach ($row['target'] as $year => $target) {
                    $iku = Iku::withTrashed()->updateOrCreate(
                        [
                            'tahun_anggaran_id' => $this->idFor($tahun, (int) $year, 'tahun anggaran', $kode),
                            'kode_iku' => $kode,
                        ],
                        [
                            'kelompok_indikator_id' => $kelompokId,
                            'sasaran_indikator_id' => $sasaranId,
                            'satuan_id' => $this->idFor($satuan, $row['satuan'], 'satuan', $kode),
                            'indikator_sasaran_program' => $row['indikator_sasaran_program'],
                            'deskripsi_indikator_sasaran_program' => $row['deskripsi_indikator_sasaran_program'],
                            'formula_perhitungan' => $row['formula_perhitungan'],
                            'polaritas' => $row['polaritas'],
                            'periode_waktu' => $row['periode_waktu'],
                            'status' => $row['status'],
                            'target' => $target,
                            'catatan' => $row['catatan'],
                        ],
                    );

                    foreach ($row['pic'] as $level => $kodeJabatan) {
                        foreach ($kodeJabatan as $kodeJbt) {
                            IkuJabatan::firstOrCreate([
                                'iku_id' => $iku->id,
                                'jabatan_id' => $this->idFor($jabatan, $kodeJbt, 'jabatan', $kode),
                                'level_pic' => (int) $level,
                            ]);
                        }
                    }

                    foreach ($row['sumber_sistem'] as $nama) {
                        IkuSumberSistem::firstOrCreate([
                            'iku_id' => $iku->id,
                            'sumber_sistem_id' => $this->idFor($sumber, $nama, 'sumber sistem', $kode),
                        ]);
                    }
                }
            }
        });
    }
}
