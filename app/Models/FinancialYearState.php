<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinancialYearState extends Model
{
    protected $table = 'financial_years_states';

    protected $fillable = [
        'calendar_year',
        'status',
        'closed_at_date',
        'closed_shares_aggregate',
        'closed_reserves_aggregate',
        'audit_closure_notes',
        'closed_by_user_id'
    ];
}

