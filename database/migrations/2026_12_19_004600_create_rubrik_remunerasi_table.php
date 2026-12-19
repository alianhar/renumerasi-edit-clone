<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rubrik_remunerasi', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('kebijakan_remunerasi_id')
                ->constrained('kebijakan_remunerasi')->cascadeOnDelete();
            $table->foreignUuid('jabatan_remunerasi_id')
                ->constrained('jabatan_remunerasi')->restrictOnDelete();
            $table->foreignUuid('grade_remunerasi_id')
                ->constrained('grade_remunerasi')->restrictOnDelete();
            $table->decimal('nilai_jv', 20, 4)->nullable();
            $table->decimal('p2_maks_pengali', 3, 2)->default(1.50);
            $table->decimal('p2_200_min_skor', 5, 2)->nullable();
            $table->text('p2_200_syarat')->nullable();
            $table->text('target_iki_3a')->nullable();
            $table->string('ketentuan_bkd', 255)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(
                ['kebijakan_remunerasi_id', 'jabatan_remunerasi_id', 'grade_remunerasi_id'],
                'rubrik_remunerasi_kebijakan_jabatan_grade_unique',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rubrik_remunerasi');
    }
};
