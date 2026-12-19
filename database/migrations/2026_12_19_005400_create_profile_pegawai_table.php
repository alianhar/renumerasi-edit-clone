<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profile_pegawai', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->foreignUuid('unor_id')->constrained('unor')->restrictOnDelete();
            $table->foreignUuid('jabatan_id')->nullable()->constrained('jabatan')->restrictOnDelete();
            $table->foreignUuid('pangkat_golongan_id')->nullable()->constrained('pangkat_golongan')->restrictOnDelete();
            $table->foreignUuid('jenis_kepegawaian_id')->constrained('jenis_kepegawaian')->restrictOnDelete();
            $table->foreignUuid('kategori_pegawai_id')->constrained('kategori_pegawai')->restrictOnDelete();
            $table->foreignUuid('unit_kerja_id')->nullable()->constrained('unit_kerja')->restrictOnDelete();
            $table->uuid('atasan_id')->nullable();
            $table->string('nip', 30)->unique();
            $table->string('nama', 150);
            $table->string('instansi', 150)->default('Kementerian Agama');
            $table->string('gelar_depan', 50)->nullable();
            $table->string('gelar_belakang', 100)->nullable();
            $table->string('tempat_lahir', 100)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->string('jenis_kelamin', 1)->nullable();
            $table->date('tmt_cpns')->nullable();
            $table->date('tmt_pns')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('atasan_id')->references('id')->on('profile_pegawai')->nullOnDelete();
            $table->index('unor_id');
            $table->index('atasan_id');
            $table->index('nama');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profile_pegawai');
    }
};
