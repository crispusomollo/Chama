<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class LoadDemoData extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'chama:seed-demo';

    /**
     * The console command description.
     */
    protected $description = '🎮 DEMO ENVIRONMENT FACTORY: Populates database tables with clean, pre-balanced test data tracks.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->components->info('🎲 Initializing Chama Demo Data Factory...');

        // 1. CLEAR STALE LAYERS FIRST
        $this->call('chama:purge-test-data', ['--force' => true]);

        // 🛡️ PREREQUISITE LAYER: Ensure a parent chama index row exists to prevent constraint bugs [source: 2]
        if (Schema::hasTable('chamas') && !DB::table('chamas')->where('id', 1)->exists()) {
            DB::table('chamas')->insert([
                'id' => 1, 'name' => 'Foundational Demo Group', 'created_at' => now(), 'updated_at' => now()
            ]);
        }

        // ==========================================================================
        // 2. RE-ESTABLISH COHESIVE SYSTEM BASE MEMBERS DYNAMICALLY
        // ==========================================================================
        $m1 = DB::table('borrowers')->where('firstname', 'Magdalene')->where('lastname', 'Mideva')->value('id');
        if (!$m1) {
            $m1 = DB::table('borrowers')->insertGetId([
                'firstname'         => 'Magdalene', 
                'lastname'          => 'Mideva', 
                'contact_no'        => '0711111111',
                'chama_id'          => 1, 
                'borrower_status'   => 'active', 
                'registration_date' => now()->format('Y-m-d'), 
                'created_at'        => now(), 
                'updated_at'        => now()
            ]);
        }

        $m2 = DB::table('borrowers')->where('firstname', 'John')->where('lastname', 'Doe')->value('id');
        if (!$m2) {
            $m2 = DB::table('borrowers')->insertGetId([
                'firstname'         => 'John', 
                'lastname'          => 'Doe', 
                'contact_no'        => '0722222222',
                'chama_id'          => 1, 
                'borrower_status'   => 'active', 
                'registration_date' => now()->format('Y-m-d'), 
                'created_at'        => now(), 
                'updated_at'        => now()
            ]);
        }

        // ==========================================================================
        // 3. TRANSACTION CO-INTEGRATION STEP A: BOARD SEED CAPITAL INJECTION
        // ==========================================================================
        DB::table('loan_reserves')->insert([
            'type'             => 'injection', 
            'transaction_code' => 'DEMO-SEED-100K',
            'description'      => '🚀 FOUNDATIONAL INJECTION: Initial corporate seed capital tier cash pool deployed by directors.',
            'debit'            => 0, 
            'credit'           => 100000.00, 
            'balance'          => 100000.00, 
            'user_id'          => 1, 
            'created_at'       => now(), 
            'updated_at'       => now()
        ]);

        // ==========================================================================
        // 4. TRANSACTION CO-INTEGRATION STEP B: RECORD MEMBER CONTRIBUTIONS
        // ==========================================================================
        // Share ledger splits
        DB::table('share_ledgers')->insert([
            ['borrower_id' => $m1, 'transaction_type' => 'monthly_contribution', 'description' => 'Savings shares credit.', 'debit' => 0, 'credit' => 8000.00, 'balance' => 8000.00, 'transaction_date' => now()->format('Y-m-d'), 'created_at' => now(), 'updated_at' => now()],
            ['borrower_id' => $m2, 'transaction_type' => 'monthly_contribution', 'description' => 'Savings shares credit.', 'debit' => 0, 'credit' => 8000.00, 'balance' => 8000.00, 'transaction_date' => now()->format('Y-m-d'), 'created_at' => now(), 'updated_at' => now()]
        ]);

        // Welfare/Insurance ledger splits
        DB::table('insurance_ledgers')->insert([
            ['borrower_id' => $m1, 'transaction_type' => 'welfare_deposit', 'description' => 'Welfare subscription.', 'debit' => 0, 'credit' => 2900.00, 'balance' => 2900.00, 'transaction_date' => now()->format('Y-m-d'), 'created_at' => now(), 'updated_at' => now()],
            ['borrower_id' => $m2, 'transaction_type' => 'welfare_deposit', 'description' => 'Welfare subscription.', 'debit' => 0, 'credit' => 2900.00, 'balance' => 2900.00, 'transaction_date' => now()->format('Y-m-d'), 'created_at' => now(), 'updated_at' => now()]
        ]);

        // 🚀 VERIFIED: Satisfies contributions.period and contribution_date requirements cleanly
        DB::table('contributions')->insert([
            [
                'borrower_id'       => $m1, 
                'chama_id'          => 1, 
                'amount'            => 10900.00, 
                'contribution_date' => now()->format('Y-m-d'), 
                'period'            => now()->format('Y-m'), 
                'is_reversed'       => 0, 
                'created_at'        => now(), 
                'updated_at'        => now()
            ],
            [
                'borrower_id'       => $m2, 
                'chama_id'          => 1, 
                'amount'            => 10900.00, 
                'contribution_date' => now()->format('Y-m-d'), 
                'period'            => now()->format('Y-m'), 
                'is_reversed'       => 0, 
                'created_at'        => now(), 
                'updated_at'        => now()
            ]
        ]);

        // Vault pair lines
        DB::table('loan_reserves')->insert([
            'type'             => 'contribution_deposit', 
            'transaction_code' => 'DEMO-TX-CONTRIB',
            'description'      => '🟢 VAULT REVENUE INFLOW: Combined member contribution capital savings logged.',
            'debit'            => 0, 
            'credit'           => 21800.00, 
            'balance'          => 121800.00, 
            'user_id'          => 1, 
            'created_at'       => now(), 
            'updated_at'       => now()
        ]);

        // ==========================================================================
        // 5. TRANSACTION CO-INTEGRATION STEP C: ISSUE ACTIVE PRINCIPAL LOAN
        // ==========================================================================
        // 🚀 VERIFIED: Satisfies loan_date and dynamic fields requirements cleanly
        $loanId = DB::table('loans')->insertGetId([
            'borrower_id'         => $m1, 
            'amount'              => 15000.00, 
            'principal_amount'    => 15000.00, 
            'interest_rate'       => 8.00, 
            'interest_amount'     => 1200.00,
            'total_payable'       => 16200.00, 
            'balance'             => 16200.00, 
            'outstanding_balance' => 16200.00, 
            'total_repaid'        => 0.00, 
            'status'              => 'active',
            'loan_status'         => 'ongoing', 
            'application_status'  => 'approved', 
            'duration_months'     => 10, 
            'loan_date'           => now()->format('Y-m-d'),
            'due_date'            => now()->addMonths(10)->format('Y-m-d H:i:s'), 
            'disbursement_date'   => now()->format('Y-m-d'),
            'disbursed_at'        => now(),
            'created_at'          => now(), 
            'updated_at'          => now()
        ]);

        // Vault drawdown lines
        DB::table('loan_reserves')->insert([
            'loan_id'          => $loanId, 
            'type'             => 'disbursement', 
            'transaction_code' => 'DEMO-LN-DISB',
            'description'      => "🔴 RESERVES DRAWDOWN: Disbursed approved principal loan cash allocation to Member #1.",
            'debit'            => 15000.00, 
            'credit'           => 0, 
            'balance'          => 106800.00, 
            'user_id'          => 1, 
            'created_at'       => now(), 
            'updated_at'       => now()
        ]);

                // ==========================================================================
        // 6. GENERATE DEMO LOAN SCHEDULES FOR THE PENALTY SWEEP TO WATCH
        // ==========================================================================
        // 🚀 VERIFIED: Removed paid_amount to align with your exact schema keys
        DB::table('loan_schedules')->insert([
            [
                'loan_id'            => $loanId, 
                'installment_number' => 1, 
                'principal_amount'   => 1500.00, 
                'interest_amount'    => 120.00,
                'installment_amount' => 1620.00, 
                'balance_after'      => 1620.00, 
                'status'             => 'overdue', // Targets this row for the penalty sweep
                'due_date'           => now()->subDays(5)->format('Y-m-d'), 
                'created_at'         => now(), 
                'updated_at'         => now()
            ],
            [
                'loan_id'            => $loanId, 
                'installment_number' => 2, 
                'principal_amount'   => 1500.00, 
                'interest_amount'    => 120.00,
                'installment_amount' => 1620.00, 
                'balance_after'      => 1620.00, 
                'status'             => 'pending',
                'due_date'           => now()->addDays(25)->format('Y-m-d'), 
                'created_at'         => now(), 
                'updated_at'         => now()
            ]
        ]);


        // ==========================================================================
        // 7. TRANSACTION CO-INTEGRATION STEP D: PROCESS REPAYMENT (KES 6,500.00)
        // ==========================================================================
        // 🚀 VERIFIED: Satisfies repayments.payment_date requirement cleanly
        $repaymentId = DB::table('repayments')->insertGetId([
            'loan_id'        => $loanId, 
            'amount'         => 6500.00, 
            'payment_status' => 'completed', 
            'payment_date'   => now()->format('Y-m-d'), 
            'created_at'     => now(), 
            'updated_at'     => now()
        ]);

        DB::table('loans')->where('id', $loanId)->update([
            'balance'             => 9700.00, 
            'outstanding_balance' => 9700.00, 
            'total_repaid'        => 6500.00, 
            'updated_at'          => now()
        ]);

        DB::table('loan_reserves')->insert([
            'loan_id'          => $loanId, 
            'repayment_id'     => $repaymentId, 
            'type'             => 'repayment_collection', 
            'transaction_code' => 'DEMO-RCPT-01',
            'description'      => "🟢 CASH RECOVERY INFLOW: Logged loan repayment installment.",
            'debit'            => 0, 
            'credit'           => 6500.00, 
            'balance'          => 113300.00, 
            'user_id'          => 1, 
            'created_at'       => now(), 
            'updated_at'       => now()
        ]);

                // ==========================================================================
        // 8. TRANSACTION CO-INTEGRATION STEP E: POST OPERATIONAL EXPENSE (KES 3,500.00)
        // ==========================================================================
        // 🚀 FIXED: Removed chama_id to align with your exact schema keys
        $expenseId = DB::table('expenses')->insertGetId([
            'expense_date'        => now()->format('Y-m-d'),
            'category'            => 'Office Stationery',
            'amount'              => 3500.00, 
            'payment_method'      => 'cash',
            'description'         => 'Operational Overhead Invoice for Group Ledger Books.', 
            'recorded_by_user_id' => 1,
            'created_at'          => now(), 
            'updated_at'          => now()
        ]);


        DB::table('loan_reserves')->insert([
            'loan_id'          => null,
            'repayment_id'     => null,
            'type'             => 'drawdown', 
            'transaction_code' => 'DEMO-EXP-PAY',
            'description'      => "🔴 OPERATIONAL OUTFLOW: Disbursed cash out of reserves till for group overhead invoice #{$expenseId}.",
            'debit'            => 3500.00, 
            'credit'           => 0, 
            'balance'          => 109800.00, 
            'user_id'          => 1, 
            'created_at'       => now(), 
            'updated_at'       => now()
        ]);

        $this->components->success('🎮 DEMO DATA MOUNTED SUCCESSFULLY: Environment values match historical parameters.');
        return self::SUCCESS;
    }
}
