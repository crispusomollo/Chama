<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('central_audit_logs', function (Blueprint $table) {
            // 🚀 THE AUDIT FIREWALL CELL: Separates 'financial' logs from 'system' logs
            $table->string('log_type')->default('financial')->after('action');
            $table->index('log_type'); // Indexing ensures instant load speeds when logs grow large
        });
    }

    public function down(): void
    {
        Schema::table('central_audit_logs', function (Blueprint $table) {
            $table->dropColumn('log_type');
        });
    }
};

