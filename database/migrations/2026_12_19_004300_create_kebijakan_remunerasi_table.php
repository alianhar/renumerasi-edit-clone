<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kebijakan_remunerasi', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('tahun_anggaran_id')->unique()
                ->constrained('tahun_anggaran')->restrictOnDelete();
            $table->decimal('indeks_penyesuaian_p2', 5, 2)->default(1.00);
            $table->decimal('pir', 20, 4)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kebijakan_remunerasi');
    }
};
