<?php

namespace App\Services\Reports;

use App\Models\Loan;
use App\Models\Repayment;
use App\Models\Borrower;

class RiskReportService
{
    public function metrics(): array
    {
        $parPortfolio = Loan::where(
            'loan_status',
            'overdue'
        )->sum('outstanding_balance');

        $recoveredFromOverdue = Repayment::where(
            'status',
            'completed'
        )
        ->whereHas('loan', fn ($q) =>
            $q->where('loan_status', 'overdue')
        )
        ->sum('amount');
        

        $recoveryRate = $parPortfolio > 0
            ? ($recoveredFromOverdue / $parPortfolio) * 100
            : 0;

        return [
            'parPortfolio' => $parPortfolio,
            'recoveryRate' => $recoveryRate,
            'topDefaulters' => $this->topDefaulters(),
            'highRiskBorrowers' => $this->highRiskBorrowers(),
            'portfolioAtRisk' => $parPortfolio,
        ];
    }

    /*public function topDefaulters()
    {
        return Loan::with('borrower')
            ->where('loan_status', 'overdue')
            ->orderByDesc('outstanding_balance')
            ->take(10)
            ->get();
    }*/

    private function topDefaulters()
    {
        return \App\Models\Loan::with('borrower')
            ->where('loan_status', 'overdue')
            ->orderByDesc('outstanding_balance')
            ->take(10)
            ->get();
    }

    /*public function highRiskBorrowers()
    {
        return Borrower::withCount([
                'loans as overdue_loans_count' => function ($q) {
                    $q->where('loan_status', 'overdue');
                }
            ])
            ->having('overdue_loans_count', '>', 0)
            ->orderByDesc('overdue_loans_count')
            ->take(10)
            ->get();
    }*/

    public function highRiskBorrowers()
    {
        return \App\Models\Borrower::withCount([
            'loans as overdue_loans_count' => function ($q) {
                $q->where('loan_status', 'overdue');
            }
        ])
        ->where('overdue_loans_count', '>', 0) // ✅ FIX HERE
        ->orderByDesc('overdue_loans_count')
        ->take(10)
        ->get();
    }

    /*public function highRiskBorrowers()
    {
        return \App\Models\Borrower::select('borrowers.*')
            ->selectSub(function ($q) {
                $q->from('loans')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('loans.borrower_id', 'borrowers.id')
                    ->where('loan_status', 'overdue');
            }, 'overdue_loans_count')
            ->having('overdue_loans_count', '>', 0)
            ->orderByDesc('overdue_loans_count')
            ->take(10)
            ->get();
    }*/
}