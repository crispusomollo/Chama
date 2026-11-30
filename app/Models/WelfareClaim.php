<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WelfareClaim extends Model
{
    use HasFactory;

    protected $fillable = [
        'member_id',
        'claim_type',
        'amount_requested',
        'amount_approved',
        'amount',
        'status',
        'description',
        'attachment_path',
        'reviewed_by',
        'reviewed_at',
        'rejection_reason',
    ];

    /**
     * Get the member who submitted the welfare claim.
     */
    public function member(): BelongsTo
    {
        // Change 'User::class' to 'Member::class' if your member table uses a different model
        return $this->belongsTo(Borrower::class, 'member_id');
    }

    /**
     * Get the official/admin who reviewed the claim.
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }


}

