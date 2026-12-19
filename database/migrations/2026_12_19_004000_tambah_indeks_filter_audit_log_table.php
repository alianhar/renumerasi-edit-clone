<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambah indeks komposit pada audit_log agar filter kombinasi (rentang tanggal + aksi / entitas / user)
     * di halaman Riwayat Aktivitas selalu memakai Index Range Scan tanpa filesort.
     */
    public function up(): void
    {
        Schema::table('audit_log', function (Blueprint $table) {
            $table->index(['aksi', 'created_at'], 'audit_log_aksi_created_at_index');
            $table->index(['entitas_tabel', 'created_at'], 'audit_log_entitas_created_at_index');
            $table->index(['user_id', 'created_at'], 'audit_log_user_created_at_index');
        });
    }

    public function down(): void
    {
        Schema::table('audit_log', function (Blueprint $table) {
            $table->dropIndex('audit_log_aksi_created_at_index');
            $table->dropIndex('audit_log_entitas_created_at_index');
            $table->dropIndex('audit_log_user_created_at_index');
        });
    }
};
