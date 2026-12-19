<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    private const KRITERIA_GABUNGAN = 'Kehadiran fisik 100% tanpa keterlambatan atau ketidakhadiran tanpa keterangan dalam satu tahun (kecuali alasan sakit/dispensasi resmi), serta indeks kepuasan layanan dari pengguna (mahasiswa, dosen, atau unit/mitra lain) mencapai standar yang ditetapkan unit tanpa komplain layanan yang terbukti: • Skor kepuasan & kehadiran >= 80% = 30% • Skor kepuasan & kehadiran 70% - 79,9% = 20% • Skor kepuasan & kehadiran < 70% = 10%';

    /**
     * Gabungkan Sub IKI Tendik (IKI-2A & IKI-2B) ke klaster mandiri IKI-2
     * agar skema Tendik menjadi murni 5 klaster tanpa Sub IKI.
     */
    public function up(): void
    {
        DB::transaction(function (): void {
            $waktu = now();
            $sifatWajibId = DB::table('sifat_komponen')
                ->where('nama_komponen', 'Wajib')
                ->whereNull('deleted_at')
                ->value('id');

            $daftarIki2 = DB::table('iki')
                ->where('aktor', 'tendik')
                ->where('kode', 'IKI-2')
                ->whereNull('deleted_at')
                ->get(['id', 'kriteria', 'sifat_komponen_id', 'label_pengukuran_1']);

            foreach ($daftarIki2 as $iki) {
                $subIds = DB::table('sub_iki')
                    ->where('iki_id', $iki->id)
                    ->whereNull('deleted_at')
                    ->pluck('id')
                    ->all();

                if ($subIds === []) {
                    continue;
                }

                $perubahan = ['updated_at' => $waktu];

                if ($iki->kriteria === null || trim((string) $iki->kriteria) === '') {
                    $perubahan['kriteria'] = self::KRITERIA_GABUNGAN;
                }

                if ($iki->sifat_komponen_id === null && $sifatWajibId !== null) {
                    $perubahan['sifat_komponen_id'] = $sifatWajibId;
                }

                if ($iki->label_pengukuran_1 === null) {
                    $perubahan['label_pengukuran_1'] = 'Skor kepuasan & kehadiran >= 80%';
                    $perubahan['nilai_pengukuran_1_min'] = 80;
                    $perubahan['nilai_pengukuran_1_max'] = 100;
                    $perubahan['skor_pengukuran_1'] = 30.00;

                    $perubahan['label_pengukuran_2'] = 'Skor kepuasan & kehadiran 70% - 79,9%';
                    $perubahan['nilai_pengukuran_2_min'] = 70;
                    $perubahan['nilai_pengukuran_2_max'] = 79.99;
                    $perubahan['skor_pengukuran_2'] = 20.00;

                    $perubahan['label_pengukuran_3'] = 'Skor kepuasan & kehadiran < 70%';
                    $perubahan['nilai_pengukuran_3_min'] = 0;
                    $perubahan['nilai_pengukuran_3_max'] = 69.99;
                    $perubahan['skor_pengukuran_3'] = 10.00;
                }

                DB::table('iki')
                    ->where('id', $iki->id)
                    ->update($perubahan);

                // Pindahkan sistem bukti dari sub IKI ke tingkat klaster (sub_iki_id = null) tanpa duplikat.
                $sumberDariSub = DB::table('iki_sistem_bukti')
                    ->whereIn('sub_iki_id', $subIds)
                    ->distinct()
                    ->pluck('sumber_sistem_id')
                    ->all();

                if ($sumberDariSub !== []) {
                    $sumberSudahAda = DB::table('iki_sistem_bukti')
                        ->where('iki_id', $iki->id)
                        ->whereNull('sub_iki_id')
                        ->pluck('sumber_sistem_id')
                        ->all();

                    $sumberBaru = array_values(array_diff($sumberDariSub, $sumberSudahAda));
                    $barisBaru = [];

                    foreach ($sumberBaru as $sumberId) {
                        $barisBaru[] = [
                            'id' => (string) Str::uuid7(),
                            'iki_id' => $iki->id,
                            'sub_iki_id' => null,
                            'sumber_sistem_id' => $sumberId,
                            'created_at' => $waktu,
                            'updated_at' => $waktu,
                        ];
                    }

                    if ($barisBaru !== []) {
                        DB::table('iki_sistem_bukti')->insert($barisBaru);
                    }
                }
            }

            // Soft-delete seluruh sub IKI milik Tendik.
            DB::table('sub_iki')
                ->where('aktor', 'tendik')
                ->whereNull('deleted_at')
                ->update([
                    'deleted_at' => $waktu,
                    'updated_at' => $waktu,
                ]);
        });
    }

    public function down(): void
    {
        DB::transaction(function (): void {
            $waktu = now();

            DB::table('sub_iki')
                ->where('aktor', 'tendik')
                ->whereNotNull('deleted_at')
                ->update([
                    'deleted_at' => null,
                    'updated_at' => $waktu,
                ]);
        });
    }
};
