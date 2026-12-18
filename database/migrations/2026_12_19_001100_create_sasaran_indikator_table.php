<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sasaran / Indikator Induk KONKIN.
     * Tanpa kelompok_indikator_id: di SK Rektor satu sasaran dipakai lintas kelompok,
     * jadi kelompok disimpan di tabel iku.
     */
    public function up(): void
    {
        Schema::create('sasaran_indikator', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nama')->unique();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sasaran_indikator');
    }
};
