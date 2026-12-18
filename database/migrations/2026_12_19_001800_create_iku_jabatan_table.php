<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pivot IKU <-> jabatan (PIC IKU). level_pic: 1 = Wakil Rektor,
     * 2 = Pimpinan Unit/Dekan/Biro, 3 = Pelaksana Teknis.
     */
    public function up(): void
    {
        Schema::create('iku_jabatan', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('iku_id')->constrained('iku')->cascadeOnDelete();
            $table->foreignUuid('jabatan_id')->constrained('jabatan')->restrictOnDelete();
            $table->unsignedTinyInteger('level_pic');
            $table->timestamps();

            $table->unique(['iku_id', 'jabatan_id', 'level_pic']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iku_jabatan');
    }
};
