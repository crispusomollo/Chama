<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Malipo extends Model
{
    protected $table = 'malipo_records';

    protected $fillable = [
        'deni_id', 'amount_paid', 'payment_date', 'malipo_channel',
        'transaction_reference_code', 'particulars_notes', 'received_by_user_id'
    ];

    /**
     * Link back to the parent credit application row entry.
     */
    public function deni(): BelongsTo
    {
        return $this->belongsTo(Deni::class, 'deni_id');
    }

    /**
     * Link to the user officer who received the cash.
     */
    public function collector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by_user_id');
    }
}

