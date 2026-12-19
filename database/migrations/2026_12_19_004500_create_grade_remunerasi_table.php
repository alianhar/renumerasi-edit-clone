<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grade_remunerasi', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('nama', 50)->unique();
            $table->unsignedSmallInteger('nilai_min')->nullable();
            $table->unsignedSmallInteger('nilai_max')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grade_remunerasi');
    }
};
