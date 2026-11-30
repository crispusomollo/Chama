<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RetainedEarningsLedger extends Model
{
    protected $table = 'retained_earnings_ledger';

    protected $fillable = [
        'borrower_id',
        'transaction_type',
        'reference_code',
        'amount',
        'description_particulars',
        'running_balance',
        'logged_by_user_id'
    ];

    /**
     * Relationship mapping back to the member who originated this equity retention chunk.
     */
    public function originator(): BelongsTo
    {
        return $this->belongsTo(Borrower::class, 'borrower_id');
    }

    /**
     * Relationship mapping to the internal administrative controller who logged the row.
     */
    public function authorizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'logged_by_user_id');
    }
}

