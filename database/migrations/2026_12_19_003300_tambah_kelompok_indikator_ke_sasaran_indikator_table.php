<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Menambahkan relasi kelompok_indikator_id pada sasaran_indikator (1-ke-banyak)
     * dan mengubah kunci unik dari (nama) menjadi (kelompok_indikator_id, nama)
     * agar sasaran yang sama dapat hadir di lebih dari satu kelompok indikator.
     */
    public function up(): void
    {
        Schema::table('sasaran_indikator', function (Blueprint $table) {
            $table->foreignUuid('kelompok_indikator_id')
                ->nullable()
                ->after('id')
                ->constrained('kelompok_indikator')
                ->restrictOnDelete();
            $table->dropUnique(['nama']);
        });

        // Backfill data lama: bila satu sasaran dipakai lintas kelompok di tabel iku,
        // pecah per kelompok agar setiap IKU menunjuk sasaran pada kelompok yang sama.
        $tanpaKelompok = DB::table('sasaran_indikator')
            ->whereNull('kelompok_indikator_id')
            ->get(['id', 'nama', 'created_at', 'updated_at', 'deleted_at']);

        if ($tanpaKelompok->isNotEmpty()) {
            $defaultKelompokId = DB::table('kelompok_indikator')->orderBy('nama')->value('id');
            $sekarang = now();

            foreach ($tanpaKelompok as $sasaran) {
                $daftarKelompok = DB::table('iku')
                    ->where('sasaran_indikator_id', $sasaran->id)
                    ->distinct()
                    ->orderBy('kelompok_indikator_id')
                    ->pluck('kelompok_indikator_id')
                    ->all();

                $kelompokPertama = $daftarKelompok[0] ?? $defaultKelompokId;

                if ($kelompokPertama === null) {
                    continue;
                }

                DB::table('sasaran_indikator')
                    ->where('id', $sasaran->id)
                    ->update(['kelompok_indikator_id' => $kelompokPertama]);

                foreach (array_slice($daftarKelompok, 1) as $kelompokLain) {
                    $idBaru = (string) Str::uuid7();

                    DB::table('sasaran_indikator')->insert([
                        'id' => $idBaru,
                        'kelompok_indikator_id' => $kelompokLain,
                        'nama' => $sasaran->nama,
                        'created_at' => $sasaran->created_at ?? $sekarang,
                        'updated_at' => $sekarang,
                        'deleted_at' => $sasaran->deleted_at,
                    ]);

                    DB::table('iku')
                        ->where('sasaran_indikator_id', $sasaran->id)
                        ->where('kelompok_indikator_id', $kelompokLain)
                        ->update(['sasaran_indikator_id' => $idBaru]);
                }
            }
        }

        Schema::table('sasaran_indikator', function (Blueprint $table) {
            if (! DB::table('sasaran_indikator')->whereNull('kelompok_indikator_id')->exists()) {
                $table->uuid('kelompok_indikator_id')->nullable(false)->change();
            }

            $table->unique(['kelompok_indikator_id', 'nama']);
        });
    }

    public function down(): void
    {
        Schema::table('sasaran_indikator', function (Blueprint $table) {
            $table->dropUnique(['kelompok_indikator_id', 'nama']);
            $table->dropForeign(['kelompok_indikator_id']);
            $table->dropColumn('kelompok_indikator_id');
        });

        // Gabungkan kembali nama sasaran yang sempat dipecah per kelompok sebelum pasang unique(nama).
        $grup = DB::table('sasaran_indikator')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get(['id', 'nama'])
            ->groupBy('nama');

        foreach ($grup as $baris) {
            if ($baris->count() <= 1) {
                continue;
            }

            $utamaId = $baris->first()->id;
            $duplikatIds = $baris->slice(1)->pluck('id')->all();

            DB::table('iku')
                ->whereIn('sasaran_indikator_id', $duplikatIds)
                ->update(['sasaran_indikator_id' => $utamaId]);

            DB::table('sasaran_indikator')
                ->whereIn('id', $duplikatIds)
                ->delete();
        }

        Schema::table('sasaran_indikator', function (Blueprint $table) {
            $table->unique('nama');
        });
    }
};
