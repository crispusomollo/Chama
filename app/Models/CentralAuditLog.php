<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CentralAuditLog extends Model
{
    /**
     * The table associated with the model.
     * @var string
     */
    protected $table = 'central_audit_logs';

    /**
     * The attributes that aren't mass assignable.
     * @var array
     */
    protected $guarded = [];

    /**
     * The attributes that should be cast.
     * @var array
     */
    protected $casts = [
        'before_state' => 'array', // Automatically decodes json to array formats on the fly [source: 2]
        'after_state'  => 'array',
    ];

    /**
     * Relationship mapping link back to the administrative user actor.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

