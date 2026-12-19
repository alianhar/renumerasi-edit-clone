<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_setting', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('setting_key', 30)->unique();
            $table->decimal('pir', 20, 4)->nullable();
            $table->decimal('p2_plafon_persen', 5, 2)->default(200);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_setting');
    }
};
