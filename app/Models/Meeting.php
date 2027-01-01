<?php

namespace App\Models;

use App\Traits\BelongsToChama;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Meeting extends Model
{
    use HasFactory, BelongsToChama;

    protected $fillable = [
        'chama_id',
        'sitting_number',
        'title',
        'meeting_type',
        'meeting_date',
        'start_time',
        'end_time',
        'location_type',
        'venue_or_link',
        'quorum_required',
        'quorum_met',
        'status',
        'agenda',
        'minutes_body',
        'matters_arising',
        'chairperson_id',
        'secretary_id',
        'created_by',
        'finalized_at',
    ];

    protected $casts = [
        'meeting_date' => 'date',
        'quorum_met'   => 'boolean',
        'finalized_at' => 'datetime',
    ];

    public function attendances()
    {
        return $this->hasMany(MeetingAttendance::class);
    }

    public function resolutions()
    {
        return $this->hasMany(MeetingResolution::class);
    }

    public function actionItems()
    {
        return $this->hasMany(MeetingActionItem::class);
    }

    public function chairperson()
    {
        return $this->belongsTo(Borrower::class, 'chairperson_id');
    }

    public function secretary()
    {
        return $this->belongsTo(Borrower::class, 'secretary_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
