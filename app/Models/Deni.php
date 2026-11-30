<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Deni extends Model
{
    protected $table = 'deni_applications';

    protected $fillable = [
        'borrower_id', 'amount_requested', 'principal_disbursed', 'interest_accrued',
        'total_payable', 'outstanding_balance', 'penalty_accumulated', 'repayment_period_months',
        'monthly_installment', 'approval_status', 'deni_status', 'application_date',
        'disbursed_at_date', 'maturity_date', 'authorized_by_user_id', 'credit_officer_notes'
    ];

    /**
     * Link directly back to the member borrower file.
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Borrower::class, 'borrower_id');
    }

    /**
     * Track all sub-repayments linked to this loan.
     */
    public function malipoHistory(): HasMany
    {
        return $this->hasMany(Malipo::class, 'deni_id');
    }
}

