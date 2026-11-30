<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Loan;
use App\Models\AuditLog;
use Carbon\Carbon;

class SendOverdueLoanReminders extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'notify:loan-reminders';

    /**
     * The console command description.
     */
    protected $description = 'Scan credit schedules, identify overdue arrears accounts, and trigger SMS reminders.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🚀 Initializing Master Overdue Loan Registry Scan...');

        // 1. ISOLATE DELINQUENT ACCOUNTS: Find active loans that have passed their due date
        $overdueLoans = Loan::with('borrower')
            ->whereIn('loan_status', ['active', 'ongoing', 'overdue'])
            ->where('balance', '>', 0)
            ->where('due_date', '<', Carbon::now())
            ->get();

        if ($overdueLoans->isEmpty()) {
            $this->info('✓ Clean Books State: No delinquent credit accounts found today.');
            return Command::SUCCESS;
        }

        $notifiedCount = 0;

        foreach ($overdueLoans as $loan) {
            $member = $loan->borrower;
            if (!$member || !$member->contact_no) { continue; }

            $memberName = $member->firstname . ' ' . $member->lastname;
            $phoneTarget = $member->contact_no;
            $outstandingAmount = number_format($loan->balance, 2);
            $deadlineDate = Carbon::parse($loan->due_date)->format('d M Y');

            // 2. COMPILE THE TEXT PACKETS (Universal accessibility language)
            $smsMessage = "Jambo {$member->firstname}, your Chama Loan account #{$loan->id} is OVERDUE. Your outstanding balance is KES {$outstandingAmount} against the deadline of {$deadlineDate}. Please clear your arrears immediately to secure your credit score health ranking. Thank you.";

            // 3. TRIGGER YOUR THIRD-PARTY GATEWAY CHANNEL (e.g., Africa's Talking API wrapper)
            $smsStatus = $this->dispatchSmsGateway($phoneTarget, $smsMessage);

            if ($smsStatus) {
                $notifiedCount++;

                // 4. COMMIT TO THE SECURITY LEDGER: Record the tracking entry
                AuditLog::create([
                    'user_id'     => null, // System automated service action
                    'action'      => 'sms_reminder_dispatched',
                    'entity_type' => 'App\Models\Loan',
                    'entity_id'   => $loan->id,
                    'description' => "Automated Reminder: Dispatched debt recovery SMS message alert to member [{$memberName}] at line [{$phoneTarget}] tracking KES {$outstandingAmount} in overdue arrears.",
                    'admin_name'  => 'CRON ENGINE SERVICE',
                    'admin_email' => 'cron-automation@chama.internal',
                    'old_values'  => ['loan_balance' => $loan->balance, 'due_date' => $loan->due_date],
                    'new_values'  => ['sms_dispatched_status' => 'SUCCESS', 'phone_target' => $phoneTarget],
                    'ip_address'  => '127.0.0.1'
                ]);
            }
        }

        $this->info("✓ Execution Complete: Securely notified {$notifiedCount} delinquent accounts.");
        return Command::SUCCESS;
    }

    /**
     * Sandbox SMS gateway dispatch channel tool wrapper.
     */
    protected function dispatchSmsGateway($phone, $message)
    {
        // Place your live Africa's Talking, Twilio, or local provider client execution code lines here.
        // For right now, we return true to let our transaction audit trackers log states cleanly.
        \Log::info("SMS SENT TO {$phone}: {$message}");
        return true;
    }
}

