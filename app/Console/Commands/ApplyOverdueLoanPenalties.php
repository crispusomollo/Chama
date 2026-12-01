<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Loan;
use Carbon\Carbon;

/*class ApplyOverdueLoanPenalties extends Command
{
    protected $signature = 'chama:apply-penalties';
    protected $description = 'Automatically sweeps active credit books and appends fine penalties to overdue installment profiles at midnight.';

    public function handle()
    {
        // 1. Locate all active or ongoing credit contracts past their due deadlines
        $overdueLoans = Loan::whereIn('loan_status', ['active', 'ongoing', 'overdue'])
            ->where('due_date', '<', Carbon::today())
            ->get();

        foreach ($overdueLoans as $loan) {
            // Define standard flat fine penalty (e.g., KES 200) or calculate percentage rates
            $flatFineCharge = 200.00; 

            $loan->increment('penalty_amount', $flatFineCharge);
            $loan->update(['loan_status' => 'overdue']);

            \App\Services\LoanTimelineService::record(
                $loan, 
                'penalty_applied', 
                "Automated System Sweep: Appended overdue compliance penalty fine of KES " . number_format($flatFineCharge, 2) . " due to missed final maturity deadline."
            );
        }

        $this->info('🚀 Overdue credit sweep complete. Penalties appended to ledger tracks.');
    }
}*/

class ApplyOverdueLoanPenalties extends Command
{
    protected $signature = 'chama:apply-penalties';
    protected $description = 'Automatically sweeps active credit books and appends recurring monthly percentage penalties to overdue loans.';

    public function handle()
    {
        Loan::processOverdues();
        $this->info('🚀 Overdue credit sweep complete. Recurring monthly penalties applied.');
    }
}

