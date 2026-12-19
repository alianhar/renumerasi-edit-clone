<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pangkat_golongan', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('kode', 15)->unique();
            $table->string('nama_pangkat', 100);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pangkat_golongan');
    }
};
