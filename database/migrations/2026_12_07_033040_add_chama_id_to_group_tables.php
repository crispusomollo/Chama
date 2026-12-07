<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $requiredTables = [
            'system_rules',
            'expenses',
            'financial_years_states',
            'dividend_payouts_logs',
            'loan_reserves',
            'central_vault_ledgers',
            'expenses_vault_ledgers',
        ];

        foreach ($requiredTables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->foreignId('chama_id')
                      ->after('id')
                      ->default(1) // Helps SQLite migrate existing rows cleanly
                      ->constrained('chamas')
                      ->cascadeOnDelete();
            });
        }

        // Fix composite unique constraint on financial_years_states
        Schema::table('financial_years_states', function (Blueprint $table) {
            $table->dropUnique(['calendar_year']);
            $table->unique(['chama_id', 'calendar_year']);
        });

        // Scope settings (nullable allows global app settings + chama-specific overrides)
        Schema::table('settings', function (Blueprint $table) {
            $table->foreignId('chama_id')
                  ->nullable()
                  ->after('id')
                  ->constrained('chamas')
                  ->cascadeOnDelete();

            $table->dropUnique(['key']);
            $table->unique(['chama_id', 'key']);
        });

        // Scope central_audit_logs (nullable allows system-level cron logs + chama-specific logs)
        Schema::table('central_audit_logs', function (Blueprint $table) {
            $table->foreignId('chama_id')
                  ->nullable()
                  ->after('id')
                  ->constrained('chamas')
                  ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('central_audit_logs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('chama_id');
        });

        Schema::table('settings', function (Blueprint $table) {
            $table->dropUnique(['chama_id', 'key']);
            $table->unique(['key']);
            $table->dropConstrainedForeignId('chama_id');
        });

        Schema::table('financial_years_states', function (Blueprint $table) {
            $table->dropUnique(['chama_id', 'calendar_year']);
            $table->unique(['calendar_year']);
        });

        $requiredTables = [
            'system_rules',
            'expenses',
            'financial_years_states',
            'dividend_payouts_logs',
            'loan_reserves',
            'central_vault_ledgers',
            'expenses_vault_ledgers',
        ];

        foreach ($requiredTables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropConstrainedForeignId('chama_id');
            });
        }
    }
};
