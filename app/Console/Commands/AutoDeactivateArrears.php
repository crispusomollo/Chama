<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Borrower;
use App\Models\Loan;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AutoDeactivateArrears extends Command
{
    /**
     * The name and signature of the console command used via terminal.
     * @var string
     */
    protected $signature = 'chama:auto-deactivate-arrears';

    /**
     * The console command tracking description statement.
     * @var string
     */
    protected $description = 'Automatically sweeps active registers and flags member accounts as inactive if their loan arrears drift beyond a 90-day grace window.';

    /**
     * Execute the console command tracking logic.
     */
    public function handle()
    {
        $this->info('🚀 Initializing background chronological risk sweep across active credit books...');

        // 1. Establish the absolute 90-day delinquency threshold date boundary line
        $thresholdDate = Carbon::today()->subDays(90)->format('Y-m-d');

        // 2. Query child rows inside 'loan_schedules' that have been missed past the 90-day mark
        $defaultingLoanIds = DB::table('loan_schedules')
            ->where('status', 'pending')
            ->where('due_date', '<', $thresholdDate)
            ->pluck('loan_id')
            ->unique()
            ->toArray();

        if (empty($defaultingLoanIds)) {
            $this->info('✅ Audit Clean: No profiles found with active arrears drifting past the 90-day tolerance threshold.');
            return self::SUCCESS;
        }

        // 3. Locate the parent loan models matching those default references
        $activeDefaultingLoans = Loan::whereIn('id', $defaultingLoanIds)
            ->whereIn('loan_status', ['active', 'ongoing', 'overdue'])
            ->get();

        $processedCount = 0;

        foreach ($activeDefaultingLoans as $loan) {
            $member = Borrower::find($loan->borrower_id);

            // Skip profiles that are already inactive to avoid redundant calculations loops
            if (!$member || strtolower($member->borrower_status ?? 'active') === 'inactive') {
                continue;
            }

            DB::transaction(function () use ($member, $loan) {
                // A. Force switch their system operational status from active down to inactive
                $member->update([
                    'borrower_status' => 'inactive'
                ]);

                // B. Write timeline tracer logs recording the automation event tracking parameters
                \App\Services\LoanTimelineService::record(
                    $loan, 
                    'auto_deactivated_by_system', 
                    "🚨 SYSTEM SUSPENSION: Membership account auto-flagged as INACTIVE. Installment schedules have drifted past the maximum 90-day grace window threshold without clearance."
                );

                // C. Log the critical event to your centralized audit logs register
                DB::table('audit_logs')->insert([
                    'user_id'     => 1, // Attributed to the core system system cron task user row id
                    'action'      => 'member_auto_suspended_arrears',
                    'entity_type' => 'App\Models\Borrower',
                    'entity_id'   => $member->id,
                    'description' => "System Risk Enforcement: Membership file automatically suspended for [{$member->firstname} {$member->lastname}]. Outstanding loan balance of KES " . number_format($loan->balance, 2) . " remains unpaid past the 90-day default window limit.",
                    'admin_name'  => 'System Scheduler Cron',
                    'admin_email' => 'scheduler@chama.test',
                    'ip_address'  => '127.0.0.1',
                    'created_at'  => now(),
                    'updated_at'  => now()
                ]);
            });

            $processedCount++;
            $this->warn("🚨 Flagged Inactive: Profile [{$member->firstname} {$member->lastname}] locked due to persistent default on Loan ID #{$loan->id}.");
        }

        $this->info("🏁 Background script sweep finalized. Successfully processed and locked {$processedCount} delinquent member profile records.");
        return self::SUCCESS;
    }
}

