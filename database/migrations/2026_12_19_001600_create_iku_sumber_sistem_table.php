<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pivot IKU <-> sumber sistem (sumber data IKU).
     */
    public function up(): void
    {
        Schema::create('iku_sumber_sistem', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('iku_id')->constrained('iku')->cascadeOnDelete();
            $table->foreignUuid('sumber_sistem_id')->constrained('sumber_sistem')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['iku_id', 'sumber_sistem_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iku_sumber_sistem');
    }
};
