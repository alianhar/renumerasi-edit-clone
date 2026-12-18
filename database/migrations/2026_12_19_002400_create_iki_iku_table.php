<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pemetaan kode IKU <-> IKI (kontribusi IKI terhadap IKU).
     */
    public function up(): void
    {
        Schema::create('iki_iku', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('iki_id')->constrained('iki')->cascadeOnDelete();
            $table->foreignUuid('iku_id')->constrained('iku')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['iki_id', 'iku_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iki_iku');
    }
};
