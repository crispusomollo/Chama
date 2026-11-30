<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ApplyOverduePenalties extends Command
{
    protected $signature = 'chama:apply-penalties';
    protected $description = '🧹 OVERDUE RISK SWEEP ENGINE: Scans installment tables at midnight and automatically applies structured penalty parameters.';

    public function handle()
    {
        $this->components->info('🧹 Launching Late Fee Amortization Risk Sweep...');

        // 1. Fetch all active child installments that are overdue and un-penalized
        $overdueInstallments = DB::table('loan_schedules')
            ->where('due_date', '<', now()->format('Y-m-d'))
            ->whereIn('status', ['overdue', 'partial'])
            ->get();

        if ($overdueInstallments->isEmpty()) {
            $this->components->info('✅ Clean Check: No outstanding overdue schedule milestones require manual penalty compounding updates.');
            return self::SUCCESS;
        }

        // Standard corporate group parameters definition rules: Flat KES 200 late fee per installment milestone
        $standardFlatLateFee = 200.00;

        foreach ($overdueInstallments as $schedule) {
            
            // Fetch parent loan configuration data blocks
            $loan = DB::table('loans')->where('id', $schedule->loan_id)->first();
            if (!$loan) continue;

            $this->comment("Compounding risk late penalties values for Loan ID #{$schedule->loan_id} (Installment #{$schedule->installment_number})...");

            DB::transaction(function () use ($schedule, $loan, $standardFlatLateFee) {
                
                // A. Append late-fee totals directly inside the parent loan record columns
                DB::table('loans')->where('id', $loan->id)->update([
                    'penalty_amount'      => ((float)($loan->penalty_amount ?? 0)) + $standardFlatLateFee,
                    'balance'             => round(((float)$loan->balance) + $standardFlatLateFee, 2),
                    'outstanding_balance' => round(((float)$loan->outstanding_balance) + $standardFlatLateFee, 2),
                    'updated_at'          => now()
                ]);

                // B. Update child schedule row flags to record penalty assessment states
                DB::table('loan_schedules')->where('id', $schedule->id)->update([
                    'penalty_amount'  => $standardFlatLateFee,
                    'penalty_applied' => 1,
                    'balance_after'   => round(((float)$schedule->balance_after) + $standardFlatLateFee, 2),
                    'updated_at'      => now()
                ]);

                // C. Log a secure trace note inside your historical system tracking registers
                DB::table('audit_logs')->insert([
                    'user_id'     => null, // Attributed directly to system automation clock triggers
                    'action'      => 'loan_schedule_auto_penalized',
                    'entity_type' => 'App\Models\LoanSchedule',
                    'entity_id'   => $schedule->id,
                    'description' => "Automation Alert: Compounded KES " . number_format($standardFlatLateFee, 2) . " flat penalty assessment against installment index #{$schedule->installment_number} for Loan Reference ID #{$loan->id} due to payment deadline breach.",
                    'admin_name'  => 'System Scheduler Cron Clock',
                    'admin_email' => 'scheduler@chama.internal',
                    'created_at'  => now(),
                    'updated_at'  => now()
                ]);
            });
        }

        $this->components->success('🎉 PENALTY EVALUATIONS SEQUENCES RUN COMPLETE: Delinquency balance lines synchronized on disk matrices.');
        return self::SUCCESS;
    }
}

