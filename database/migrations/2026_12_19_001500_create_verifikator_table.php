<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pivot IKU <-> unit kerja verifikator (sumber data IKU).
     */
    public function up(): void
    {
        Schema::create('verifikator', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('iku_id')->constrained('iku')->cascadeOnDelete();
            $table->foreignUuid('unit_kerja_id')->constrained('unit_kerja')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['iku_id', 'unit_kerja_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verifikator');
    }
};
