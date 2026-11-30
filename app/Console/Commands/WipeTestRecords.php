<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class WipeTestRecords extends Command
{
    /**
     * The name and signature of the console command.
     * @var string
     */
    protected $signature = 'chama:purge-test-data {--force : Bypass the production confirmation firewall safeguard}';

    /**
     * The console command description.
     * @var string
     */
    protected $description = '🚀 PRODUCTION READY PURGE: Wipes out test transactions, ledgers, and loans while preserving system settings and admins.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->components->info('🏁 Starting Chama Ledger Purge Sequence...');

        // 🛡️ PRODUCTION FIREWALL SAFEGUARD: Require manual override string if running on live servers
        if (app()->environment('production') && !$this->option('force')) {
            if (!$this->confirm('⚠️ DANGER AREA WARNING: This application is running in PRODUCTION. Are you absolutely sure you want to permanently delete all financial transaction records?')) {
                $this->components->warn('Purge process aborted safely by operator request.');
                return self::FAILURE;
            }
        }

        // List tables to completely truncate (all rows wiped, auto-increments reset to 1) [source: 2]
        $financialTables = [
            'loan_reserves',
            'share_ledgers',
            'insurance_ledgers',
            'retained_earnings_ledger',
            'member_exit_settlements',
            'contributions',
            'contribution_schedules',
            'expenses',
            'welfare_claims',
            'repayments',
            'loans',
            'loan_schedules',
            'dividend_payouts_logs',
            'dividend_allocations_ledger_items',
            'audit_logs',
            'notifications'
        ];

        // Lift foreign key constraints to prevent constraint crashes on SQLite or MySQL
        $this->disableForeignKeys();

        foreach ($financialTables as $table) {
            if (Schema::hasTable($table)) {
                $this->comment("Truncating registry grid rows on table: [{$table}]...");
                DB::table($table)->truncate();
            } else {
                $this->components->twoColumnDetail("Table [{$table}]", '<fg=yellow>Skipped (Not Found on Disk)</>');
            }
        }

        // Restore foreign key safety walls
        $this->enableForeignKeys();

        $this->components->success('🎉 SYSTEM CONSOLE ARCHITECTURE CLEANED: Financials tables zeroed out out cleanly.');
        $this->info('🔒 Security Note: Administrative accounts, roles, and basic chama settings tables were preserved.');
        
        return self::SUCCESS;
    }

    /**
     * Lift foreign key barriers across database dialects.
     */
    protected function disableForeignKeys()
    {
        $driver = DB::getDriverName();
        if ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = OFF;');
        } elseif ($driver === 'mysql') {
            DB::statement('SET FOREIGN_KEY_CHECKS = 0;');
        }
    }

    /**
     * Re-engage database constraint engines.
     */
    protected function enableForeignKeys()
    {
        $driver = DB::getDriverName();
        if ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = ON;');
        } elseif ($driver === 'mysql') {
            DB::statement('SET FOREIGN_KEY_CHECKS = 1;');
        }
    }
}

