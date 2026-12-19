<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jabatan', function (Blueprint $table): void {
            $table->foreignUuid('grade_remunerasi_id')->nullable()
                ->after('nama_jabatan')
                ->constrained('grade_remunerasi')
                ->restrictOnDelete();
            $table->decimal('jv', 20, 4)->nullable()->after('grade_remunerasi_id');
        });
    }

    public function down(): void
    {
        Schema::table('jabatan', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('grade_remunerasi_id');
            $table->dropColumn('jv');
        });
    }
};
