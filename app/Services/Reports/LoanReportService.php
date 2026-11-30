<?php 

namespace App\Services\Reports;

use App\Models\Loan;
use App\Models\Repayment;

class LoanReportService
{
    public function metrics(): array
    {
        $totalDisbursed = Loan::whereIn('loan_status', [
            'active',
            'ongoing',
            'overdue',
            'completed'
        ])->sum('approved_amount');

        $totalRepaid = Repayment::where(
            'status',
            'completed'
        )->sum('amount');

        $activePortfolio = Loan::whereIn(
            'loan_status',
            ['active', 'ongoing']
        )->sum('outstanding_balance');

        $outstandingPortfolio = Loan::sum(
            'outstanding_balance'
        );

        $systemBalance = Loan::sum(
            'balance'
        );

        return [

            'totalLoans' => Loan::count(),

            'activeLoans' => Loan::whereIn(
                'loan_status',
                ['active', 'ongoing']
            )->count(),

            'completedLoans' => Loan::where(
                'loan_status',
                'completed'
            )->count(),

            'overdueLoans' => Loan::where(
                'loan_status',
                'overdue'
            )->count(),

            'totalDisbursed' => $totalDisbursed,

            'totalCollected' => $totalRepaid,

            'totalRepaid' => $totalRepaid,

            'collectionRate' => $totalDisbursed > 0
                ? ($totalRepaid / $totalDisbursed) * 100
                : 0,

            'collectionEfficiency' => $totalDisbursed > 0
                ? ($totalRepaid / $totalDisbursed) * 100
                : 0,

            'activePortfolio' => $activePortfolio,

            'outstandingPortfolio' => $outstandingPortfolio,

            'systemBalance' => $systemBalance,
        ];
    }

    public function disbursementTrend()
    {
        return Loan::selectRaw("
                strftime('%Y-%m', created_at) as month,
                SUM(approved_amount) as total
            ")
            ->groupBy('month')
            ->orderBy('month')
            ->get();
    }


    public function recoveryTrend()
    {
        return Repayment::selectRaw("
            strftime('%Y-%m', created_at) as month,
            SUM(amount) as total
        ")
            ->where('status', 'completed')
            ->groupBy('month')
            ->orderBy('month')
            ->get();
    }
}
