<?php

namespace App\Services;

use App\Models\Borrower;
use App\Models\Loan;
use App\Models\ContributionSchedule;
use App\Services\SettingService;
use App\Services\RuleService;
use Carbon\Carbon;

class CreditScoringEngineService
{
    /**
     * Compute an advanced, fully parameter-driven credit score for a member (0 to 100).
     */
    public function calculateScore($borrowerId)
    {
        $borrower = Borrower::findOrFail($borrowerId);

        // Fetch dynamic UI system configurations
        $killSwitchMonths = (int) SettingService::get('scoring_defaulter_kill_switch_months', 3);
        $lookbackMonths = (int) SettingService::get('scoring_contribution_lookback_months', 12);
        
        $weightContributions = (float) SettingService::get('scoring_weight_contributions', 30) / 100;
        $weightRepayments = (float) SettingService::get('scoring_weight_repayments', 50) / 100;
        $weightMembershipAge = (float) SettingService::get('scoring_weight_membership_age', 20) / 100;

        $baselineAnchor = (int) SettingService::get('scoring_baseline_score', 65);
        $settlementReward = (int) SettingService::get('scoring_completed_loan_reward', 15);
        $delinquencyPenalty = (int) SettingService::get('scoring_overdue_loan_penalty', 20);

        $ageRewardPerMonth = (int) SettingService::get('scoring_membership_age_reward_per_month', 2);
        $maxAgeRewardCap = (int) SettingService::get('scoring_membership_age_max_reward', 20);

        /*
        |--------------------------------------------------------------------------
        | CRITICAL PARAMETER: THE OVERDUE KILL-SWITCH DEFAULTER GUARD
        |--------------------------------------------------------------------------
        */
        $hasCriticalDefault = Loan::where('borrower_id', $borrowerId)
            ->where('application_status', 'approved')
            ->where('loan_status', 'overdue')
            ->where('due_date', '<', now()->subMonths($killSwitchMonths))
            ->exists();

        if ($hasCriticalDefault) {
            return 0; // Immediate hard kill-switch override (High Risk Blocker)
        }

        /*
        |--------------------------------------------------------------------------
        | 📊 METRIC A: SAVINGS & CONTRIBUTIONS CONSISTENCY (Weighted out of 100 points)
        |--------------------------------------------------------------------------
        */
        $contributionScoreBase = 0;
        $lookbackPeriodString = now()->subMonths($lookbackMonths)->format('Y-m');
        
        $schedules = ContributionSchedule::where('borrower_id', $borrowerId)
            ->where('period', '>=', $lookbackPeriodString)
            ->get();

        if ($schedules->count() > 0) {
            $paidMonths = $schedules->where('status', 'paid')->count();
            $totalMonthsTracked = $schedules->count();
            $contributionScoreBase = ($paidMonths / $totalMonthsTracked) * 100;
        } else {
            $contributionScoreBase = 50; // Stable initial middle ground baseline for new profiles
        }

        /*
        |--------------------------------------------------------------------------
        | 📊 METRIC B: LOAN REPAYMENT CONSISTENCY (ONLY ON DISBURSED/ACTIVE/COMPLETED)
        |--------------------------------------------------------------------------
        | 🚀 CRITICAL RULE MATCH: This ignores un-disbursed ('not_disbursed') loan applications
        | and rejected items completely to protect core auditing history records.
        |--------------------------------------------------------------------------
        *
        $repaymentScoreBase = $baselineAnchor;
        
        $eligibleServicingLoans = Loan::where('borrower_id', $borrowerId)
            ->where('application_status', 'approved')
            ->whereIn('loan_status', ['active', 'ongoing', 'overdue', 'completed']) // 🚀 ONLY DISBURSED OR REPAID
            ->get();

        if ($eligibleServicingLoans->count() > 0) {
            $completedLoansCount = $eligibleServicingLoans->where('loan_status', 'completed')->count();
            $overdueLoansCount = $eligibleServicingLoans->where('loan_status', 'overdue')->count();
            
            // Calculate repayment performance consistency ratios
            $totalAmountPaid = \App\Models\Repayment::whereHas('loan', function($q) use ($borrowerId) {
                    $q->where('borrower_id', $borrowerId)->where('application_status', 'approved');
                })
                ->where('payment_status', 'completed')
                ->sum('amount');

            $totalAmountExpected = $eligibleServicingLoans->sum('total_payable');
            $repaymentRate = $totalAmountExpected > 0 ? ($totalAmountPaid / $totalAmountExpected) * 100 : 0;

            // Apply incremental weights configured from settings UI
            $repaymentScoreBase += ($completedLoansCount * $settlementReward);
            $repaymentScoreBase += ($repaymentRate * 0.25); 

            // Apply strict penalty deductions for active defaulting portfolios
            if ($overdueLoansCount > 0) {
                $repaymentScoreBase -= ($overdueLoansCount * $delinquencyPenalty);
            }
        } else {
            $repaymentScoreBase = 70; // Trustworthy baseline score for first-time borrowers
        }
        
        // Normalize repayment base out of 100 max points
        $repaymentScoreBase = max(0, min(100, $repaymentScoreBase));*/

        /*
        |--------------------------------------------------------------------------
        | 📊 METRIC B: LOAN REPAYMENT CONSISTENCY (WITH THIN-FILE FALLBACKS)
        |--------------------------------------------------------------------------
        */
        // Fetch your new UI-managed fallback parameter score for thin files
        $firstTimeBorrowerBase = (int) SettingService::get('scoring_first_time_borrower_score', 70);

        $eligibleServicingLoans = Loan::where('borrower_id', $borrowerId)
            ->where('application_status', 'approved')
            ->whereIn('loan_status', ['active', 'ongoing', 'overdue', 'completed'])
            ->get();

        if ($eligibleServicingLoans->count() > 0) {
            $repaymentScoreBase = $baselineAnchor;
            $completedLoansCount = $eligibleServicingLoans->where('loan_status', 'completed')->count();
            $overdueLoansCount = $eligibleServicingLoans->where('loan_status', 'overdue')->count();
            
            // Calculate repayment performance consistency ratios
            $totalAmountPaid = \App\Models\Repayment::whereHas('loan', function($q) use ($borrowerId) {
                    $q->where('borrower_id', $borrowerId)->where('application_status', 'approved');
                })
                ->where('payment_status', 'completed')
                ->sum('amount');

            $totalAmountExpected = $eligibleServicingLoans->sum('total_payable');
            $repaymentRate = $totalAmountExpected > 0 ? ($totalAmountPaid / $totalAmountExpected) * 100 : 0;

            // Apply incremental weights configured from settings UI
            $repaymentScoreBase += ($completedLoansCount * $settlementReward);
            $repaymentScoreBase += ($repaymentRate * 0.25); 

            // Apply strict penalty deductions for active defaulting portfolios
            if ($overdueLoansCount > 0) {
                $repaymentScoreBase -= ($overdueLoansCount * $delinquencyPenalty);
            }
        } else {
            // 🚀 THE THIN-FILE RESOLUTION: Assigns the neutral trust anchor if no prior credit exists
            $repaymentScoreBase = $firstTimeBorrowerBase;
        }
        
        // Normalize repayment base out of 100 max points
        $repaymentScoreBase = max(0, min(100, $repaymentScoreBase));


        /*
        |--------------------------------------------------------------------------
        | 📊 METRIC C: CHRONOLOGICAL MEMBERSHIP AGE LOYALTY (Points Over Time)
        |--------------------------------------------------------------------------
        */
        $registrationDate = $borrower->registration_date 
            ? Carbon::parse($borrower->registration_date) 
            : $borrower->created_at;

        // Calculate months active inside the group directory
        $monthsActive = max(1, $registrationDate->diffInMonths(Carbon::now()));
        $ageScoreBase = min($maxAgeRewardCap, $monthsActive * $ageRewardPerMonth);
        
        // Normalize age base to an index score map out of 100 max points
        $ageScoreBase = ($ageScoreBase / $maxAgeRewardCap) * 100;

        /*
        |--------------------------------------------------------------------------
        | 🧠 FINAL CREDIT ENGINE SYNTHESIS: APPLY CORE COMPONENT WEIGHTS
        |--------------------------------------------------------------------------
        */
        $finalScore = ($contributionScoreBase * $weightContributions) + 
                      ($repaymentScoreBase * $weightRepayments) + 
                      ($ageScoreBase * $weightMembershipAge);

        return max(0, min(100, round($finalScore)));
    }

    /**
     * Guardrail Checklist: Verify if member satisfies minimum contribution threshold count (Doesn't have to be recent).
     */
    public function hasMinimumContributions($borrowerId)
    {
        $minRequiredCount = (int) SettingService::get('scoring_min_contributions_threshold', 3);
        
        // 🚀 RESOLVES INTENTION: Counts ALL fully paid contribution schedules across lifetime history
        $lifetimePaidContributionsCount = ContributionSchedule::where('borrower_id', $borrowerId)
            ->where('status', 'paid')
            ->count();

        return $lifetimePaidContributionsCount >= $minRequiredCount;
    }

    /**
     * Evaluate System Recommendation incorporating live active system rule multipliers.
     */
    public function getSystemRecommendation($borrowerId, $requestedAmount)
    {
        $borrower = Borrower::findOrFail($borrowerId);

        // 1. LIQUIDITY FIREWALL VALVE
        /*$currentReserveBalance = \DB::table('loan_reserves')->orderBy('id', 'desc')->value('balance') ?? 0;
        if ($requestedAmount > $currentReserveBalance) {
            return [
                'score' => 0, 'recommendation' => 'auto_rejected',
                'reason' => "Liquidity Lockout: Requested amount exceeds available Chama Loan Reserves. Available capital: KES " . number_format($currentReserveBalance, 2)
            ];
        }*/
        
        $currentReserveBalance = round(\DB::table('loan_reserves')->sum('credit') - \DB::table('loan_reserves')->sum('debit'), 2);
        $activeRule = \App\Models\SystemRule::where('active', true)->orderByDesc('effective_from')->first();
        $rate = $activeRule ? (float) ($activeRule->interest_rate ?? 8.0) : 8.0;
        $netCashRequired = round($requestedAmount * (1 - ($rate / 100)), 2);

        if ($netCashRequired > $currentReserveBalance) {
            return [
                'score' => 0, 'recommendation' => 'auto_rejected',
                'reason' => "Liquidity Lockout: Requested amount exceeds available Chama Loan Reserves. Available capital: KES " . number_format($currentReserveBalance, 2)
            ];
        }


        // 2. LIFETIME PROBATION CHECK
        if (!$this->hasMinimumContributions($borrowerId)) {
            $minRequiredCount = SettingService::get('scoring_min_contributions_threshold', 3);
            return [
                'score' => 0, 'recommendation' => 'auto_rejected',
                'reason' => "Membership probation active. New accounts must have at least {$minRequiredCount} total lifetime paid monthly contributions before borrowing."
            ];
        }

        $score = $this->calculateScore($borrowerId);
        
        // 3. CONCURRENT INDEBTEDNESS CHECK
        $hasRunningLoan = Loan::where('borrower_id', $borrowerId)->where('application_status', 'approved')->whereIn('loan_status', ['active', 'ongoing', 'overdue'])->exists();
        if ($hasRunningLoan) {
            return ['score' => $score, 'recommendation' => 'auto_rejected', 'reason' => 'Member has an active running loan account. Concurrent borrowing is prohibited.'];
        }

        // 4. LOAN SAVINGS MULTIPLIER LIMIT
        $totalSharesSavings = \App\Models\ShareLedger::where('borrower_id', $borrowerId)->orderBy('id', 'desc')->value('balance') ?? 0;
        $activeRule = \App\Services\RuleService::current();
        $multiplierLimit = $activeRule ? (int) $activeRule->loan_multiplier : 3;
        $maxEligibleAmount = $totalSharesSavings * $multiplierLimit;

        if ($requestedAmount > $maxEligibleAmount) {
            return [
                'score' => $score, 'recommendation' => 'auto_rejected',
                'reason' => "Requested amount exceeds maximum limit. Max limit is x{$multiplierLimit} your active savings equity balance (Limit: KES " . number_format($maxEligibleAmount, 2) . ")."
            ];
        }

        /* 5. METRIC BOUNDARIES VERDICT
        if ($score >= 75) {
            return ['score' => $score, 'recommendation' => 'auto_approved', 'reason' => 'Excellent profile credentials. Automatically approved by scoring parameters.'];
        } elseif ($score >= 50) {
            return ['score' => $score, 'recommendation' => 'under_review', 'reason' => 'Fair credentials profile. Awaiting Treasurer physical review assessment.'];
        } else {
            return ['score' => $score, 'recommendation' => 'auto_rejected', 'reason' => 'Credit score falls below minimum risk tolerance parameters.'];
        }*/

        // 5. METRIC BOUNDARIES VERDICT (🚀 UPDATED FOR GLOBAL TOGGLE BYPASS)
        $engineStatus = SettingService::get('scoring_engine_status', 'enabled');

        if ($engineStatus === 'disabled') {
            // If the board turned off scoring, auto-approve any application that passed probation and savings caps
            return [
                'score' => 100, // Pass out a perfect virtual trust score token
                'recommendation' => 'auto_approved',
                'reason' => 'Vetting Exemption Active: Credit risk score calculation bypassed successfully by Board Policy Directive rule parameters. Application authorized via alternative savings limits.'
            ];
        }

        // If enabled, fall straight back onto your standard advanced scoring point matrix rules
        if ($score >= 75) {
            return ['score' => $score, 'recommendation' => 'auto_approved', 'reason' => 'Excellent profile credentials. Automatically approved by scoring parameters.'];
        } elseif ($score >= 50) {
            return ['score' => $score, 'recommendation' => 'under_review', 'reason' => 'Fair credentials profile. Awaiting Treasurer physical review assessment.'];
        } else {
            return ['score' => $score, 'recommendation' => 'auto_rejected', 'reason' => 'Credit score falls below minimum risk tolerance parameters.'];
        }

    }
}

