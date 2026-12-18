<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * IKU per tahun anggaran (satu baris per kode_iku per tahun), mengikuti note.txt.
     * Target/realisasi di sini = level universitas; level unit ada di iku_unit_kerja.
     */
    public function up(): void
    {
        Schema::create('iku', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tahun_anggaran_id')->constrained('tahun_anggaran')->restrictOnDelete();
            $table->foreignUuid('kelompok_indikator_id')->constrained('kelompok_indikator')->restrictOnDelete();
            $table->foreignUuid('sasaran_indikator_id')->constrained('sasaran_indikator')->restrictOnDelete();
            $table->foreignUuid('satuan_id')->constrained('satuan')->restrictOnDelete();
            $table->string('kode_iku', 30);
            $table->text('indikator_sasaran_program');
            $table->text('deskripsi_indikator_sasaran_program')->nullable();
            $table->text('formula_perhitungan')->nullable();
            $table->string('polaritas', 10)->default('naik');
            $table->string('periode_waktu', 20)->default('triwulan');
            $table->string('status', 20)->default('aktif')->index();
            $table->decimal('target', 20, 4)->nullable();
            $table->decimal('pembilang', 20, 4)->nullable();
            $table->text('deskripsi_pembilang')->nullable();
            $table->decimal('penyebut', 20, 4)->nullable();
            $table->text('deskripsi_penyebut')->nullable();
            $table->decimal('realisasi', 20, 4)->nullable();
            $table->text('catatan')->nullable();
            $table->text('catatan_verifikasi')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Daftar IKU selalu difilter per tahun lebih dulu, lalu kode.
            $table->unique(['tahun_anggaran_id', 'kode_iku']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iku');
    }
};
