<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MeetingAttendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'meeting_id',
        'borrower_id',
        'status',
        'arrival_time',
        'apology_reason',
        'fine_amount',
        'fine_paid',
        'fine_status',
        'contribution_id',
    ];

    protected $casts = [
        'fine_amount' => 'decimal:2',
        'fine_paid'   => 'decimal:2',
    ];

    public function meeting()
    {
        return $this->belongsTo(Meeting::class);
    }

    public function borrower()
    {
        return $this->belongsTo(Borrower::class);
    }

    public function contribution()
    {
        return $this->belongsTo(Contribution::class);
    }

    public function getUnpaidBalanceAttribute(): float
    {
        return max(0, round((float) $this->fine_amount - (float) $this->fine_paid, 2));
    }
}
