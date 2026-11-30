<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ChamaBackupCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'chama:backup-triple';

    /**
     * The console command description.
     */
    protected $description = 'Executes high-density automated SQLite backups and prunes old archives.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $dbPath = database_path('database.sqlite');
        
        if (!File::exists($dbPath)) {
            $this->error('Database resource missing.');
            return Command::FAILURE;
        }

        $backupDir = storage_path('app/backups');
        if (!File::isDirectory($backupDir)) {
            File::makeDirectory($backupDir, 0755, true);
        }

        // Generate systematic file signature name
        $fileName = 'Automated_Chama_Backup_' . date('Y-m-d_His') . '.sqlite';
        File::copy($dbPath, $backupDir . '/' . $fileName);
        $this->info("Backup created safely: {$fileName}");

        // PRUNING ROUTINE: Wipe snapshots older than 30 days to save disk space
        $files = File::files($backupDir);
        foreach ($files as $file) {
            if (time() - $file->getMTime() > 30 * 86400) {
                File::delete($file->getRealPath());
            }
        }

        return Command::SUCCESS;
    }
}

