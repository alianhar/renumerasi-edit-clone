<?php

namespace Database\Seeders;

use App\Models\DokumenBukti;
use App\Models\Iku;
use App\Models\IkuUnitKerja;
use App\Models\KatalogKegiatan;
use App\Models\TahunAnggaran;
use App\Models\UnitKerja;
use App\Models\User;
use App\Models\Verifikator;
use Database\Seeders\Concerns\ResolvesSeedPassword;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data contoh untuk mencoba tampilan (HANYA local/testing). Semua data fiktif.
 * Deterministik (seed acak tetap) dan idempoten.
 */
class DemoSeeder extends Seeder
{
    use ResolvesSeedPassword;

    private const UNIT_PER_IKU = 3;

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('DemoSeeder dilewati: hanya untuk environment local/testing.');

            return;
        }

        mt_srand(TahunAnggaranSeeder::TAHUN_AKTIF);

        $this->seedUsers();
        $this->seedIkuTahunAktif();
    }

    private function seedUsers(): void
    {
        $password = $this->seedPassword();

        foreach ([1, 2, 3] as $n) {
            User::firstOrCreate(
                ['username' => "pegawai{$n}"],
                [
                    'name' => "Pegawai Contoh {$n}",
                    'email' => "pegawai{$n}@contoh.test",
                    'password' => $password,
                    'role' => User::ROLE_PEGAWAI,
                    'email_verified_at' => now(),
                ],
            );
        }
    }

    private function seedIkuTahunAktif(): void
    {
        $tahun = TahunAnggaran::query()->where('tahun', TahunAnggaranSeeder::TAHUN_AKTIF)->firstOrFail();
        $units = UnitKerja::query()->orderBy('sub_komponen')->pluck('id')->values();
        $ikus = Iku::query()
            ->where('tahun_anggaran_id', $tahun->id)
            ->orderBy('kode_iku')
            ->get(['id', 'kode_iku', 'target', 'realisasi']);

        DB::transaction(function () use ($units, $ikus): void {
            foreach ($ikus as $i => $iku) {
                $target = (float) $iku->target;

                if ($iku->realisasi === null) {
                    $iku->update(['realisasi' => round($target * mt_rand(60, 110) / 100, 4)]);
                }

                $unitIds = collect(range(0, self::UNIT_PER_IKU - 1))
                    ->map(fn (int $k) => $units[($i * self::UNIT_PER_IKU + $k) % $units->count()]);

                foreach ($unitIds as $unitId) {
                    $targetUnit = round($target / self::UNIT_PER_IKU, 4);
                    IkuUnitKerja::firstOrCreate(
                        ['iku_id' => $iku->id, 'unit_kerja_id' => $unitId],
                        ['target' => $targetUnit, 'realisasi' => round($targetUnit * mt_rand(60, 110) / 100, 4)],
                    );
                }

                Verifikator::firstOrCreate(['iku_id' => $iku->id, 'unit_kerja_id' => $unitIds->first()]);

                foreach ([1, 2] as $k) {
                    KatalogKegiatan::firstOrCreate(
                        ['iku_id' => $iku->id, 'kode_kegiatan' => sprintf('KEG-%02d', $k)],
                        ['nama_kegiatan' => "Kegiatan contoh {$k} untuk {$iku->kode_iku}", 'output' => 'Output contoh'],
                    );
                }

                DokumenBukti::firstOrCreate([
                    'iku_id' => $iku->id,
                    'nama_dokumen' => "Laporan capaian {$iku->kode_iku} (contoh)",
                ]);
            }
        });
    }
}
