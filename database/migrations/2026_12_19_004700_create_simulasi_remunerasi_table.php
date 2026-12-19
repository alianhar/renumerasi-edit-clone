<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('simulasi_remunerasi', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignUuid('tahun_anggaran_id')->constrained('tahun_anggaran')->restrictOnDelete();
            $table->foreignUuid('rubrik_remunerasi_id')->constrained('rubrik_remunerasi')->restrictOnDelete();
            $table->string('nama_skenario', 120);
            $table->string('aktor', 20);
            $table->string('nama_jabatan', 150);
            $table->string('grade', 40);
            $table->json('isian_iki');
            $table->json('hasil');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'created_at'], 'simulasi_remunerasi_user_created_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('simulasi_remunerasi');
    }
};
