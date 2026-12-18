<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sistem bukti IKI. Melekat ke IKI (sub_iki_id null) atau ke sub IKI tertentu.
     */
    public function up(): void
    {
        Schema::create('iki_sistem_bukti', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('iki_id')->nullable()->constrained('iki')->cascadeOnDelete();
            $table->foreignUuid('sub_iki_id')->nullable()->constrained('sub_iki')->cascadeOnDelete();
            $table->foreignUuid('sumber_sistem_id')->constrained('sumber_sistem')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iki_sistem_bukti');
    }
};
