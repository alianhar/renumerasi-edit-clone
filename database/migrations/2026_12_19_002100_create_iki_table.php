<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * IKI (klaster). Kolom opsional mengikuti note.txt; dipakai bila IKI tidak punya sub IKI.
     * bobot dan skor_pengukuran_N dalam persen (80 = 80%).
     */
    public function up(): void
    {
        Schema::create('iki', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('kode', 20);
            $table->string('klaster')->nullable();
            $table->text('kriteria')->nullable();
            $table->decimal('bobot', 5, 2)->nullable();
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

            $table->unique(['aktor', 'kode']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iki');
    }
};
