<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keputusan tim: audit log tidak menyimpan alamat IP maupun user agent.
     */
    public function up(): void
    {
        Schema::table('audit_log', function (Blueprint $table) {
            $table->dropColumn(['ip_address', 'user_agent']);
        });
    }

    public function down(): void
    {
        Schema::table('audit_log', function (Blueprint $table) {
            $table->string('ip_address', 45)->nullable()->after('payload_diff');
            $table->text('user_agent')->nullable()->after('ip_address');
        });
    }
};
