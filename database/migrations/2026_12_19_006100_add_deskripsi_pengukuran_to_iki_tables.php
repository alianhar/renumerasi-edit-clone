<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['iki', 'sub_iki'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                foreach ([1, 2, 3] as $n) {
                    $table->text("deskripsi_pengukuran_{$n}")->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['iki', 'sub_iki'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropColumn([
                    'deskripsi_pengukuran_1',
                    'deskripsi_pengukuran_2',
                    'deskripsi_pengukuran_3',
                ]);
            });
        }
    }
};
