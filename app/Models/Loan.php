<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Services\LoanTimelineService;

class Loan extends Model
{
    protected $fillable = [

        /*
        |--------------------------------------------------------------------------
        | RELATIONSHIPS
        |--------------------------------------------------------------------------
        */

        'borrower_id',

        /*
        |--------------------------------------------------------------------------
        | LOAN DETAILS
        |--------------------------------------------------------------------------
        */

        'requested_amount',
        'approved_amount',
        'net_disbursed_amount',

        'amount',
        'principal_amount',

        'interest_rate',
        'interest_amount',
        'interest_paid',

        'duration_months',

        'loan_date',
        'due_date',

        'disbursed_at',
        'disbursement_date',
        'disbursed_by',
        
        'approved_at',
        'approved_by',

        'reviewer_notes',
        //'reviewed_by',
        //'reviewed_at',

        /*
        |--------------------------------------------------------------------------
        | FINANCIALS
        |--------------------------------------------------------------------------
        */

        'total_payable',
        'monthly_installment',
        'balance',

        'total_repaid',
        'outstanding_balance',

        'penalty_amount',
        'penalty_applied',
        'penalty_months_applied',
        'penalties_paid',

        /*
        |--------------------------------------------------------------------------
        | CREDIT ENGINE
        |--------------------------------------------------------------------------
        */

        'credit_score',
        'system_recommendation',

        /*
        |--------------------------------------------------------------------------
        | LIFECYCLE
        |--------------------------------------------------------------------------
        */

        'application_status',
        'loan_status',

        'completed_at',
    ];

    /*
    |--------------------------------------------------------------------------
    | RELATIONSHIPS
    |--------------------------------------------------------------------------
    */

    public function borrower()
    {
        //return $this->belongsTo(Borrower::class);
        return $this->belongsTo(Borrower::class, 'borrower_id');
    }

    public function repayments()
    {
        return $this->hasMany(Repayment::class);
    }

    /*
    |--------------------------------------------------------------------------
    | QUERY SCOPES
    |--------------------------------------------------------------------------
    */

    public function scopeApplications($query)
    {
        return $query->whereIn('application_status', [

            'pending',
            'under_review',
            'auto_approved',
            'auto_rejected',

        ]);
    }

    public function scopeReviewQueue($query)
    {
        return $query
            ->whereIn('application_status', [

                'approved',
                'rejected',

            ])
            ->where('loan_status', 'not_disbursed');
    }

    public function scopeActiveLoans($query)
    {
        return $query->whereIn('loan_status', [

            'active',
            'ongoing',

        ]);
    }

    public function scopeOverdueLoans($query)
    {
        return $query->where('loan_status', 'overdue');
    }

    public function scopeCompletedLoans($query)
    {
        return $query->where('loan_status', 'completed');
    }

    /*
    |--------------------------------------------------------------------------
    | TOTAL REPAID
    |--------------------------------------------------------------------------
    */

    public function totalRepaid()
    {
        return $this->repayments()->sum('amount');
    }


    /*
    |--------------------------------------------------------------------------
    | LAST REPAYMENT
    |--------------------------------------------------------------------------
    */

    public function lastRepayment()
    {
        return $this->repayments()
            ->latest('payment_date')
            ->first();
    }

    /*
    |--------------------------------------------------------------------------
    | RECONCILIATION ENGINE
    |--------------------------------------------------------------------------
    */

    /*public function recalculateLoan()
    {
        $paid = $this->totalRepaid();

        /*
        |--------------------------------------------------------------------------
        | BALANCE
        |--------------------------------------------------------------------------
        

        $this->balance = $this->total_payable - $paid;

        if ($this->balance < 0) {

            $this->balance = 0;
        }

        /*
        |--------------------------------------------------------------------------
        | STATUS ENGINE
        |--------------------------------------------------------------------------
        

        if ($this->balance <= 0) {

            $this->loan_status = 'completed';
        }

        elseif ($paid > 0) {

            $this->loan_status = 'ongoing';
        }

        elseif ($this->disbursement_date) {

            $this->loan_status = 'active';
        }

        /*
        |--------------------------------------------------------------------------
        | OVERDUE CHECK
        |--------------------------------------------------------------------------
        

        if (
            $this->due_date &&
            now()->greaterThan($this->due_date) &&
            $this->balance > 0
        ) {

            $this->loan_status = 'overdue';
        }

        $this->save();
    }*/


        /******WORKING********/

    /*public function recalculateLoan()
    {
    
        $previousStatus = $this->getOriginal('loan_status');
        $paid = round($this->totalRepaid(), 2);

        /*
        |--------------------------------------------------------------------------
        | FINANCIALS
        |--------------------------------------------------------------------------
        *

        $balance = round(
            $this->total_payable - $paid,
            2
        );

        if ($balance < 0) {
            $balance = 0;
        }

        $this->balance = $balance;

        $this->total_repaid = $paid;

        $this->outstanding_balance = $balance;

        /*
        |--------------------------------------------------------------------------
        | STATUS ENGINE
        |--------------------------------------------------------------------------
        */

        /*if ($balance <= 0) {

            $this->loan_status = 'completed';

            if (!$this->completed_at) {
                $this->completed_at = now();
            }*
        
            $settlementTolerance = 0.50;

            if ($balance <= $settlementTolerance) {

            $balance = 0;

                $this->balance = 0;

                $this->outstanding_balance = 0;

                $this->loan_status = 'completed';

            if (!$this->completed_at) {
                $this->completed_at = now();
            }

        } elseif ($paid > 0) {

            $this->loan_status = 'ongoing';

            $this->completed_at = null;

        } elseif ($this->disbursement_date || $this->disbursed_at) {

            $this->loan_status = 'active';

        }

        /*
        |--------------------------------------------------------------------------
        | OVERDUE CHECK
        |--------------------------------------------------------------------------
        *

        if (
            $this->due_date &&
            now()->greaterThan($this->due_date) &&
            $balance > 0
        ) {
            $this->loan_status = 'overdue';
        }

        $this->save();

 
        if (
            $previousStatus !== 'overdue' &&
            $this->loan_status === 'overdue'
        )
        {
            LoanTimelineService::record(
            $this,
            'loan_overdue',
            'Loan moved to overdue status'
            );
        }

        if ($balance <= $settlementTolerance) {

            $balance = 0;

            $this->balance = 0;

            $this->outstanding_balance = 0;

            $this->loan_status = 'completed';

        if (!$this->completed_at) {
            $this->completed_at = now();
        }
      }


      if (
            $previousStatus !== 'completed'
            && $this->loan_status === 'completed'
        ) {

        LoanTimelineService::record(

        $this,

        'loan_completed',

        'Loan fully settled'

        );
    }


    if (!$this->completed_at) {

    $this->completed_at = now();

    LoanTimelineService::record(
        $this,
        'loan_completed',
        'Loan fully settled'
        );
    }


    }


    //Generate Schedule Automatically 

    public function generateSchedule()
    {
        /*
        |--------------------------------------------------------------------------
        | CLEAR OLD SCHEDULE
        |--------------------------------------------------------------------------
        *

        $this->schedules()->delete();

        /*
        |--------------------------------------------------------------------------
        | LOAN VALUES
        |--------------------------------------------------------------------------
        *

        $balance = $this->total_payable;

        $months = $this->duration_months;

        $monthlyPrincipal =
            $this->amount / $months;

        $monthlyInterest =
            $this->interest_amount / $months;

        $monthlyInstallment =
            $this->monthly_installment;

        /*
        |--------------------------------------------------------------------------
        | BUILD SCHEDULE
        |--------------------------------------------------------------------------
        *

        for ($i = 1; $i <= $months; $i++) {

            $balance -= $monthlyInstallment;

            $this->schedules()->create([

                'installment_number' => $i,

                'due_date' => now()->addMonths($i),

                'principal_amount' => $monthlyPrincipal,

                'interest_amount' => $monthlyInterest,

                'installment_amount' => $monthlyInstallment,

                'balance_after' => max($balance, 0),

                'status' => 'pending',
            ]);
          }
        } END OF WORKING */


    //NEW MODIFIED


    /*
    |--------------------------------------------------------------------------
    | FIXED RECONCILIATION ENGINE (Safe from Infinite Loops)
    |--------------------------------------------------------------------------
    */
    public function recalculateLoan()
    {
        $previousStatus = $this->getOriginal('loan_status');
        $paid = round($this->totalRepaid(), 2);
        $settlementTolerance = 0.50;

        /*$balance = round($this->total_payable - $paid, 2);
        if ($balance < 0) {
            $balance = 0;
        }*/
        
        $totalOwedWithPenalties = round((float) $this->total_payable + (float) ($this->penalty_amount ?? 0), 2);
        $balance = round($totalOwedWithPenalties - $paid, 2);
        if ($balance < 0) {
            $balance = 0;
        }


        $this->balance = $balance;
        $this->total_repaid = $paid;
        $this->outstanding_balance = $balance;

        /*
        |--------------------------------------------------------------------------
        | STATUS CALCULATION
        |--------------------------------------------------------------------------
        */
        if ($balance <= $settlementTolerance) {
            $this->balance = 0;
            $this->outstanding_balance = 0;
            $this->loan_status = 'completed';
            
            // Only set a timestamp if it isn't set yet
            if (!$this->completed_at) {
                $this->completed_at = now();
            }
        } elseif ($paid > 0) {
            $this->loan_status = 'ongoing';
            $this->completed_at = null;
        } elseif ($this->disbursement_date || $this->disbursed_at) {
            $this->loan_status = 'active';
            $this->completed_at = null;
        }

        /*
        |--------------------------------------------------------------------------
        | OVERDUE VALIDATION BOUNDARY
        |--------------------------------------------------------------------------
        */
        if ($this->due_date && now()->greaterThan(\Carbon\Carbon::parse($this->due_date)) && $this->balance > 0) {
            $this->loan_status = 'overdue';
        }

        // 🚀 THE CRITICAL FIX: Use quietSave() or save directly without triggering loops
        $this->save();

        /*
        |--------------------------------------------------------------------------
        | TIMELINE LOGGER HOOKS (Now isolated safely out of loop scope)
        |--------------------------------------------------------------------------
        */
        if ($previousStatus !== 'overdue' && $this->loan_status === 'overdue') {
            LoanTimelineService::record($this, 'loan_overdue', 'Loan moved to overdue status');
        }

        if ($previousStatus !== 'completed' && $this->loan_status === 'completed') {
            LoanTimelineService::record($this, 'loan_completed', 'Loan fully settled');
        }
    }

    /*
    |--------------------------------------------------------------------------
    | FIXED REPAYMENT CALENDAR GENERATOR (Locked to Disbursement Date)
    |--------------------------------------------------------------------------
    *
    public function generateSchedule()
    {
        $this->schedules()->delete();

        $balance = $this->total_payable;
        $months = $this->duration_months;

        $monthlyPrincipal = $this->amount / $months;
        $monthlyInterest = $this->interest_amount / $months;
        $monthlyInstallment = $this->monthly_installment;

        // 🚀 THE FIX: Calculate calendar months starting from the base loan date
        $startDate = $this->disbursed_at ? \Carbon\Carbon::parse($this->disbursed_at) : \Carbon\Carbon::parse($this->loan_date);

        for ($i = 1; $i <= $months; $i++) {
            $balance -= $monthlyInstallment;
            
            // Increment cleanly based on the base date signature
            $calculatedDueDate = (clone $startDate)->addMonths($i);

            $this->schedules()->create([
                'installment_number' => $i,
                'due_date'           => $calculatedDueDate->format('Y-m-d'),
                'principal_amount'   => round($monthlyPrincipal, 2),
                'interest_amount'    => round($monthlyInterest, 2),
                'installment_amount' => round($monthlyInstallment, 2),
                'balance_after'      => max(round($balance, 2), 0),
                'status'             => 'pending',
            ]);
        }
    }*/

        public function generateSchedule()
    {
        $this->schedules()->delete();

        $balance = (float) $this->total_payable;
        $months = max(1, (int) $this->duration_months);

        $netDisbursed = (float) ($this->net_disbursed_amount ?? ($this->amount - $this->interest_amount));
        $monthlyPrincipal = $netDisbursed / $months;
        $monthlyInterest = ((float) $this->interest_amount) / $months;
        $monthlyInstallment = (float) $this->monthly_installment;

        $startDate = $this->disbursed_at ? \Carbon\Carbon::parse($this->disbursed_at) : \Carbon\Carbon::parse($this->loan_date);

        for ($i = 1; $i <= $months; $i++) {
            $balance -= $monthlyInstallment;
            $calculatedDueDate = (clone $startDate)->addMonths($i);

            $this->schedules()->create([
                'installment_number' => $i,
                'due_date'           => $calculatedDueDate->format('Y-m-d'),
                'principal_amount'   => round($monthlyPrincipal, 2),
                'interest_amount'    => round($monthlyInterest, 2),
                'installment_amount' => round($monthlyInstallment, 2),
                'balance_after'      => max(round($balance, 2), 0),
                'status'             => 'pending',
            ]);
        }
    }


    /*
    |--------------------------------------------------------------------------
    | STATE HELPERS
    |--------------------------------------------------------------------------
    */

    public function canRepay()
    {
        return in_array($this->loan_status, [

            'active',
            'ongoing',
            'overdue',

        ]);
    }

    public function canDisburse()
    {
        return
            $this->application_status === 'approved' &&
            $this->loan_status === 'not_disbursed';
    }

    //public function isCompleted()
    //{
    //    return $this->loan_status === 'completed';
    //}
    public function isCompleted()
    {
    return $this->loan_status === 'completed'
        || $this->balance <= 0;
    }

    public function isOverdue()
    {
        return $this->loan_status === 'overdue';
    }

    public function schedules()
    {
    return $this->hasMany(
        LoanSchedule::class
    );
    }


    //Auto-Calculate Overdue Loans

    //public function isOverdue() {
    //    return now()->gt($this->due_date)
    //    && $this->balance > 0;
    //}

    /*public function applyPenalty()
    {
        /*
        |--------------------------------------------------------------------------
        | PREVENT DOUBLE PENALTY
        |--------------------------------------------------------------------------
        *

        if ($this->penalty_applied) {
        return;
        }

        /*
        |--------------------------------------------------------------------------
        | SIMPLE 5% PENALTY
        |--------------------------------------------------------------------------
        *

        $penalty =
            $this->balance * 0.05;

        /*
        |--------------------------------------------------------------------------
        | UPDATE LOAN
        |--------------------------------------------------------------------------
        *

        $this->update([

            'loan_status' => 'overdue',

            'penalty_amount' => $penalty,

            'penalty_applied' => true,

            'balance' => $this->balance + $penalty,
        ]);

            /*LoanTimelineService::record(

            $this,

            'loan_overdue',

            "Penalty applied: KES {$penalty}"

            );*/

        /*LoanTimelineService::record(
            $this,
            'loan_overdue',
            'Loan marked as overdue and penalty applied',
            [
                'penalty' => $penalty
            ]
        );

    }*/

    /*public static function processOverdues()
    {
        $loans = self::whereIn('loan_status', [

            'active',
            'ongoing',

        ])->get();

        foreach ($loans as $loan) {

            if ($loan->isOverdue()) {

                $loan->applyPenalty();
            }
        }
    }*/


    /*public function applyPenalty()
    {
        if (!$this->due_date || $this->balance <= 0) {
            return;
        }

        $dueDate = \Carbon\Carbon::parse($this->due_date)->startOfDay();
        $today = \Carbon\Carbon::today();

        if ($today->lte($dueDate)) {
            return;
        }

        $rule = \App\Models\SystemRule::where('active', true)->orderByDesc('effective_from')->first();
        $graceDays = $rule ? (int) ($rule->grace_days ?? 0) : 0;

        if ($today->lte($dueDate->copy()->addDays($graceDays))) {
            return;
        }

        // Month 1 overdue starts immediately after due_date + grace_days; every 30 days adds another month
        $daysOverdue = $dueDate->copy()->addDays($graceDays)->diffInDays($today);
        $overdueMonthsElapsed = (int) floor($daysOverdue / 30) + 1;

        $alreadyAppliedMonths = (int) ($this->penalty_months_applied ?? 0);
        $monthsToCharge = $overdueMonthsElapsed - $alreadyAppliedMonths;

        if ($monthsToCharge <= 0) {
            if ($this->loan_status !== 'overdue') {
                $this->update(['loan_status' => 'overdue']);
            }
            return;
        }

        $penaltyRate = $rule ? (float) ($rule->overdue_penalty_rate ?? 8.0) : 8.0;
        $basePrincipal = (float) ($this->principal_amount ?? $this->approved_amount ?? $this->amount);
        $monthlyPenalty = round(($basePrincipal * $penaltyRate) / 100, 2);
        $additionalPenalty = round($monthlyPenalty * $monthsToCharge, 2);

        $this->update([
            'loan_status'            => 'overdue',
            'penalty_amount'         => round(($this->penalty_amount ?? 0) + $additionalPenalty, 2),
            'penalty_applied'        => true,
            'penalty_months_applied' => $overdueMonthsElapsed,
            'balance'                => round($this->balance + $additionalPenalty, 2),
            'outstanding_balance'    => round($this->balance + $additionalPenalty, 2),
        ]);

        LoanTimelineService::record(
            $this,
            'loan_overdue',
            "Overdue Penalty Applied (Month #{$overdueMonthsElapsed} @ {$penaltyRate}% of Principal): +KES " . number_format($additionalPenalty, 2),
            ['penalty' => $additionalPenalty, 'months_elapsed' => $overdueMonthsElapsed]
        );
    }*/

    /*public function applyPenalty()
    {
        if (!$this->due_date || $this->balance <= 0) {
            return;
        }

        $dueDate = \Carbon\Carbon::parse($this->due_date)->startOfDay();
        $today = \Carbon\Carbon::today();

        if ($today->lte($dueDate)) {
            return;
        }

        $rule = \App\Models\SystemRule::where('active', true)->orderByDesc('effective_from')->first();
        $graceDays = $rule ? (int) ($rule->grace_days ?? 0) : 0;

        if ($today->lte($dueDate->copy()->addDays($graceDays))) {
            return;
        }

        // Month 1 overdue starts immediately after due_date + grace_days; every 30 days adds another month
        $daysOverdue = $dueDate->copy()->addDays($graceDays)->diffInDays($today);
        $overdueMonthsElapsed = (int) floor($daysOverdue / 30) + 1;

        $alreadyAppliedMonths = (int) ($this->penalty_months_applied ?? 0);
        $monthsToCharge = $overdueMonthsElapsed - $alreadyAppliedMonths;

        if ($monthsToCharge <= 0) {
            if ($this->loan_status !== 'overdue') {
                $this->update(['loan_status' => 'overdue']);
            }
            return;
        }

        $penaltyRate = $rule ? (float) ($rule->overdue_penalty_rate ?? 8.0) : 8.0;
        $runningBalance = (float) $this->balance;
        $additionalPenalty = 0.0;

        // Apply penalty against the outstanding balance for each elapsed overdue month
        for ($m = 0; $m < $monthsToCharge; $m++) {
            $monthCharge = round(($runningBalance * $penaltyRate) / 100, 2);
            $additionalPenalty = round($additionalPenalty + $monthCharge, 2);
            $runningBalance = round($runningBalance + $monthCharge, 2);
        }

        $this->update([
            'loan_status'            => 'overdue',
            'penalty_amount'         => round(($this->penalty_amount ?? 0) + $additionalPenalty, 2),
            'penalty_applied'        => true,
            'penalty_months_applied' => $overdueMonthsElapsed,
            'balance'                => $runningBalance,
            'outstanding_balance'    => $runningBalance,
        ]);

        LoanTimelineService::record(
            $this,
            'loan_overdue',
            "Overdue Penalty Applied (Month #{$overdueMonthsElapsed} @ {$penaltyRate}% of Outstanding Balance): +KES " . number_format($additionalPenalty, 2),
            ['penalty' => $additionalPenalty, 'months_elapsed' => $overdueMonthsElapsed]
        );
    }*/

    public function applyPenalty()
    {
        if (!$this->due_date || $this->balance <= 0) {
            return;
        }

        $dueDate = \Carbon\Carbon::parse($this->due_date)->startOfDay();
        $today = \Carbon\Carbon::today();

        if ($today->lte($dueDate)) {
            return;
        }

        $rule = \App\Models\SystemRule::where('active', true)->orderByDesc('effective_from')->first();
        $graceDays = $rule ? (int) ($rule->grace_days ?? 0) : 0;

        if ($today->lte($dueDate->copy()->addDays($graceDays))) {
            return;
        }

        // Month 1 overdue starts immediately after due_date + grace_days; every 30 days adds another month
        $daysOverdue = $dueDate->copy()->addDays($graceDays)->diffInDays($today);
        $overdueMonthsElapsed = (int) floor($daysOverdue / 30) + 1;

        $alreadyAppliedMonths = (int) ($this->penalty_months_applied ?? 0);
        $monthsToCharge = $overdueMonthsElapsed - $alreadyAppliedMonths;

        if ($monthsToCharge <= 0) {
            if ($this->loan_status !== 'overdue') {
                $this->update(['loan_status' => 'overdue']);
            }
            return;
        }

        $penaltyRate = $rule ? (float) ($rule->overdue_penalty_rate ?? 8.0) : 8.0;
        $runningBalance = (float) $this->balance;
        $additionalPenalty = 0.0;

        // Apply overdue rate against the outstanding balance for each elapsed overdue month
        for ($m = 0; $m < $monthsToCharge; $m++) {
            $monthCharge = round(($runningBalance * $penaltyRate) / 100, 2);
            $additionalPenalty = round($additionalPenalty + $monthCharge, 2);
            $runningBalance = round($runningBalance + $monthCharge, 2);
        }

        $this->update([
            'loan_status'            => 'overdue',
            'penalty_amount'         => round(($this->penalty_amount ?? 0) + $additionalPenalty, 2),
            'penalty_applied'        => true,
            'penalty_months_applied' => $overdueMonthsElapsed,
            'balance'                => $runningBalance,
            'outstanding_balance'    => $runningBalance,
        ]);

        LoanTimelineService::record(
            $this,
            'loan_overdue',
            "Overdue Penalty Applied (Month #{$overdueMonthsElapsed} @ {$penaltyRate}% of Outstanding Balance): +KES " . number_format($additionalPenalty, 2),
            ['penalty' => $additionalPenalty, 'months_elapsed' => $overdueMonthsElapsed]
        );
    }



    public static function processOverdues()
    {
        $loans = self::whereIn('loan_status', ['active', 'ongoing', 'overdue'])
            ->where('balance', '>', 0)
            ->get();

        foreach ($loans as $loan) {
            $loan->applyPenalty();
        }
    }


    public function approvedBy()
    {
        return $this->belongsTo(
            User::class,
            'approved_by'
        );
    }

    public function disbursedBy()
    {
        return $this->belongsTo(
            User::class,
            'disbursed_by'
        );
    }


    public function healthStatus()
    {
        if ($this->loan_status === 'completed') {
            return 'healthy';
        }

        if ($this->penalty_amount > 0) {
            return 'watchlist';
        }

        if (
            now()->gt($this->due_date) &&
            $this->balance > 0
        ) {
            return 'non_performing';
        }

        return 'performing';
    }

    public function histories()
	{
    return $this->hasMany(LoanHistory::class)
        ->latest();
	}

    // In app/Models/Loan.php

    public function getStatusAttribute()
    {
        // If the loan is not yet disbursed, it's not "active"
        if ($this->loan_status === 'not_disbursed') {
            return 'Pending/Not Disbursed';
        }

        // If the balance is zero or negative, it's fully paid
        if ($this->balance <= 0) {
            return 'Paid';
        }

        // Check if the due date has passed
        if (\Carbon\Carbon::parse($this->due_date)->isPast()) {
            return 'Overdue';
        }

        // Otherwise, it's currently active
        return 'Active';
    }

}
