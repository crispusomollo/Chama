<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MemberExitSettlement extends Model
{
    protected $fillable = [
        'borrower_id',
        'exit_date',
        'total_shares_withdrawn',
        'total_insurance_withdrawn',
        'outstanding_loan_offset',
        'unpaid_penalties_offset',
        'net_cash_refunded',
        'transaction_code',
        'payout_channel',
        'exit_reason_minutes',
        'authorized_by_user_id',
    ];

    public function borrower(): BelongsTo
    {
        return $this->belongsTo(Borrower::class);
    }

    public function authorizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'authorized_by_user_id');
    }
}
