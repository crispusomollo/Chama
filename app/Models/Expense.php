<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    protected $table = 'expenses';

    protected $fillable = [
        'expense_date',
        'category',
        'amount',
        'payment_method',
        'reference_number',
        'description',
        'recorded_by_user_id',
        'attachment_path'
    ];

    /**
     * Relationship to fetch the system user/officer who logged this outlay record.
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }
}

