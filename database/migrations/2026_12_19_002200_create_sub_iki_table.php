<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sub IKI (komponen A/B dari satu klaster IKI). bobot dan skor dalam persen.
     */
    public function up(): void
    {
        Schema::create('sub_iki', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('iki_id')->constrained('iki')->cascadeOnDelete();
            $table->string('kode', 20);
            $table->string('klaster');
            $table->text('kriteria');
            $table->decimal('bobot', 5, 2);
            $table->string('aktor', 20)->nullable();
            $table->foreignUuid('sifat_komponen_id')->nullable()->constrained('sifat_komponen')->restrictOnDelete();

            foreach ([1, 2, 3] as $n) {
                $table->string("label_pengukuran_{$n}")->nullable();
                $table->decimal("nilai_pengukuran_{$n}_max", 20, 4)->nullable();
                $table->decimal("nilai_pengukuran_{$n}_min", 20, 4)->nullable();
                $table->decimal("skor_pengukuran_{$n}", 5, 2)->nullable();
            }

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['iki_id', 'kode']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sub_iki');
    }
};
