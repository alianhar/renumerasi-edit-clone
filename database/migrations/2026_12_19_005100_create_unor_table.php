<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unor', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('kode', 30)->unique();
            $table->string('nama', 200);
            $table->string('jenis_unor', 80);
            $table->unsignedTinyInteger('level')->default(1);
            $table->uuid('parent_id')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('parent_id')->references('id')->on('unor')->restrictOnDelete();
            $table->index('parent_id');
            $table->index('level');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unor');
    }
};
