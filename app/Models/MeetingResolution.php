<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MeetingResolution extends Model
{
    protected $fillable = [
        'meeting_id',
        'resolution_code',
        'title',
        'description',
        'category',
        'votes_for',
        'votes_against',
        'votes_abstain',
        'outcome',
        'proposed_by_borrower_id',
        'seconded_by_borrower_id',
    ];

    public function meeting(): BelongsTo
    {
        return $this->belongsTo(Meeting::class);
    }

    public function proposer(): BelongsTo
    {
        return $this->belongsTo(Borrower::class, 'proposed_by_borrower_id');
    }

    public function seconder(): BelongsTo
    {
        return $this->belongsTo(Borrower::class, 'seconded_by_borrower_id');
    }
}

