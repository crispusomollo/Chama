<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Loan;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Http;

class SendOverdueLoanSmsReminders extends Command
{
    /**
     * The name and signature of the console command.
     * @var string
     */
    protected $signature = 'loans:send-sms-reminders';

    /**
     * The console command description.
     * @var string
     */
    protected $description = 'Automatically scan active overdue loan schedules and dispatch text alerts to delinquent member lines.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🚀 Initializing background credit ledger scanning matrix...');

        // 1. Isolate loans that are active or overdue and carry an open debt balance
        $overdueLoans = Loan::with('borrower')
            ->whereIn('loan_status', ['active', 'ongoing', 'overdue'])
            ->where('balance', '>', 0)
            ->where('due_date', '<', now()) // Crossed the deadline
            ->get();

        if ($overdueLoans->count() === 0) {
            $this->info('✓ Clean Pass: Zero member accounts currently reside within the delinquency arrears spectrum.');
            return Command::SUCCESS;
        }

        $dispatchedCount = 0;

        foreach ($overdueLoans as $loan) {
            $member = $loan->borrower;
            
            // Skip anomalies where a borrower profile record was removed or carries a blank mobile number
            if (!$member || empty($member->contact_no)) { continue; }

            $phone = trim($member->contact_no);
            $name  = $member->firstname . ' ' . $member->lastname;
            $debt  = number_format($loan->balance, 2);
            $date  = \Carbon\Carbon::parse($loan->due_date)->format('d-M-Y');

            // 2. COMPILE DEBT REMINDER TEXT MESSAGE STRING
            $smsMessage = "Dear {$member->firstname}, this is an official reminder from your Chama. Your outstanding loan balance of KES {$debt} passed its due date deadline on {$date}. Please make your repayment promptly to avoid further compound penalties. Thank you.";

            /*
            |--------------------------------------------------------------------------
            | 📡 TARGET INTEGRATION: DISPATCH VIA YOUR ACTIVE SMS GATEWAY API
            |--------------------------------------------------------------------------
            */
            try {
                // Example using common Africa's Talking API parameters or similar custom gateway
                // Replace URL and header secrets with your active group SMS service contract lines
                $response = Http::timeout(10)->post('https://africastalking.com', [
                    'username' => config('services.sms.username', 'chama_admin'),
                    'to'       => $phone,
                    'message'  => $smsMessage,
                ]);

                if ($response->successful()) {
                    $dispatchedCount++;
                    $this->info("✓ SMS Alert dispatched successfully to: [{$name}] Line: [{$phone}]");
                } else {
                    $this->error("❌ SMS Gateway Endpoint rejected dispatch package payload for member: [{$name}]");
                }
            } catch (\Exception $e) {
                $this->error("❌ Network API Communication failure during dispatch loop: " . $e->getMessage());
            }
        }

        // 3. SECURITY CENTRAL AUDITING: Log the bulk event execution parameters exactly once
        if ($dispatchedCount > 0) {
            AuditLog::create([
                'user_id'     => null, // Tagged as system automated background job task
                'action'      => 'overdue_sms_engine_fired',
                'entity_type' => 'App\Models\Loan',
                'entity_id'   => 0,
                'description' => "Automated Cron Task Fired: System scanned arrears credit ledger arrays and successfully dispatched [{$dispatchedCount}] urgent SMS repayment notification alerts to delinquent member lines.",
                'admin_name'  => 'System Scheduler Clock',
                'admin_email' => 'cron-daemon@chama.test',
                'old_values'  => null,
                'new_values'  => ['total_scanned_arrears' => $overdueLoans->count(), 'total_sms_sent' => $dispatchedCount],
                'ip_address'  => '127.0.0.1'
            ]);
        }

        $this->info("🏁 Background automation execution sequence closed. Total alerts fired: [{$dispatchedCount}].");
        return Command::SUCCESS;
    }
}

