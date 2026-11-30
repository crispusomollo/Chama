<?php

namespace App\Services;

use App\Models\Loan;
use App\Models\LoanHistory;

class LoanTimelineService
{
    public static function record(
        Loan $loan,
        string $event,
        ?string $description = null,
        array $metadata = []
    ) {
        LoanHistory::create([
            'loan_id' => $loan->id,
            'user_id' => auth()->id(),
            'event' => $event,
            'description' => $description,
            'metadata' => $metadata,
        ]);
    }
}
