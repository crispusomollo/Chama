<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DividendPayoutsLog extends Model
{
    protected $table = 'dividend_payouts_logs';

    protected $fillable = [
        'financial_year',
        'total_profit_pool',
        'total_group_shares_base',
        'status',
        'board_resolution_minutes',
        'authorized_by_user_id'
    ];

    public function allocations(): HasMany
    {
        return $this->hasMany(DividendAllocation::class, 'dividend_log_id');
    }

    public function authorizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'authorized_by_user_id');
    }
}

