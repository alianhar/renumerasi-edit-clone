<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menyesuaikan jabatan dengan struktur simpra.mstjabatan
     * (kodejab, namajab, klasifikasi), tetap memakai konvensi Laravel:
     * UUID primary key, timestamps, soft delete, serta kolom remunerasi (grade_remunerasi_id, jv).
     */
    public function up(): void
    {
        Schema::table('jabatan', function (Blueprint $table) {
            $table->dropUnique(['kode_jabatan']);
        });

        Schema::table('jabatan', function (Blueprint $table) {
            $table->string('kodejab', 5)->nullable()->after('id');
            $table->string('namajab', 100)->nullable()->after('kodejab');
            $table->string('klasifikasi', 50)->nullable()->after('namajab');
        });

        // Pertahankan data lama: JBT-001 -> J001, nama dipotong sesuai batas kolom sumber.
        DB::table('jabatan')
            ->select(['id', 'kode_jabatan', 'nama_jabatan'])
            ->orderBy('id')
            ->get()
            ->each(function (object $baris): void {
                $kode = trim((string) ($baris->kode_jabatan ?? ''));
                $kodeBaru = null;
                if ($kode !== '') {
                    if (preg_match('/^JBT-(\d+)$/i', $kode, $cocok)) {
                        $kodeBaru = 'J'.str_pad($cocok[1], 3, '0', STR_PAD_LEFT);
                    } else {
                        $kodeBaru = substr($kode, 0, 5);
                    }
                }
                $nama = $baris->nama_jabatan !== null
                    ? mb_substr((string) $baris->nama_jabatan, 0, 100)
                    : null;

                DB::table('jabatan')
                    ->where('id', $baris->id)
                    ->update(['kodejab' => $kodeBaru, 'namajab' => $nama]);
            });

        Schema::table('jabatan', function (Blueprint $table) {
            $table->dropColumn(['kode_jabatan', 'nama_jabatan']);
        });
    }

    public function down(): void
    {
        Schema::table('jabatan', function (Blueprint $table) {
            $table->string('kode_jabatan', 30)->nullable()->after('id');
            $table->string('nama_jabatan', 150)->nullable()->after('kode_jabatan');
        });

        DB::table('jabatan')
            ->select(['id', 'kodejab', 'namajab'])
            ->orderBy('id')
            ->get()
            ->each(function (object $baris): void {
                DB::table('jabatan')
                    ->where('id', $baris->id)
                    ->update(['kode_jabatan' => $baris->kodejab, 'nama_jabatan' => $baris->namajab]);
            });

        Schema::table('jabatan', function (Blueprint $table) {
            $table->dropColumn(['kodejab', 'namajab', 'klasifikasi']);
            $table->unique('kode_jabatan');
        });
    }
};
