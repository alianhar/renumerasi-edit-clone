<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('app_setting', function (Blueprint $table): void {
            $table->decimal('bkd_min_total_sks', 5, 2)->default(12);
            $table->decimal('bkd_max_total_sks', 5, 2)->default(16);
            $table->decimal('bkd_min_pendidikan_sks', 5, 2)->default(3);
            $table->decimal('bkd_min_penelitian_sks', 5, 2)->default(2);
            $table->decimal('bkd_min_pkm_sks', 5, 2)->default(1);
            $table->decimal('bkd_min_penunjang_sks', 5, 2)->default(1);
            $table->decimal('bkd_dm_min_dik_lit_sks', 5, 2)->default(9);
        });
    }

    public function down(): void
    {
        Schema::table('app_setting', function (Blueprint $table): void {
            $table->dropColumn([
                'bkd_min_total_sks',
                'bkd_max_total_sks',
                'bkd_min_pendidikan_sks',
                'bkd_min_penelitian_sks',
                'bkd_min_pkm_sks',
                'bkd_min_penunjang_sks',
                'bkd_dm_min_dik_lit_sks',
            ]);
        });
    }
};
