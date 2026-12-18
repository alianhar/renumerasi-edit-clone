<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Target dan realisasi IKU per unit kerja (cascading). Tahun mengikuti baris iku.
     */
    public function up(): void
    {
        Schema::create('iku_unit_kerja', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('iku_id')->constrained('iku')->cascadeOnDelete();
            $table->foreignUuid('unit_kerja_id')->constrained('unit_kerja')->restrictOnDelete();
            $table->decimal('target', 20, 4)->nullable();
            $table->decimal('pembilang', 20, 4)->nullable();
            $table->decimal('penyebut', 20, 4)->nullable();
            $table->decimal('realisasi', 20, 4)->nullable();
            $table->text('catatan')->nullable();
            $table->text('catatan_verifikasi')->nullable();
            $table->timestamps();

            $table->unique(['iku_id', 'unit_kerja_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iku_unit_kerja');
    }
};
