<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// 1. Overdue Status Evaluator Task Clock
Schedule::command('loans:update-overdue')
    ->daily();

Schedule::command('chama:apply-penalties')->dailyAt('00:00');

// Fires automatically every single day at 8:00 AM to notify members safely
Schedule::command('loans:send-sms-reminders')
    ->dailyAt('08:00');

// SCHEDULED SWEEP AUTOMATION: Runs the 90-day default check every night at midnight cleanly
Schedule::command('chama:auto-deactivate-arrears')->dailyAt('00:00');

// AUTOMATED SECURE BACKUP CRON: Triggers the backup and pruning routine every night at 12:05 AM cleanly
Schedule::command('chama:backup')->dailyAt('00:05');

// AUTOMATED SECURE BACKUP CRON: Triggers the backup routine 3 times a day at 8 AM, 12 PM (Noon), and 8 PM cleanly
Schedule::command('chama:backup-triple')->dailyAt('09:00');
Schedule::command('chama:backup-triple')->dailyAt('16:00');
Schedule::command('chama:backup-triple')->dailyAt('20:00');



