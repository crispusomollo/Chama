<?php

namespace App\Services;

use App\Models\Borrower;
use App\Models\Contribution;
use App\Models\ContributionSchedule;
use Carbon\Carbon;

use App\Services\RuleService;
use App\Services\SettingService;

use App\Models\ShareLedger;
use App\Models\InsuranceLedger;
use App\Models\ContributionAllocation;

class ContributionEngineService
{
    

    /*
    |--------------------------------------------------------------------------
    | GENERATE YEAR CONTRIBUTION CALENDAR
    |--------------------------------------------------------------------------
    */

    public function generateMonthlySchedules()
    {
        
        $currentPeriod = now()->format('Y-m');
        $members = Borrower::all();

        foreach ($members as $member) {
            $regDate = $member->registration_date ? \Carbon\Carbon::parse($member->registration_date) : $member->created_at;
            
            // Do not create placeholders for months before they joined
            if ($currentPeriod < $regDate->format('Y-m')) {
                continue;
            }

            $exists = ContributionSchedule::where('borrower_id', $member->id)
                ->where('period', $currentPeriod)
                ->exists();

            if (!$exists) {
                $this->ensureScheduleExists($member->id, $currentPeriod);
            }
        }
    }



    /* WORKING
    |--------------------------------------------------------------------------
    | APPLY CONTRIBUTION PAYMENT
    |--------------------------------------------------------------------------
    *

    public function applyContribution(
        $borrowerId,
        $amount,
        $startingPeriod,
        $clearHistoricalArrears = false
    ) {
        $remainingAmount = $amount;
        $borrower = Borrower::findOrFail($borrowerId);
        
        $regDate = $borrower->registration_date ? \Carbon\Carbon::parse($borrower->registration_date) : $borrower->created_at;
        $registrationPeriod = $regDate->format('Y-m');

        /*
        |--------------------------------------------------------------------------
        | 1. PAY THE SELECTED STARTING MONTH FIRST
        |--------------------------------------------------------------------------
        *
        $currentSchedule = $this->ensureScheduleExists($borrowerId, $startingPeriod);
        $amountNeeded = $currentSchedule->balance;

        if ($amountNeeded > 0 && $remainingAmount > 0) {
            if ($remainingAmount >= $amountNeeded) {
                $currentSchedule->paid_amount += $amountNeeded;
                $currentSchedule->balance = 0;
                $currentSchedule->status = 'paid';
                $remainingAmount -= $amountNeeded;
            } else {
                $currentSchedule->paid_amount += $remainingAmount;
                $currentSchedule->balance = $currentSchedule->expected_amount - $currentSchedule->paid_amount;
                $currentSchedule->status = 'partial';
                $remainingAmount = 0;
            }
            $currentSchedule->save();
        }

        /*
        |--------------------------------------------------------------------------
        | 2. EXCESS PAYMENT -> FUTURE MONTHS IN STRICT ORDER
        |--------------------------------------------------------------------------
        *
        $trackerDate = \Carbon\Carbon::parse($startingPeriod . '-01');

        while ($remainingAmount > 0) {
            // Move forward exactly 1 month at a time (January -> February -> March...)
            $trackerDate->addMonth();
            $nextPeriod = $trackerDate->format('Y-m');

            // Skip future months if they are before the registration date (safety check)
            if (!$clearHistoricalArrears && $nextPeriod < $registrationPeriod) {
                continue;
            }

            $newSchedule = $this->ensureScheduleExists($borrowerId, $nextPeriod);
            $amountNeeded = $newSchedule->balance;

            if ($amountNeeded <= 0) {
                continue; // Skip if already paid
            }

            if ($remainingAmount >= $amountNeeded) {
                $newSchedule->paid_amount += $amountNeeded;
                $newSchedule->balance = 0;
                $newSchedule->status = 'paid';
                $remainingAmount -= $amountNeeded;
            } else {
                $newSchedule->paid_amount += $remainingAmount;
                $newSchedule->balance = $newSchedule->expected_amount - $newSchedule->paid_amount;
                $newSchedule->status = 'partial';
                $remainingAmount = 0;
            }

            $newSchedule->save();

            / 🚀 LEDGER SPLIT FOR EACH CONSECUTIVE EXCESS MONTH
            if ($contribution) {
                $rule = RuleService::forPeriod($nextPeriod);
                $totalRule = $rule->monthly_contribution ?? $paymentApplied;
                
                $sharesSplit = round($paymentApplied * (($rule->shares_allocation ?? $totalRule) / $totalRule), 2);
                $insuranceSplit = round($paymentApplied * (($rule->insurance_allocation ?? 0) / $totalRule), 2);

                $this->postSharesLedger($contribution, $sharesSplit, $nextPeriod . "-01");
                $this->postInsuranceLedger($contribution, $insuranceSplit, $nextPeriod . "-01");
            }

    
        } 
    } END OF WORKING*/


     
    /*
    |--------------------------------------------------------------------------
    | APPLY CONTRIBUTION PAYMENT
    |--------------------------------------------------------------------------
    *
    public function applyContribution(
        $borrowerId,
        $amount,
        $startingPeriod,
        $clearHistoricalArrears = false,
        $contribution = null // 🚀 1. FIXED: Added the 5th parameter here!
    ) {
        $remainingAmount = $amount;
        $borrower = Borrower::findOrFail($borrowerId);
        
        $regDate = $borrower->registration_date ? \Carbon\Carbon::parse($borrower->registration_date) : $borrower->created_at;
        $registrationPeriod = $regDate->format('Y-m');

        /*
        |--------------------------------------------------------------------------
        | 1. PAY THE SELECTED STARTING MONTH FIRST
        |--------------------------------------------------------------------------
        *
        $currentSchedule = $this->ensureScheduleExists($borrowerId, $startingPeriod);
        $amountNeeded = $currentSchedule->balance;

        if ($amountNeeded > 0 && $remainingAmount > 0) {
            // 🚀 2. FIXED: Define the actual cash applied to this month
            $paymentApplied = ($remainingAmount >= $amountNeeded) ? $amountNeeded : $remainingAmount;

            if ($remainingAmount >= $amountNeeded) {
                $currentSchedule->paid_amount += $amountNeeded;
                $currentSchedule->balance = 0;
                $currentSchedule->status = 'paid';
                $remainingAmount -= $amountNeeded;
            } else {
                $currentSchedule->paid_amount += $remainingAmount;
                $currentSchedule->balance = $currentSchedule->expected_amount - $currentSchedule->paid_amount;
                $currentSchedule->status = 'partial';
                $remainingAmount = 0;
            }
            $currentSchedule->save();

            // 🚀 3. FIXED: Post to ledger for the primary starting month!
            if ($contribution) {
                $rule = RuleService::forPeriod($startingPeriod);
                $totalRule = $rule->monthly_contribution ?? $paymentApplied;
                
                $sharesSplit = round($paymentApplied * (($rule->shares_allocation ?? $totalRule) / $totalRule), 2);
                $insuranceSplit = round($paymentApplied * (($rule->insurance_allocation ?? 0) / $totalRule), 2);

                $this->postSharesLedger($contribution, $sharesSplit, $startingPeriod . "-01");
                $this->postInsuranceLedger($contribution, $insuranceSplit, $startingPeriod . "-01");
            }
        }

        /*
        |--------------------------------------------------------------------------
        | 2. EXCESS PAYMENT -> FUTURE MONTHS IN STRICT ORDER
        |--------------------------------------------------------------------------
        *
        $trackerDate = \Carbon\Carbon::parse($startingPeriod . '-01');

        while ($remainingAmount > 0) {
            // Move forward exactly 1 month at a time (January -> February -> March...)
            $trackerDate->addMonth();
            $nextPeriod = $trackerDate->format('Y-m');

            // Skip future months if they are before the registration date (safety check)
            if (!$clearHistoricalArrears && $nextPeriod < $registrationPeriod) {
                continue;
            }

            $newSchedule = $this->ensureScheduleExists($borrowerId, $nextPeriod);
            $amountNeeded = $newSchedule->balance;

            if ($amountNeeded <= 0) {
                continue; // Skip if already paid
            }

            // 🚀 4. FIXED: Define the precise cash applied for this specific excess month loop iteration
            $paymentApplied = ($remainingAmount >= $amountNeeded) ? $amountNeeded : $remainingAmount;

            if ($remainingAmount >= $amountNeeded) {
                $newSchedule->paid_amount += $amountNeeded;
                $newSchedule->balance = 0;
                $newSchedule->status = 'paid';
                $remainingAmount -= $amountNeeded;
            } else {
                $newSchedule->paid_amount += $remainingAmount;
                $newSchedule->balance = $newSchedule->expected_amount - $newSchedule->paid_amount;
                $newSchedule->status = 'partial';
                $remainingAmount = 0;
            }

            $newSchedule->save();

            // 🚀 5. FIXED: Double comment slashes and correct scoping for the excess cash months ledger split
            if ($contribution) {
                $rule = RuleService::forPeriod($nextPeriod);
                $totalRule = $rule->monthly_contribution ?? $paymentApplied;
                
                $sharesSplit = round($paymentApplied * (($rule->shares_allocation ?? $totalRule) / $totalRule), 2);
                $insuranceSplit = round($paymentApplied * (($rule->insurance_allocation ?? 0) / $totalRule), 2);

                $this->postSharesLedger($contribution, $sharesSplit, $nextPeriod . "-01");
                $this->postInsuranceLedger($contribution, $insuranceSplit, $nextPeriod . "-01");
            }
        }
    }*/

    /* WORKING
     * APPLY CONTRIBUTION PAYMENT
     * ✨ CLEAN RECONCILED VERSION: Manual split logs removed to eliminate Observer duplication.
     *
    public function applyContribution(
        $borrowerId,
        $amount,
        $startingPeriod,
        $clearHistoricalArrears = false,
        $contribution = null 
    ) {
        $remainingAmount = $amount;
        $borrower = Borrower::findOrFail($borrowerId);
        $regDate = $borrower->registration_date ? \Carbon\Carbon::parse($borrower->registration_date) : $borrower->created_at;
        $registrationPeriod = $regDate->format('Y-m');

        /*
        |--------------------------------------------------------------------------
        | 1. PAY THE SELECTED STARTING MONTH FIRST
        |--------------------------------------------------------------------------
        *
        $currentSchedule = $this->ensureScheduleExists($borrowerId, $startingPeriod);
        $amountNeeded = $currentSchedule->balance;
        
        if ($amountNeeded > 0 && $remainingAmount > 0) {
            if ($remainingAmount >= $amountNeeded) {
                $currentSchedule->paid_amount += $amountNeeded;
                $currentSchedule->balance = 0;
                $currentSchedule->status = 'paid';
                $remainingAmount -= $amountNeeded; 
            } else {
                $currentSchedule->paid_amount += $remainingAmount;
                $currentSchedule->balance = $currentSchedule->expected_amount - $currentSchedule->paid_amount;
                $currentSchedule->status = 'partial';
                $remainingAmount = 0;
            }
            $currentSchedule->save();
            
            // REMOVED: Redundant postSharesLedger and postInsuranceLedger method calls from this block.
        }

        /*
        |--------------------------------------------------------------------------
        | 2. EXCESS PAYMENT -> FUTURE MONTHS IN STRICT CHRONOLOGICAL ORDER
        |--------------------------------------------------------------------------
        *
        $trackerDate = \Carbon\Carbon::parse($startingPeriod . '-01');
        while ($remainingAmount > 0) {
            $trackerDate->addMonth();
            $nextPeriod = $trackerDate->format('Y-m');
            
            if (!$clearHistoricalArrears && $nextPeriod < $registrationPeriod) {
                continue;
            } 

            $newSchedule = $this->ensureScheduleExists($borrowerId, $nextPeriod);
            $amountNeeded = $newSchedule->balance;
            
            if ($amountNeeded <= 0) {
                continue; 
            }

            if ($remainingAmount >= $amountNeeded) {
                $newSchedule->paid_amount += $amountNeeded;
                $newSchedule->balance = 0;
                $newSchedule->status = 'paid';
                $remainingAmount -= $amountNeeded;
            } else {
                $newSchedule->paid_amount += $remainingAmount;
                $newSchedule->balance = $newSchedule->expected_amount - $newSchedule->paid_amount;
                $newSchedule->status = 'partial';
                $remainingAmount = 0;
            }
            $newSchedule->save();
            
            // REMOVED: Redundant future excess month split allocation logs from here as well.
        }
    } LAST WORKING*/



    /*
    |--------------------------------------------------------------------------
    | APPLY CONTRIBUTION PAYMENT
    |--------------------------------------------------------------------------
    *
    public function applyContribution(
        $borrowerId,
        $amount,
        $startingPeriod,
        $clearHistoricalArrears = false,
        $contribution = null 
    ) {
        $remainingAmount = $amount;
        $borrower = Borrower::findOrFail($borrowerId);
        
        $regDate = $borrower->registration_date ? \Carbon\Carbon::parse($borrower->registration_date) : $borrower->created_at;
        $registrationPeriod = $regDate->format('Y-m');

        /*
        |--------------------------------------------------------------------------
        | 1. PAY THE SELECTED STARTING MONTH FIRST
        |--------------------------------------------------------------------------
        *
        $currentSchedule = $this->ensureScheduleExists($borrowerId, $startingPeriod);
        $amountNeeded = $currentSchedule->balance;

        if ($amountNeeded > 0 && $remainingAmount > 0) {
            $paymentApplied = ($remainingAmount >= $amountNeeded) ? $amountNeeded : $remainingAmount;

            if ($remainingAmount >= $amountNeeded) {
                $currentSchedule->paid_amount += $amountNeeded;
                $currentSchedule->balance = 0;
                $currentSchedule->status = 'paid';
                $remainingAmount -= $amountNeeded;
            } else {
                $currentSchedule->paid_amount += $remainingAmount;
                $currentSchedule->balance = $currentSchedule->expected_amount - $currentSchedule->paid_amount;
                $currentSchedule->status = 'partial';
                $remainingAmount = 0;
            }
            $currentSchedule->save();

            // 🧹 CLEANED: Old manual ledger insertions removed from here!
            // Your background ContributionObserver now catches the event and processes it automatically.
        }

        /*
        |--------------------------------------------------------------------------
        | 2. EXCESS PAYMENT -> FUTURE MONTHS IN STRICT CHRONOLOGICAL ORDER
        |--------------------------------------------------------------------------
        *
        $trackerDate = \Carbon\Carbon::parse($startingPeriod . '-01');

        while ($remainingAmount > 0) {
            $trackerDate->addMonth();
            $nextPeriod = $trackerDate->format('Y-m');

            if (!$clearHistoricalArrears && $nextPeriod < $registrationPeriod) {
                continue;
            }

            $newSchedule = $this->ensureScheduleExists($borrowerId, $nextPeriod);
            $amountNeeded = $newSchedule->balance;

            if ($amountNeeded <= 0) {
                continue; 
            }

            $paymentApplied = ($remainingAmount >= $amountNeeded) ? $amountNeeded : $remainingAmount;

            if ($remainingAmount >= $amountNeeded) {
                $newSchedule->paid_amount += $amountNeeded;
                $newSchedule->balance = 0;
                $newSchedule->status = 'paid';
                $remainingAmount -= $amountNeeded;
            } else {
                $newSchedule->paid_amount += $remainingAmount;
                $newSchedule->balance = $newSchedule->expected_amount - $newSchedule->paid_amount;
                $newSchedule->status = 'partial';
                $remainingAmount = 0;
            }

            $newSchedule->save();

            // 🧹 CLEANED: Old manual excess ledger insertions removed from here as well!
            // The observer handles all background data allocations automatically.
        }
    }*/

    /**
     * APPLY CONTRIBUTION PAYMENT & CHRONOLOGICALLY SPLIT ENTRY RECORDS
     * ⚡ PERIOD-BY-PERIOD GENERATION ENGINE
     */
     /*   public function applyContribution(
        $borrowerId,
        $amount,
        $startingPeriod,
        $clearHistoricalArrears = false,
        $contribution = null
    ) {
        $remainingAmount = $amount;
        $borrower = Borrower::findOrFail($borrowerId);
        $regDate = $borrower->registration_date ? \Carbon\Carbon::parse($borrower->registration_date) : $borrower->created_at;
        $registrationPeriod = $regDate->format('Y-m');

        /*
        |--------------------------------------------------------------------------
        | 0. IF CHECKED: CLEAR OLDEST UNPAID / OVERDUE ARREARS CHRONOLOGICALLY FIRST
        |--------------------------------------------------------------------------
        *
        if ($clearHistoricalArrears && $remainingAmount > 0) {
            $unpaidArrears = ContributionSchedule::where('borrower_id', $borrowerId)
                ->where('balance', '>', 0)
                ->orderBy('period', 'asc')
                ->lockForUpdate()
                ->get();

            foreach ($unpaidArrears as $arrearSchedule) {
                if ($remainingAmount <= 0) {
                    break;
                }

                $paymentApplied = min((float) $arrearSchedule->balance, (float) $remainingAmount);

                $arrearSchedule->paid_amount = round((float) $arrearSchedule->paid_amount + $paymentApplied, 2);
                $arrearSchedule->balance = round((float) $arrearSchedule->expected_amount - (float) $arrearSchedule->paid_amount, 2);
                $arrearSchedule->status = ($arrearSchedule->balance <= 0) ? 'paid' : 'partial';
                $arrearSchedule->save();

                $remainingAmount = round((float) $remainingAmount - $paymentApplied, 2);

                if ($contribution) {
                    ContributionAllocation::create([
                        'contribution_id'          => $contribution->id,
                        'contribution_schedule_id' => $arrearSchedule->id,
                        'amount'                   => $paymentApplied,
                    ]);

                    $this->allocateMonthlySplitsToLedger($contribution, $paymentApplied, $arrearSchedule->period);
                }
            }
        }

        /*
        |--------------------------------------------------------------------------
        | 1. RESOLVE THE SELECTED PRIMARY STARTING MONTH
        |--------------------------------------------------------------------------
        *
        $currentSchedule = $this->ensureScheduleExists($borrowerId, $startingPeriod);
        $amountNeeded = $currentSchedule->balance;
        
        if ($amountNeeded > 0 && $remainingAmount > 0) {
            $paymentApplied = ($remainingAmount >= $amountNeeded) ? $amountNeeded : $remainingAmount;

            /*$currentSchedule->paid_amount += $paymentApplied;
            $currentSchedule->balance = $currentSchedule->expected_amount - $currentSchedule->paid_amount;
            $currentSchedule->status = ($currentSchedule->balance <= 0) ? 'paid' : 'partial';
            $currentSchedule->save();

            if ($contribution) {
                ContributionAllocation::create([
                    'contribution_id'          => $contribution->id,
                    'contribution_schedule_id' => $currentSchedule->id,
                    'amount'                   => $paymentApplied,
                ]);

                $this->allocateMonthlySplitsToLedger($contribution, $paymentApplied, $startingPeriod);
            }


            $remainingAmount -= $paymentApplied;

            // Post chronological sub-ledger allocation metrics for this exact month entry line
            if ($contribution) {
                $this->allocateMonthlySplitsToLedger($contribution, $paymentApplied, $startingPeriod);
            }*

                        $currentSchedule->paid_amount += $paymentApplied;
            $currentSchedule->balance = $currentSchedule->expected_amount - $currentSchedule->paid_amount;
            $currentSchedule->status = ($currentSchedule->balance <= 0) ? 'paid' : 'partial';
            $currentSchedule->save();

            $remainingAmount -= $paymentApplied;

            if ($contribution) {
                ContributionAllocation::create([
                    'contribution_id'          => $contribution->id,
                    'contribution_schedule_id' => $currentSchedule->id,
                    'amount'                   => $paymentApplied,
                ]);

                $this->allocateMonthlySplitsToLedger($contribution, $paymentApplied, $startingPeriod);
            }

        }

        /*
        |--------------------------------------------------------------------------
        | 2. DISTRIBUTE EXCESS CAPITAL ACROSS FUTURE MONTHS CHRONOLOGICALLY
        |--------------------------------------------------------------------------
        *
        $trackerDate = \Carbon\Carbon::parse($startingPeriod . '-01');
        
        while ($remainingAmount > 0) {
            $trackerDate->addMonth();
            $nextPeriod = $trackerDate->format('Y-m');
            
            if (!$clearHistoricalArrears && $nextPeriod < $registrationPeriod) {
                continue;
            }

            $newSchedule = $this->ensureScheduleExists($borrowerId, $nextPeriod);
            $amountNeeded = $newSchedule->balance;
            
            if ($amountNeeded <= 0) {
                continue;
            }

            $paymentApplied = ($remainingAmount >= $amountNeeded) ? $amountNeeded : $remainingAmount;

            /*$newSchedule->paid_amount += $paymentApplied;
            $newSchedule->balance = $newSchedule->expected_amount - $newSchedule->paid_amount;
            $newSchedule->status = ($newSchedule->balance <= 0) ? 'paid' : 'partial';
            $newSchedule->save();

            if ($contribution) {
                ContributionAllocation::create([
                    'contribution_id'          => $contribution->id,
                    'contribution_schedule_id' => $newSchedule->id,
                    'amount'                   => $paymentApplied,
                ]);

                $this->allocateMonthlySplitsToLedger($contribution, $paymentApplied, $nextPeriod);
            }


            $remainingAmount -= $paymentApplied;

            // Post chronological sub-ledger allocation metrics for this consecutive month loop iteration
            if ($contribution) {
                $this->allocateMonthlySplitsToLedger($contribution, $paymentApplied, $nextPeriod);
            }*

                        $newSchedule->paid_amount += $paymentApplied;
            $newSchedule->balance = $newSchedule->expected_amount - $newSchedule->paid_amount;
            $newSchedule->status = ($newSchedule->balance <= 0) ? 'paid' : 'partial';
            $newSchedule->save();

            $remainingAmount -= $paymentApplied;

            if ($contribution) {
                ContributionAllocation::create([
                    'contribution_id'          => $contribution->id,
                    'contribution_schedule_id' => $newSchedule->id,
                    'amount'                   => $paymentApplied,
                ]);

                $this->allocateMonthlySplitsToLedger($contribution, $paymentApplied, $nextPeriod);
            }

        }
    }*/

        public function applyContribution(
        $borrowerId,
        $amount,
        $startingPeriod,
        $clearHistoricalArrears = false,
        $contribution = null
    ) {
        $remainingAmount = round((float) $amount, 2);
        $borrower = Borrower::findOrFail($borrowerId);
        $regDate = $borrower->registration_date ? Carbon::parse($borrower->registration_date) : $borrower->created_at;
        $registrationPeriod = $regDate->format('Y-m');

        /*
        |--------------------------------------------------------------------------
        | 0. IF CHECKED: BACKFILL MISSING SCHEDULES FROM REGISTRATION UP TO
        |    $startingPeriod AND CLEAR OLDEST ARREARS FIRST (NEVER FUTURE MONTHS!)
        |--------------------------------------------------------------------------
        */
        if ($clearHistoricalArrears && $remainingAmount > 0) {
            // Ensure every month from registrationPeriod up to startingPeriod exists in contribution_schedules
            $cursor = Carbon::parse($registrationPeriod . '-01');
            $endCursor = Carbon::parse($startingPeriod . '-01');

            while ($cursor->lte($endCursor)) {
                $this->ensureScheduleExists($borrowerId, $cursor->format('Y-m'));
                $cursor->addMonth();
            }

            // Clear oldest unpaid schedules ONLY up to $startingPeriod (excludes future months like 2026-12!)
            $unpaidArrears = ContributionSchedule::where('borrower_id', $borrowerId)
                ->where('period', '<=', $startingPeriod)
                ->where('balance', '>', 0)
                ->orderBy('period', 'asc')
                ->lockForUpdate()
                ->get();

            foreach ($unpaidArrears as $arrearSchedule) {
                if ($remainingAmount <= 0) {
                    break;
                }

                $paymentApplied = min((float) $arrearSchedule->balance, $remainingAmount);

                $arrearSchedule->paid_amount = round((float) $arrearSchedule->paid_amount + $paymentApplied, 2);
                $arrearSchedule->balance     = round((float) $arrearSchedule->expected_amount - (float) $arrearSchedule->paid_amount, 2);
                $arrearSchedule->status      = ($arrearSchedule->balance <= 0) ? 'paid' : 'partial';
                $arrearSchedule->save();

                $remainingAmount = round($remainingAmount - $paymentApplied, 2);

                if ($contribution) {
                    ContributionAllocation::create([
                        'contribution_id'          => $contribution->id,
                        'contribution_schedule_id' => $arrearSchedule->id,
                        'amount'                   => $paymentApplied,
                    ]);

                    $this->allocateMonthlySplitsToLedger($contribution, $paymentApplied, $arrearSchedule->period);
                }
            }
        }

        /*
        |--------------------------------------------------------------------------
        | 1. RESOLVE THE SELECTED PRIMARY STARTING MONTH (IF NOT ALREADY CLEARED)
        |--------------------------------------------------------------------------
        */
        $currentSchedule = $this->ensureScheduleExists($borrowerId, $startingPeriod);
        $amountNeeded = (float) $currentSchedule->balance;

        if ($amountNeeded > 0 && $remainingAmount > 0) {
            $paymentApplied = ($remainingAmount >= $amountNeeded) ? $amountNeeded : $remainingAmount;

            $currentSchedule->paid_amount = round((float) $currentSchedule->paid_amount + $paymentApplied, 2);
            $currentSchedule->balance     = round((float) $currentSchedule->expected_amount - (float) $currentSchedule->paid_amount, 2);
            $currentSchedule->status      = ($currentSchedule->balance <= 0) ? 'paid' : 'partial';
            $currentSchedule->save();

            $remainingAmount = round($remainingAmount - $paymentApplied, 2);

            if ($contribution) {
                ContributionAllocation::create([
                    'contribution_id'          => $contribution->id,
                    'contribution_schedule_id' => $currentSchedule->id,
                    'amount'                   => $paymentApplied,
                ]);

                $this->allocateMonthlySplitsToLedger($contribution, $paymentApplied, $startingPeriod);
            }
        }

        /*
        |--------------------------------------------------------------------------
        | 2. DISTRIBUTE ANY REMAINING EXCESS CAPITAL ACROSS FUTURE MONTHS
        |--------------------------------------------------------------------------
        */
        $trackerDate = Carbon::parse($startingPeriod . '-01');

        while ($remainingAmount > 0) {
            $trackerDate->addMonth();
            $nextPeriod = $trackerDate->format('Y-m');

            if (!$clearHistoricalArrears && $nextPeriod < $registrationPeriod) {
                continue;
            }

            $newSchedule = $this->ensureScheduleExists($borrowerId, $nextPeriod);
            $amountNeeded = (float) $newSchedule->balance;

            if ($amountNeeded <= 0) {
                continue;
            }

            $paymentApplied = ($remainingAmount >= $amountNeeded) ? $amountNeeded : $remainingAmount;

            $newSchedule->paid_amount = round((float) $newSchedule->paid_amount + $paymentApplied, 2);
            $newSchedule->balance     = round((float) $newSchedule->expected_amount - (float) $newSchedule->paid_amount, 2);
            $newSchedule->status      = ($newSchedule->balance <= 0) ? 'paid' : 'partial';
            $newSchedule->save();

            $remainingAmount = round($remainingAmount - $paymentApplied, 2);

            if ($contribution) {
                ContributionAllocation::create([
                    'contribution_id'          => $contribution->id,
                    'contribution_schedule_id' => $newSchedule->id,
                    'amount'                   => $paymentApplied,
                ]);

                $this->allocateMonthlySplitsToLedger($contribution, $paymentApplied, $nextPeriod);
            }
        }
    }


    /**
     * PRIVATE COMPLIANCE HELPER: Compute proportional rules fractions per calendar month
     */
    private function allocateMonthlySplitsToLedger($contribution, $paymentApplied, $period)
    {
        $rule = \App\Services\RuleService::forPeriod($period);
        $totalRule = $rule ? (float)($rule->monthly_contribution ?? $paymentApplied) : $paymentApplied;
        
        if ($totalRule <= 0) {
            $totalRule = $paymentApplied;
        }

        // Calculate proportional shares and insurance slices matching this month's rules configuration parameters
        $sharesAllocationRule = $rule ? (float)($rule->shares_allocation ?? 0) : $paymentApplied;
        $insuranceAllocationRule = $rule ? (float)($rule->insurance_allocation ?? 0) : 0;

        $sharesSplit = round($paymentApplied * ($sharesAllocationRule / $totalRule), 2);
        $insuranceSplit = round($paymentApplied * ($insuranceAllocationRule / $totalRule), 2);

        $periodDate = $period . '-01';

        // Write independent period rows to sub-ledger logs natively
        if ($sharesSplit > 0) {
            $this->postSharesLedger($contribution, $sharesSplit, $periodDate);
        }

        if ($insuranceSplit > 0) {
            $this->postInsuranceLedger($contribution, $insuranceSplit, $periodDate);
        }
    }


    /*
    |--------------------------------------------------------------------------
    | ENSURE SCHEDULE EXISTS
    |--------------------------------------------------------------------------
    */

    private function ensureScheduleExists($borrowerId, $period) 
    {
        // Force create if it doesn't exist, even for past dates
        return ContributionSchedule::firstOrCreate(
            ['borrower_id' => $borrowerId, 'period' => $period],
            [
                'chama_id' => Borrower::find($borrowerId)->chama_id,
                'rule_id' => RuleService::forPeriod($period)?->id,
                'expected_amount' => RuleService::forPeriod($period)?->monthly_contribution ?? 0,
                'paid_amount' => 0,
                'balance' => RuleService::forPeriod($period)?->monthly_contribution ?? 0,
                'penalty' => 0,
                'due_date' => Carbon::parse($period . '-01')->endOfMonth(),
                'status' => 'pending',
            ]
        );
    }
        

    /*
    |--------------------------------------------------------------------------
    | GENERATE FUTURE MONTH SCHEDULE
    |--------------------------------------------------------------------------
    */

    private function generateFutureSchedule(
        $borrowerId,
        $period
    )
    {
        $borrower = Borrower::findOrFail($borrowerId);

        $rule = RuleService::forPeriod($period);

        $expectedAmount =
            $rule?->monthly_contribution ?? 0;

        return ContributionSchedule::firstOrCreate(

            [
                'borrower_id' => $borrowerId,
                'period' => $period,
            ],

            [
                'chama_id' => $borrower->chama_id,

                'rule_id' => $rule?->id,

                'expected_amount' => $expectedAmount,

                'paid_amount' => 0,

                'balance' => $expectedAmount,

                'penalty' => 0,

                'due_date' => Carbon::parse(
                    $period . '-01'
                )->endOfMonth(),

                'status' => 'pending',
            ]
        );
    }



    /*
    |--------------------------------------------------------------------------
    | RECALCULATE SCHEDULE STATUS
    |--------------------------------------------------------------------------
    */

    private function recalculateScheduleStatus($schedule)
    {
        /*
        |--------------------------------------------------------------------------
        | FULLY PAID
        |--------------------------------------------------------------------------
        */

        if ($schedule->balance <= 0) {

            $schedule->status = 'paid';

            $schedule->balance = 0;

            return;
        }

        /*
        |--------------------------------------------------------------------------
        | PARTIAL PAYMENT
        |--------------------------------------------------------------------------
        */

        if ($schedule->paid_amount > 0) {

            $schedule->status = 'partial';

            return;
        }

        /*
        |--------------------------------------------------------------------------
        | OVERDUE
        |--------------------------------------------------------------------------
        */

        if (
            Carbon::parse($schedule->due_date)->isPast()
        ) {

            $schedule->status = 'overdue';

            return;
        }

        /*
        |--------------------------------------------------------------------------
        | DEFAULT
        |--------------------------------------------------------------------------
        */

        $schedule->status = 'pending';
    }



    /*
    |--------------------------------------------------------------------------
    | PROCESS ARREARS
    |--------------------------------------------------------------------------
    */

    /*public function processArrears()
    {
        $today = Carbon::today();

        $overdues = ContributionSchedule::with('rule')
            ->where(
                'due_date',
                '<',
                $today
            )
            ->where(
                'status',
                '!=',
                'paid'
            )
            ->get();

        foreach ($overdues as $schedule) {

            $schedule->status = 'overdue';

            $schedule->penalty +=
                $schedule->rule?->penalty_amount ?? 0;

            $schedule->save();
        }
    }*/

    /*public function processArrears()
    {
        $today = Carbon::today();

        // Load schedules that are past due and unpaid
        $overdues = ContributionSchedule::with('borrower', 'rule')
            ->where('due_date', '<', $today)
            ->where('status', '!=', 'paid')
            ->get();

        foreach ($overdues as $schedule) {
            $borrower = $schedule->borrower;
            $regDate = $borrower->registration_date ? Carbon::parse($borrower->registration_date) : $borrower->created_at;
            
            // 🚀 PROTECTION BLOCK: Skip charging penalties if the period belongs to a time before they registered
            if ($schedule->period < $regDate->format('Y-m')) {
                continue; 
            }

            $schedule->status = 'overdue';
            $schedule->penalty += $schedule->rule?->penalty_amount ?? 0;
            $schedule->save();
        }
    }*/

    /*public function processArrears()
    {
        $today = Carbon::today();

        // Load schedules that are past due and unpaid
        $overdues = ContributionSchedule::with('borrower', 'rule')
            ->where('due_date', '<', $today)
            ->where('status', '!=', 'paid')
            ->get();

        foreach ($overdues as $schedule) {
            $borrower = $schedule->borrower;
            if (!$borrower) {
                continue;
            }

            $regDate = $borrower->registration_date
                ? Carbon::parse($borrower->registration_date)
                : $borrower->created_at;

            // Skip charging penalties if the period belongs to a time before they registered
            if ($schedule->period < $regDate->format('Y-m')) {
                continue;
            }

            // Respect the policy's grace_days after due_date before marking overdue or fining
            $graceDays = (int) ($schedule->rule?->grace_days ?? 0);
            $graceDeadline = Carbon::parse($schedule->due_date)->addDays($graceDays);

            if ($today->lte($graceDeadline)) {
                continue;
            }

            // Mark status as overdue
            if ($schedule->status !== 'overdue') {
                $schedule->status = 'overdue';
            }

            // Apply late fee ONLY ONCE per overdue period
            if (!$schedule->penalty_applied) {
                $schedule->penalty = round((float) $schedule->penalty + (float) ($schedule->rule?->penalty_amount ?? 0), 2);
                $schedule->penalty_applied = true;
                $schedule->last_penalty_date = $today;
            }

            if ($schedule->isDirty()) {
                $schedule->save();
            }
        }
    }*/


        public function processArrears()
    {
        $today = Carbon::today();

        // Optional go-live date from settings so historical Excel imports aren't auto-fined
        $goLiveSetting = \App\Models\Setting::where('key', 'go_live_date')->value('value');
        $goLivePeriod = $goLiveSetting ? Carbon::parse($goLiveSetting)->format('Y-m') : null;

        // Load schedules that are past due and unpaid
        $overdues = ContributionSchedule::with('borrower', 'rule')
            ->where('due_date', '<', $today)
            ->where('status', '!=', 'paid')
            ->get();

        foreach ($overdues as $schedule) {
            $borrower = $schedule->borrower;
            if (!$borrower) {
                continue;
            }

            $regDate = $borrower->registration_date
                ? Carbon::parse($borrower->registration_date)
                : $borrower->created_at;

            // Skip periods before member registered
            if ($schedule->period < $regDate->format('Y-m')) {
                continue;
            }

            // Skip auto-penalties for historical periods before the system went live
            if ($goLivePeriod && $schedule->period < $goLivePeriod) {
                continue;
            }

            $graceDays = (int) ($schedule->rule?->grace_days ?? 0);
            $graceDeadline = Carbon::parse($schedule->due_date)->addDays($graceDays);

            if ($today->lte($graceDeadline)) {
                continue;
            }

            if ($schedule->status !== 'overdue') {
                $schedule->status = 'overdue';
            }

            if (!$schedule->penalty_applied) {
                $schedule->penalty = round((float) $schedule->penalty + (float) ($schedule->rule?->penalty_amount ?? 0), 2);
                $schedule->penalty_applied = true;
                $schedule->last_penalty_date = $today;
            }

            if ($schedule->isDirty()) {
                $schedule->save();
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | SHARES LEDGER
    |--------------------------------------------------------------------------
    *

    public function postSharesLedger($contribution)
    {
        $lastBalance = ShareLedger::where(
            'borrower_id',
            $contribution->borrower_id
        )
        ->latest()
        ->value('balance') ?? 0;

        $newBalance =
            $lastBalance
            + $contribution->shares_amount;

        ShareLedger::create([

            'borrower_id' =>
                $contribution->borrower_id,

            'contribution_id' =>
                $contribution->id,

            'transaction_type' =>
                'contribution',

            'description' =>
                'Monthly shares contribution',

            'credit' =>
                $contribution->shares_amount,

            'debit' => 0,

            'balance' =>
                $newBalance,

            'transaction_date' =>
                $contribution->contribution_date,
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | POST INSURANCE LEDGER
    |--------------------------------------------------------------------------
    *

    public function postInsuranceLedger($contribution)
    {
        $lastBalance = InsuranceLedger::where(
            'borrower_id',
            $contribution->borrower_id
        )
        ->latest()
        ->value('balance') ?? 0;

        $newBalance =
            $lastBalance
            + $contribution->insurance_amount;

        InsuranceLedger::create([

            'borrower_id' =>
                $contribution->borrower_id,

            'contribution_id' =>
                $contribution->id,

            'transaction_type' =>
                'contribution',

            'description' =>
                'Insurance/Welfare contribution',

            'credit' =>
                $contribution->insurance_amount,

            'debit' => 0,

            'balance' =>
                $newBalance,

            'transaction_date' =>
                $contribution->contribution_date,
        ]);
    }*/


    /*
    |--------------------------------------------------------------------------
    | DYNAMIC SHARES LEDGER POSTING
    |--------------------------------------------------------------------------
    *
    public function postSharesLedger($contribution, $amount, $periodDate)
    {
        if ($amount <= 0) return;

        $lastBalance = ShareLedger::where('borrower_id', $contribution->borrower_id)
            ->latest('id') // Always order by ID to get the true last row
            ->value('balance') ?? 0;

        ShareLedger::create([
            'borrower_id'      => $contribution->borrower_id,
            'contribution_id'  => $contribution->id,
            'transaction_type' => 'contribution',
            'description'      => "Monthly shares contribution for period: " . Carbon::parse($periodDate)->format('Y-m'),
            'credit'           => $amount,
            'debit'            => 0,
            'balance'          => $lastBalance + $amount,
            'transaction_date' => $periodDate,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | DYNAMIC INSURANCE LEDGER POSTING
    |--------------------------------------------------------------------------
    *
    public function postInsuranceLedger($contribution, $amount, $periodDate)
    {
        if ($amount <= 0) return;

        $lastBalance = InsuranceLedger::where('borrower_id', $contribution->borrower_id)
            ->latest('id')
            ->value('balance') ?? 0;

        InsuranceLedger::create([
            'borrower_id'      => $contribution->borrower_id,
            'contribution_id'  => $contribution->id,
            'transaction_type' => 'contribution',
            'description'      => "Insurance/Welfare contribution for period: " . Carbon::parse($periodDate)->format('Y-m'),
            'credit'           => $amount,
            'debit'            => 0,
            'balance'          => $lastBalance + $amount,
            'transaction_date' => $periodDate,
        ]);
    }*/


    /*
    |--------------------------------------------------------------------------
    | DYNAMIC SHARES LEDGER POSTING (With Memory Running Balance Fix)
    |--------------------------------------------------------------------------
    */
    public function postSharesLedger($contribution, $amount, $periodDate)
    {
        if ($amount <= 0) return;

        // 🏆 THE FIX: Fetch the absolute latest balance row ordered by ID, 
        // fallback to 0 if this is their first ever transaction entry.
        $lastRow = ShareLedger::where('borrower_id', $contribution->borrower_id)
            ->orderBy('id', 'desc')
            ->first();
            
        $lastBalance = $lastRow ? $lastRow->balance : 0;

        /*ShareLedger::create([
            'borrower_id'      => $contribution->borrower_id,
            'contribution_id'  => $contribution->id,
            'transaction_type' => 'contribution',
            'description'      => "Monthly shares contribution for period: " . \Carbon\Carbon::parse($periodDate)->format('Y-m'),
            'credit'           => $amount,
            'debit'            => 0,
            'balance'          => round($lastBalance + $amount, 2), // Clean mathematical incrementation
            'transaction_date' => $periodDate,
        ]);*/

        ShareLedger::create([
            'borrower_id'      => $contribution->borrower_id,
            'contribution_id'  => $contribution->id,
            'transaction_type' => 'contribution',
            // UPDATED: Concatenates both the parsed calendar month period AND the immutable receipt reference number
            'description'      => "Monthly shares contribution for period: " . \Carbon\Carbon::parse($periodDate)->format('Y-m') . ". Receipt: #" . ($contribution->receipt_no ?? $contribution->receipt_number),
            'credit'           => $amount,
            'debit'            => 0,
            'balance'          => round($lastBalance + $amount, 2), // Clean mathematical incrementation
            'transaction_date' => $periodDate,
        ]);
    }

            


    /*
    |--------------------------------------------------------------------------
    | DYNAMIC INSURANCE LEDGER POSTING (With Memory Running Balance Fix)
    |--------------------------------------------------------------------------
    */
    public function postInsuranceLedger($contribution, $amount, $periodDate)
    {
        if ($amount <= 0) return;

        // 🏆 THE FIX: Fetch the absolute latest balance row ordered strictly by ID
        $lastRow = InsuranceLedger::where('borrower_id', $contribution->borrower_id)
            ->orderBy('id', 'desc')
            ->first();
            
        $lastBalance = $lastRow ? $lastRow->balance : 0;

        /*InsuranceLedger::create([
            'borrower_id'      => $contribution->borrower_id,
            'contribution_id'  => $contribution->id,
            'transaction_type' => 'contribution',
            'description'      => "Insurance/Welfare contribution for period: " . \Carbon\Carbon::parse($periodDate)->format('Y-m'),
            'credit'           => $amount,
            'debit'            => 0,
            'balance'          => round($lastBalance + $amount, 2), // Clean mathematical incrementation
            'transaction_date' => $periodDate,
        ]);*/

        InsuranceLedger::create([
            'borrower_id'      => $contribution->borrower_id,
            'contribution_id'  => $contribution->id,
            'transaction_type' => 'contribution',
            // UPDATED: Matches formatting layout exactly for social fund insurance reporting
            'description'      => "Welfare pool insurance asset fraction for period: " . \Carbon\Carbon::parse($periodDate)->format('Y-m') . ". Receipt: #" . ($contribution->receipt_no ?? $contribution->receipt_number),
            'credit'           => $amount,
            'debit'            => 0,
            'balance'          => round($lastBalance + $amount, 2), 
            'transaction_date' => $periodDate,
        ]);

    }



}
