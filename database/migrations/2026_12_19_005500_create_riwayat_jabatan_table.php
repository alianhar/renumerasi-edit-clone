<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_jabatan', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('profile_pegawai_id')->constrained('profile_pegawai')->cascadeOnDelete();
            $table->foreignUuid('jabatan_id')->constrained('jabatan')->restrictOnDelete();
            $table->date('tmt_mulai');
            $table->date('tmt_selesai')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['profile_pegawai_id', 'is_active'], 'riwayat_jabatan_pegawai_aktif_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_jabatan');
    }
};
