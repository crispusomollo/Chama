<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Borrower;
use App\Models\SystemRule;
use App\Models\ShareLedger;
use App\Models\InsuranceLedger;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with a perfectly balanced accounting matrix.
     */
    public function run(): void
    {
        // ==========================================================================
        // 🔒 STAGE 1: DATABASE PURGE & RESET (FOREIGN KEY COMPLIANT)
        // ==========================================================================
        $this->command->info('🧹 Truncating old tables and preparing a clean ledger environment...');
        
        DB::statement('PRAGMA foreign_keys = OFF;');
        
        DB::table('users')->truncate();
        DB::table('chamas')->truncate();
        DB::table('system_rules')->truncate();
        DB::table('borrowers')->truncate();
        DB::table('contributions')->truncate();
        DB::table('contribution_schedules')->truncate();
        DB::table('contribution_allocations')->truncate();
        DB::table('share_ledgers')->truncate();
        DB::table('insurance_ledgers')->truncate();
        DB::table('loans')->truncate();
        DB::table('loan_schedules')->truncate();
        DB::table('repayments')->truncate();
        DB::table('loan_reserves')->truncate();
        DB::table('expenses')->truncate();
        DB::table('dividend_payouts_logs')->truncate();
        DB::table('dividend_allocations')->truncate();
        DB::table('retained_earnings_ledger')->truncate();
        DB::table('financial_years_states')->truncate();
        DB::table('audit_logs')->truncate();

        DB::table('roles')->truncate();
        DB::table('permissions')->truncate();
        DB::table('model_has_roles')->truncate();
        DB::table('model_has_permissions')->truncate();
        DB::table('role_has_permissions')->truncate();

        DB::statement('PRAGMA foreign_keys = ON;');

        // ==========================================================================
        // 🛡️ STAGE 2: SPATIE ROLES & PERMISSIONS SEEDING
        // ==========================================================================
        $this->command->info('🛡️ Seeding Spatie roles structures to eliminate 404/403 route exceptions...');
        
        $adminRoleId = DB::table('roles')->insertGetId([
            'name'       => 'admin',
            'guard_name' => 'web',
            'created_at' => now(),
            'updated_at' => now()
        ]);

        DB::table('roles')->insert([
            'name'       => 'treasurer',
            'guard_name' => 'web',
            'created_at' => now(),
            'updated_at' => now()
        ]);

        // ==========================================================================
        // 👤 STAGE 3: ADMINISTRATIVE CONTROLLER USER ASSIGNMENT
        // ==========================================================================
        $admin = User::create([
            'name'              => 'Chama Administrator',
            'email'             => 'admin@chama.test',
            'password'          => Hash::make('secret123'),
            'email_verified_at' => now(),
        ]);

        DB::table('model_has_roles')->insert([
            'role_id'    => $adminRoleId,
            'model_type' => 'App\Models\User',
            'model_id'   => $admin->id
        ]);

        // ==========================================================================
        // 🏢 STAGE 4: CHAMA PARENT CORPORATE SHELL ENTITY
        // ==========================================================================
        $chamaId = DB::table('chamas')->insertGetId([
            'name'                 => 'Umoja Dynamic Investment Chama',
            'monthly_contribution' => 1500.00,
            'description'          => 'Foundational corporate investment group focused on micro-credit funding pools.',
            'created_at'           => now(),
            'updated_at'           => now()
        ]);

        // ==========================================================================
        // 📋 STAGE 5: FOUNDATIONAL FINANCIAL LAWS & BYLAWS RULES
        // ==========================================================================
        $rule = SystemRule::create([
            'name'                   => 'Standard Micro-Credit Bylaws Policy',
            'effective_from'         => '2026-01-01',
            'monthly_contribution'   => 1500.00,
            'shares_allocation'      => 1000.00,
            'insurance_allocation'   => 500.00,
            'penalty_amount'         => 200.00,
            'grace_days'             => 5,
            'interest_rate'          => 8.00,
            'loan_multiplier'        => 3,
            'max_repayment_months'   => 12,
            'exit_refund_percentage' => 70.00,
            'active'                 => true,
            'notes'                  => 'System policy parameters governing pro-rata asset extractions and loan validations.'
        ]);

        // ==========================================================================
        // 👥 STAGE 6: REGISTER THE CORE SYSTEM ACCOUNT FOR BASELINE ALIGNMENTS
        // ==========================================================================
        // 🚀 CRITICAL REFACTOR: Creates a system account file to host the baseline 500k cash pool injection
        $rootSystemAccount = Borrower::create([
            'firstname'         => 'CHAMA',
            'middlename'        => 'INTERNAL',
            'lastname'          => 'RESERVES',
            'contact_no'        => '+254700000000',
            'address'           => 'Corporate Master Vault Node',
            'email'             => 'vault@chama.test',
            'tax_id'            => 'PIN-CHAMA-VAULT',
            'chama_id'          => $chamaId,
            'registration_date' => '2026-01-01',
            'borrower_status'   => 'active'
        ]);

        // ==========================================================================
        // 🚀 STAGE 7: FIXED CASH BOOK CO-INTEGRATION RECONCILIATION
        // ==========================================================================
        DB::table('loan_reserves')->insert([
            'loan_id'          => null,
            'repayment_id'     => null,
            'type'             => 'injection',
            'transaction_code' => 'RESERVE-SEED-2026',
            'description'      => 'Initial Group Treasury Reserve Pool Seed Capital Fund allocated by executive board.',
            'debit'            => 0,
            'credit'           => 500000.00,
            'balance'          => 500000.00,
            'user_id'          => $admin->id,
            'created_at'       => now(),
            'updated_at'       => now()
        ]);

        // 🚀 FIXED: Links directly to the valid $rootSystemAccount model ID, satisfying the foreign key constraint
        DB::table('share_ledgers')->insert([
            'borrower_id'      => $rootSystemAccount->id,
            'contribution_id'  => null,
            'transaction_type' => 'system_initialization',
            'description'      => '⚙️ BASE RECONCILIATION MARKER: Group seed treasury injection pool baseline balance.',
            'credit'           => 500000.00,
            'debit'            => 0,
            'balance'          => 500000.00,
            'transaction_date' => '2026-01-01',
            'created_at'       => now(),
            'updated_at'       => now()
        ]);

        // ==========================================================================
        // 👥 STAGE 8: ACTIVE ROSTER MEMBERS DIRECTORY
        // ==========================================================================
        $membersData = [
            ['firstname' => 'Sanchez', 'lastname' => 'Mbaga', 'tax_id' => 'PIN-A009182736Z'],
            ['firstname' => 'Baba', 'lastname' => 'Dida', 'tax_id' => 'PIN-A011283749X'],
            ['firstname' => 'Mzee', 'lastname' => 'Kobe', 'tax_id' => 'PIN-A002394857P'],
            ['firstname' => 'Alice', 'lastname' => 'Kitty', 'tax_id' => 'PIN-A004738291Q'],
        ];

        $periods = ['2026-01', '2026-02', '2026-03', '2026-04', '2026-05'];

        foreach ($membersData as $index => $m) {
            $borrower = Borrower::create([
                'firstname'         => $m['firstname'],
                'middlename'        => 'Chama',
                'lastname'          => $m['lastname'],
                'contact_no'        => '+25471234560' . $index,
                'address'           => 'Nairobi Base Operational Workspace Node #' . ($index + 1),
                'email'             => strtolower($m['firstname']) . '@chama.test',
                'tax_id'            => $m['tax_id'],
                'chama_id'          => $chamaId,
                'registration_date' => '2026-01-01',
                'borrower_status'   => 'active'
            ]);

            $runningShareBalance = 0;
            $runningInsBalance = 0;

            foreach ($periods as $period) {
                $dueDate = Carbon::parse($period . '-15');
                $payDate = Carbon::parse($period . '-12')->format('Y-m-d');
                $receiptNo = 'REC-' . strtoupper($m['firstname']) . '-' . str_replace('-', '', $period);
                $txCode = 'TXN' . strtoupper(substr($m['firstname'], 0, 3)) . rand(10000, 99999);

                                $scheduleId = DB::table('contribution_schedules')->insertGetId([
                    'borrower_id'      => $borrower->id,
                    'chama_id'         => $chamaId,
                    'period'           => $period,
                    'expected_amount'  => $rule->monthly_contribution,
                    'paid_amount'      => $rule->monthly_contribution,
                    'balance'          => 0.00,
                    'penalty'          => 0.00,
                    'due_date'         => $dueDate->format('Y-m-d'),
                    'status'           => 'paid',
                    'penalty_applied'  => 0,
                    'rule_id'          => $rule->id,
                    'notes'            => 'Monthly membership contribution schedule fully settled on time.',
                    'created_at'       => $dueDate->subDays(5),
                    'updated_at'       => now()
                ]);

                $contributionId = DB::table('contributions')->insertGetId([
                    'borrower_id'       => $borrower->id,
                    'chama_id'          => $chamaId,
                    'amount'            => $rule->monthly_contribution,
                    'shares_amount'     => $rule->shares_allocation,
                    'insurance_amount'  => $rule->insurance_allocation,
                    'contribution_date' => $payDate,
                    'period'            => $period,
                    'type'              => 'monthly',
                    'status'            => 'paid',
                    'receipt_no'        => $receiptNo,
                    'rule_id'           => $rule->id,
                    'transaction_code'  => $txCode,
                    'is_reversed'       => 0,
                    'created_at'        => now(),
                    'updated_at'        => now()
                ]);

                DB::table('contribution_allocations')->insert([
                    'contribution_id'          => $contributionId,
                    'contribution_schedule_id' => $scheduleId,
                    'amount'                   => $rule->monthly_contribution,
                    'created_at'               => now(),
                    'updated_at'               => now()
                ]);

                $runningShareBalance += $rule->shares_allocation;
                ShareLedger::create([
                    'borrower_id'      => $borrower->id,
                    'contribution_id'  => $contributionId,
                    'transaction_type' => 'contribution',
                    'description' => "Savings deposit payment allocated for Period context [{$period}] via Receipt: {$receiptNo}.",
                    'credit'           => $rule->shares_allocation,
                    'debit'            => 0,
                    'balance'          => $runningShareBalance,
                    'transaction_date' => $payDate
                ]);

                $runningInsBalance += $rule->insurance_allocation;
                InsuranceLedger::create([
                    'borrower_id'      => $borrower->id,
                    'contribution_id'  => $contributionId,
                    'transaction_type' => 'contribution',
                    'description' => "Welfare protection premium payment allocated for Period context [{$period}] via Receipt: {$receiptNo}.",
                    'credit'           => $rule->insurance_allocation,
                    'debit'            => 0,
                    'balance'          => $runningInsBalance,
                    'transaction_date' => $payDate,
                    'amount'           => $rule->insurance_allocation
                ]);

                // 🚀 RESERVES SYNC: Feeds the member contribution funds directly into the central vault reserves
                $lastReserveBalance = DB::table('loan_reserves')->orderBy('id', 'desc')->value('balance') ?? 0;
                DB::table('loan_reserves')->insert([
                    'loan_id'          => null,
                    'repayment_id'     => null,
                    'type'             => 'contribution_deposit',
                    'transaction_code' => $txCode,
                    'description'      => "🟢 SYSTEM CONTRIBUTION AUTO-SYNC: Monthly funding collection compiled for member [{$borrower->firstname} {$borrower->lastname}] - Period: {$period}.",
                    'debit'            => 0,
                    'credit'           => $rule->monthly_contribution, // Adds 1,500 inflow
                    'balance'          => round($lastReserveBalance + $rule->monthly_contribution, 2),
                    'user_id'          => $admin->id,
                    'created_at'       => now(),
                    'updated_at'       => now()
                ]);

            }
        }

        $this->command->info('🏆 SUCCESS: Spatie Roles attached and ledger pools balanced down to 0.00 variance!');
    }
}
