<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DividendAllocation extends Model
{
    protected $table = 'dividend_allocations';

    protected $fillable = [
        'dividend_log_id',
        'borrower_id',
        'member_shares_snapshot',
        'ownership_percentage',
        'payout_amount',
        'payout_status'
    ];

    public function log(): BelongsTo
    {
        return $this->belongsTo(DividendPayoutsLog::class, 'dividend_log_id');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Borrower::class, 'borrower_id');
    }
}

