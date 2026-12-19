<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jabatan_remunerasi', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('aktor', 20);
            $table->string('nama_jabatan', 150);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['aktor', 'nama_jabatan'], 'jabatan_remunerasi_aktor_nama_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jabatan_remunerasi');
    }
};
