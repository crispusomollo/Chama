<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemRule extends Model
{
        protected $fillable = [
        'chama_id',
        'name',
        'effective_from',
        'monthly_contribution',
        'registration_fee',
        'shares_allocation',
        'insurance_allocation',
        'penalty_amount',
        'overdue_penalty_rate',
        'grace_days',
        'interest_rate',
        'loan_multiplier',
        'max_repayment_months',
        'exit_refund_percentage',
        'active',
        'notes',

        'meeting_lateness_fine',
        'meeting_absence_fine',
        'quorum_percentage',

    ];


    protected $casts = [

        'effective_from' => 'date',

        'active' => 'boolean',
    ];


    public function contributions()
    {
        return $this->hasMany(
            Contribution::class,
            'rule_id'
        );
    }
}
