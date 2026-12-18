<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('katalog_kegiatan', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('iku_id')->constrained('iku')->cascadeOnDelete();
            $table->string('kode_kegiatan', 50);
            $table->text('nama_kegiatan');
            $table->text('output')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['iku_id', 'kode_kegiatan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('katalog_kegiatan');
    }
};
