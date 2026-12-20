<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Mengembalikan struktur tabel jabatan ke skema aplikasi semula
     * (kode_jabatan, nama_jabatan) dan mempertahankan kolom klasifikasi.
     */
    public function up(): void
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
                    ->update([
                        'kode_jabatan' => $baris->kodejab ?? $baris->id,
                        'nama_jabatan' => $baris->namajab,
                    ]);
            });

        Schema::table('jabatan', function (Blueprint $table) {
            $table->dropColumn(['kodejab', 'namajab']);
        });

        Schema::table('jabatan', function (Blueprint $table) {
            $table->string('kode_jabatan', 30)->nullable(false)->change();
            $table->string('nama_jabatan', 150)->nullable(false)->change();
            $table->unique('kode_jabatan');
        });
    }

    public function down(): void
    {
        Schema::table('jabatan', function (Blueprint $table) {
            $table->dropUnique(['kode_jabatan']);
        });

        Schema::table('jabatan', function (Blueprint $table) {
            $table->string('kodejab', 5)->nullable()->after('id');
            $table->string('namajab', 100)->nullable()->after('kodejab');
        });

        DB::table('jabatan')
            ->select(['id', 'kode_jabatan', 'nama_jabatan'])
            ->orderBy('id')
            ->get()
            ->each(function (object $baris): void {
                DB::table('jabatan')
                    ->where('id', $baris->id)
                    ->update([
                        'kodejab' => substr((string) $baris->kode_jabatan, 0, 5),
                        'namajab' => mb_substr((string) $baris->nama_jabatan, 0, 100),
                    ]);
            });

        Schema::table('jabatan', function (Blueprint $table) {
            $table->dropColumn(['kode_jabatan', 'nama_jabatan']);
        });
    }
};
