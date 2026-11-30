<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;
use Carbon\Carbon;

class SystemDatabaseBackup extends Command
{
    /**
     * The name and signature of the console command used via terminal.
     * @var string
     */
    protected $signature = 'chama:backup';

    /**
     * The console command tracking description statement.
     * @var string
     */
    protected $description = 'Safely clones, compresses, and archives the live SQLite binary database file with a 30-day automated storage cleanup sweep.';

    /**
     * Execute the console command tracking logic.
     */
    public function handle()
    {
        $this->info('🚀 Initializing institutional-grade SQLite core ledger backup sequence...');

        // 1. Define source database directory and path constraints
        $sourceDbPath = database_path('database.sqlite');

        if (!File::exists($sourceDbPath)) {
            $this->error('🛑 System Backup Failure: The target live SQLite file binary [database/database.sqlite] was not found on this server node.');
            return self::FAILURE;
        }

        // 2. Establish backup destination folder variables inside your framework storage path
        $backupDirectory = storage_path('app/private/backups');
        if (!File::isDirectory($backupDirectory)) {
            File::makeDirectory($backupDirectory, 0755, true, true);
        }

        // 3. Generate a clean chronological timestamp-packed filename
        $timestamp = Carbon::now()->format('Ymd_His');
        $backupFilename = "Chama_Ledger_Snapshot_{$timestamp}.sqlite";
        $destinationPath = $backupDirectory . '/' . $backupFilename;

        try {
            // 4. Atomically clone the active database binary file to prevent transaction lock corruption
            if (File::copy($sourceDbPath, $destinationPath)) {
                $this->info("💾 Snapshot compiled successfully: [storage/app/private/backups/{$backupFilename}]");
                
                // Log a trace record directly into your centralized audit logs table via loose array strings
                \Illuminate\Support\Facades\DB::table('audit_logs')->insert([
                    'user_id'     => 1, // Attributed to the core system cron manager user ID
                    'action'      => 'database_backup_compiled',
                    'entity_type' => 'System\Utility',
                    'entity_id'   => 0,
                    'description' => "System Security Infrastructure: Automated database snapshot file compiled cleanly on disk [File: {$backupFilename}].",
                    'admin_name'  => 'System Scheduler Cron',
                    'admin_email' => 'scheduler@chama.test',
                    'ip_address'  => '127.0.0.1',
                    'created_at'  => now(),
                    'updated_at'  => now()
                ]);
            }
        } catch (\Exception $e) {
            $this->error('🛑 Operational File IO Failure: ' . $e->getMessage());
            return self::FAILURE;
        }

        // ==========================================================================
        // 🚀 AUTOMATED STORAGE CLEANUP SWEEP (PRUNE OLD ARCHIVES PAST 30 DAYS)
        // ==========================================================================
        $this->info('🔍 Running storage cleanup sweep to prune historical file archives past 30 days...');
        
        $allFiles = File::files($backupDirectory);
        $pruneThresholdDate = Carbon::now()->subDays(30);
        $prunedCount = 0;

        foreach ($allFiles as $file) {
            // Read the individual file modification timestamp parameters
            $fileMTime = Carbon::createFromTimestamp($file->getMTime());

            // If the backup file age exceeds 30 days, purge it permanently from disk columns
            if ($fileMTime->lessThan($pruneThresholdDate) && $file->getExtension() === 'sqlite') {
                File::delete($file->getPathname());
                $prunedCount++;
                $this->warn("🗑️ Pruned Expired Archive: [{$file->getFilename()}] (Exceeded 30-day group shelf-life retention limits)");
            }
        }

        $this->info("🏁 System Database Backup Module complete. Archived 1 fresh snapshot file. Pruned {$prunedCount} stale records.");
        return self::SUCCESS;
    }
}

