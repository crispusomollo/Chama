<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

use App\Models\Borrower;
use App\Models\Loan;
use App\Models\Repayment;
use App\Models\Contribution;

use App\Services\ContributionEngineService;
use App\Services\RuleService;

use Carbon\Carbon;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $engine = app(
            ContributionEngineService::class
        );

        /*
        |--------------------------------------------------------------------------
        | MEMBERS
        |--------------------------------------------------------------------------
        */

        $borrowers = Borrower::take(30)->get();

        if ($borrowers->count() < 30) {

            $this->command->error(
                'Create at least 30 borrowers first.'
            );

            return;
        }

        /*
        |--------------------------------------------------------------------------
        | CONTRIBUTIONS
        |--------------------------------------------------------------------------
        */

        $this->seedContributions(
            $borrowers,
            $engine
        );

        /*
        |--------------------------------------------------------------------------
        | LOANS
        |--------------------------------------------------------------------------
        */

        $this->seedLoans(
            $borrowers
        );

        $this->command->info(
            'Demo data generated successfully.'
        );
    }

    private function seedContributions(
        $borrowers,
        $engine
    )
    {
        $start = Carbon::now()
            ->subMonths(11)
            ->startOfMonth();

        foreach ($borrowers as $borrower) {

            for ($i = 0; $i < 12; $i++) {

                $month = $start
                    ->copy()
                    ->addMonths($i);

                $period = $month->format('Y-m');

                $rule = RuleService::forPeriod(
                    $period
                );

                if (!$rule) {
                    continue;
                }

            /*
            |--------------------------------------------------------------------------
            | RANDOM PAYMENT BEHAVIOUR
            |--------------------------------------------------------------------------
            */

            $chance = rand(1,100);

            /*
            | 70% FULLY PAID
            */

            if ($chance <= 70) {

                $amount =
                    $rule->monthly_contribution;
            }

            /*
            | 15% PARTIAL
            */

            elseif ($chance <= 85) {

                $amount =
                    $rule->monthly_contribution * 0.5;

            }

            /*
            | 10% MISSED
            */

            elseif ($chance <= 95) {

                continue;
            }

            /*
            | 5% ADVANCE PAYMENT
            */

            else {

                $amount =
                    $rule->monthly_contribution * 2;
            }

            $contribution = Contribution::create([

                'borrower_id' => $borrower->id,

                'chama_id' => $borrower->chama_id,

                'period' => $period,

                'amount' => $amount,

                'shares_amount' =>
                    $rule->shares_allocation,

                'insurance_amount' =>
                    $rule->insurance_allocation,

                'status' => 'paid',

                'rule_id' => $rule->id,

                'receipt_no' =>
                    'DEMO-' . rand(100000,999999),

                'contribution_date' =>
                    $month->copy()
                        ->addDays(rand(1,28)),
            ]);

            $engine->applyContribution(

                $borrower->id,

                $amount,

                $period

            );

            $engine->postSharesLedger(
                $contribution
            );

            $engine->postInsuranceLedger(
                $contribution
                );
            }
        }
    }


    /*private function seedLoans($borrowers)
    {
        $statuses = [

            'completed',
            'active',
            'overdue'

        ];

        foreach ($borrowers->take(20) as $borrower) {

            $status =
                $statuses[array_rand($statuses)];

            $approved =
                rand(50000,300000);

    
        $loanDate = now()->subMonths(rand(1,10));

        $duration = rand(6,24);

        $totalPayable =
            $approved +
                ($approved * 0.10);

        $outstanding =
            $status === 'completed'
                ? 0
                : rand(5000,50000);

        $loan = Loan::create([

            'borrower_id' => $borrower->id,

            'amount' => $approved,

            'requested_amount' => $approved,

            'approved_amount' => $approved,

            'interest_rate' => 10,

            'loan_date' => $loanDate,

            'duration_months' => $duration,

            'status' => $status,

            'disbursement_date' => $loanDate,

            'disbursed_at' => $loanDate,

            'total_payable' => $totalPayable,

            'monthly_installment' =>
                round($totalPayable / $duration, 2),

            'balance' => $outstanding,

            'total_repaid' =>
                $status === 'completed'
                    ? $totalPayable
                    : ($totalPayable - $outstanding),

            'outstanding_balance' => $outstanding,

            'credit_score' => rand(40,95),

            'due_date' =>
                $loanDate->copy()
                    ->addMonths($duration),

        ]);*/


    private function seedLoans($borrowers)
    {
        foreach ($borrowers->take(20) as $borrower) {

        $approvedAmount = rand(50000, 300000);

        /*
        |--------------------------------------------------------------------------
        | COMPLETED LOANS
        |--------------------------------------------------------------------------
        */

        if (rand(1,100) <= 30) {

            $loan = Loan::create([

                'borrower_id' => $borrower->id,

                'requested_amount' => $approvedAmount,
                'approved_amount' => $approvedAmount,

                'amount' => $approvedAmount,

                'principal_amount' => $approvedAmount,

                'interest_rate' => 10,

                'interest_amount' => $approvedAmount * 0.10,

                'total_payable' => $approvedAmount * 1.10,

                'balance' => 0,
                'total_repaid' => $approvedAmount * 1.10,
                'outstanding_balance' => 0,

                'application_status' => 'approved',
                'loan_status' => 'completed',

                'approved_at' => now()->subMonths(rand(8,12)),
                'disbursed_at' => now()->subMonths(rand(8,12)),
                'completed_at' => now()->subMonths(rand(1,6)),

                'loan_date' => now()->subMonths(rand(8,12)),
                'due_date' => now()->subMonths(rand(1,3)),

                'duration_months' => 12,
            ]);

            continue;
        }

        /*
        |--------------------------------------------------------------------------
        | OVERDUE LOANS
        |--------------------------------------------------------------------------
        */

        if (rand(1,100) <= 25) {

            $loan = Loan::create([

                'borrower_id' => $borrower->id,

                'requested_amount' => $approvedAmount,
                'approved_amount' => $approvedAmount,

                'amount' => $approvedAmount,

                'principal_amount' => $approvedAmount,

                'interest_rate' => 10,

                'interest_amount' => $approvedAmount * 0.10,

                'total_payable' => $approvedAmount * 1.10,

                'balance' => rand(5000,50000),
                'outstanding_balance' => rand(5000,50000),

                'application_status' => 'approved',
                'loan_status' => 'overdue',

                'approved_at' => now()->subMonths(rand(6,10)),
                'disbursed_at' => now()->subMonths(rand(6,10)),

                'loan_date' => now()->subMonths(rand(6,10)),
                'due_date' => now()->subDays(rand(30,180)),

                'duration_months' => 12,
            ]);

            continue;
        }

        /*
        |--------------------------------------------------------------------------
        | ACTIVE / ONGOING LOANS
        |--------------------------------------------------------------------------
        */

        $loan = Loan::create([

            'borrower_id' => $borrower->id,

            'requested_amount' => $approvedAmount,
            'approved_amount' => $approvedAmount,

            'amount' => $approvedAmount,

            'principal_amount' => $approvedAmount,

            'interest_rate' => 10,

            'interest_amount' => $approvedAmount * 0.10,

            'total_payable' => $approvedAmount * 1.10,

            'balance' => rand(10000,80000),
            'outstanding_balance' => rand(10000,80000),

            'application_status' => 'approved',
            'loan_status' => rand(0,1) ? 'active' : 'ongoing',

            'approved_at' => now()->subMonths(rand(1,6)),
            'disbursed_at' => now()->subMonths(rand(1,6)),

            'loan_date' => now()->subMonths(rand(1,6)),
            'due_date' => now()->addDays(rand(30,180)),

            'duration_months' => 12,
        ]);

        /*
        |--------------------------------------------------------------------------
        | REPAYMENTS
        |--------------------------------------------------------------------------
        */

            for ($i = 1; $i <= rand(3,8); $i++) {

            /*Repayment::create([

                'loan_id' => $loan->id,

                'borrower_id' => $borrower->id,

                'amount' => rand(5000,30000),

                'status' => 'completed',

                'payment_date' => now()
                    ->subMonths(rand(1,6)),
                ]);*/

            Repayment::create([

                'loan_id' => $loan->id,

                'amount' => rand(5000,30000),

                'status' => 'completed',

                'payment_date' => now()
                    ->subMonths(rand(1,6)),

                'payment_method' => 'Cash',

                'reference_number' =>
                    'PAY-' . rand(100000,999999),
                ]);
            
            }

            $loan->recalculateLoan();
        }
    }

        /*
        |--------------------------------------------------------------------------
        | REPAYMENTS
        |--------------------------------------------------------------------------
        */

        /*if ($status !== 'overdue') {

            for ($i = 1; $i <= rand(3,8); $i++) {

                Repayment::create([

                    'loan_id' => $loan->id,

                    'borrower_id' =>
                        $borrower->id,

                    'amount' =>
                        rand(5000,30000),

                    'status' =>
                        'completed',

                    'payment_date' =>
                        now()->subMonths(
                            rand(1,10)
                        ),
                    ]);
                }
            }
        }*
    }*/

}