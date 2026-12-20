<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bkd_semester', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('profile_pegawai_id')->constrained('profile_pegawai')->restrictOnDelete();
            $table->foreignUuid('tahun_anggaran_id')->constrained('tahun_anggaran')->restrictOnDelete();
            $table->unsignedTinyInteger('semester');
            $table->string('klasifikasi_dosen', 30);
            $table->decimal('sks_pendidikan', 5, 2);
            $table->decimal('sks_penelitian', 5, 2);
            $table->decimal('sks_pkm', 5, 2);
            $table->decimal('sks_penunjang', 5, 2);
            $table->decimal('total_sks', 5, 2);
            $table->string('status', 20);
            $table->json('ketentuan_snapshot');
            $table->timestamps();

            $table->unique(['profile_pegawai_id', 'tahun_anggaran_id', 'semester'], 'bkd_semester_pegawai_tahun_semester_unique');
            $table->index(['tahun_anggaran_id', 'semester', 'status'], 'bkd_semester_tahun_semester_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bkd_semester');
    }
};
