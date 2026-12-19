<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $this->migratePir();

        Schema::table('simulasi_remunerasi', function (Blueprint $table): void {
            $table->foreignUuid('jabatan_id')->nullable()
                ->after('tahun_anggaran_id')
                ->constrained('jabatan')
                ->nullOnDelete();
            $table->uuid('rubrik_remunerasi_id')->nullable()->change();
        });

        $this->migrateJabatanAndSimulation();
    }

    public function down(): void
    {
        if (DB::table('simulasi_remunerasi')->whereNull('rubrik_remunerasi_id')->exists()) {
            throw new RuntimeException('Rollback dibatalkan: simulasi baru sudah memakai jabatan master dan tidak memiliki rubrik lama.');
        }

        Schema::table('simulasi_remunerasi', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('jabatan_id');
            $table->foreignId('rubrik_remunerasi_id')->nullable(false)->change();
        });
    }

    private function migratePir(): void
    {
        $nilaiPir = DB::table('kebijakan_remunerasi')
            ->whereNotNull('pir')
            ->distinct()
            ->pluck('pir')
            ->unique()
            ->values();

        DB::table('app_setting')->insertOrIgnore([
            'id' => (string) Str::uuid7(),
            'setting_key' => 'global',
            'pir' => $nilaiPir->count() === 1 && (float) $nilaiPir->first() <= 100000
                ? $nilaiPir->first()
                : null,
            'p2_plafon_persen' => '200.00',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function migrateJabatanAndSimulation(): void
    {
        $rubrik = DB::table('rubrik_remunerasi')
            ->join('jabatan_remunerasi', 'jabatan_remunerasi.id', '=', 'rubrik_remunerasi.jabatan_remunerasi_id')
            ->select([
                'rubrik_remunerasi.grade_remunerasi_id',
                'rubrik_remunerasi.nilai_jv',
                'jabatan_remunerasi.nama_jabatan',
            ])
            ->whereNull('rubrik_remunerasi.deleted_at')
            ->whereNull('jabatan_remunerasi.deleted_at')
            ->orderBy('jabatan_remunerasi.nama_jabatan')
            ->get();

        foreach ($rubrik as $baris) {
            $jabatan = $this->cariAtauBuatJabatan($baris->nama_jabatan);

            if ($jabatan->grade_remunerasi_id !== null
                && ($jabatan->grade_remunerasi_id !== $baris->grade_remunerasi_id
                    || (string) $jabatan->jv !== (string) $baris->nilai_jv)) {
                throw new RuntimeException("Migrasi remunerasi: data grade/JV jabatan '{$baris->nama_jabatan}' tidak konsisten.");
            }

            DB::table('jabatan')->where('id', $jabatan->id)->update([
                'grade_remunerasi_id' => $baris->grade_remunerasi_id,
                'jv' => $baris->nilai_jv,
                'updated_at' => now(),
            ]);
        }

        $pemetaan = DB::table('rubrik_remunerasi')
            ->join('jabatan_remunerasi', 'jabatan_remunerasi.id', '=', 'rubrik_remunerasi.jabatan_remunerasi_id')
            ->join('jabatan', 'jabatan.nama_jabatan', '=', 'jabatan_remunerasi.nama_jabatan')
            ->pluck('jabatan.id', 'rubrik_remunerasi.id');

        foreach ($pemetaan as $rubrikId => $jabatanId) {
            DB::table('simulasi_remunerasi')
                ->where('rubrik_remunerasi_id', $rubrikId)
                ->update(['jabatan_id' => $jabatanId]);
        }
    }

    private function cariAtauBuatJabatan(string $nama): object
    {
        $daftar = DB::table('jabatan')->where('nama_jabatan', $nama)->get(['id', 'grade_remunerasi_id', 'jv']);

        if ($daftar->count() > 1) {
            throw new RuntimeException("Migrasi remunerasi: nama jabatan '{$nama}' terduplikasi; rapikan master jabatan terlebih dahulu.");
        }
        if ($daftar->isNotEmpty()) {
            return $daftar->first();
        }

        $kode = 'REM-'.Str::upper(Str::slug($nama));
        if (DB::table('jabatan')->where('kode_jabatan', $kode)->exists()) {
            throw new RuntimeException("Migrasi remunerasi: kode jabatan '{$kode}' sudah dipakai untuk nama lain.");
        }

        $id = (string) Str::uuid7();
        DB::table('jabatan')->insert([
            'id' => $id,
            'kode_jabatan' => $kode,
            'nama_jabatan' => $nama,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return (object) ['id' => $id, 'grade_remunerasi_id' => null, 'jv' => null];
    }
};
