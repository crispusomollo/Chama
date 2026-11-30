<?php

namespace App\Services\Reports;

use App\Models\Borrower;
use App\Models\Loan;
use App\Models\Contribution;
use App\Models\Repayment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public function getDashboardData(): array
    {
        return array_merge(

            $this->memberMetrics(),

            $this->loanMetrics(),

            $this->contributionMetrics(),

            $this->portfolioMetrics(),

            $this->riskMetrics(),

            $this->trendMetrics()

        );
    }

    /*
    |--------------------------------------------------------------------------
    | MEMBER METRICS
    |--------------------------------------------------------------------------
    */

    private function memberMetrics(): array
    {
        return [

            'totalMembers' => Borrower::count(),

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | LOAN METRICS
    |--------------------------------------------------------------------------
    */

    private function loanMetrics(): array
    {
        return [

            'totalLoans' =>
                Loan::count(),

            'activeLoans' =>
                Loan::where('loan_status', 'active')
                    ->count(),

            'paidLoans' =>
                Loan::where('loan_status', 'completed')
                    ->count(),

            'overdueLoans' =>
                Loan::where('loan_status', 'overdue')
                    ->count(),

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | CONTRIBUTIONS
    |--------------------------------------------------------------------------
    */

    private function contributionMetrics(): array
    {
        $thisMonth = Contribution::whereMonth(
            'created_at',
            now()->month
        )->sum('amount');

        $lastMonth = Contribution::whereMonth(
            'created_at',
            now()->copy()->subMonth()->month
        )->sum('amount');

        return [

            'totalContributions' =>
                Contribution::sum('amount'),

            'thisMonthContributions' =>
                $thisMonth,

            'lastMonthContributions' =>
                $lastMonth,

            'contributionGrowth' =>
                $lastMonth > 0
                    ? (($thisMonth - $lastMonth) / $lastMonth) * 100
                    : 0,

            'recentContributions' =>
                Contribution::with('borrower')
                    ->latest()
                    ->take(10)
                    ->get(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | PORTFOLIO METRICS
    |--------------------------------------------------------------------------
    */

    private function portfolioMetrics(): array
    {
        $totalRepaid =
            Repayment::where('status', 'completed')
                ->sum('amount');

        $totalDisbursed =
            Loan::whereIn('loan_status', [
                'active',
                'ongoing',
                'overdue',
                'completed'
            ])->sum('approved_amount');

        $outstandingPortfolio =
            Loan::sum('outstanding_balance');

        return [

            'totalDisbursed' =>
                $totalDisbursed,

            'totalRepaid' =>
                $totalRepaid,

            'outstandingPortfolio' =>
                $outstandingPortfolio,

            'collectionRate' =>
                $totalDisbursed > 0
                    ? ($totalRepaid / $totalDisbursed) * 100
                    : 0,

            'loanPortfolio' => [

                'Applications' =>
                    Loan::applications()->count(),

                'Review Queue' =>
                    Loan::reviewQueue()->count(),

                'Active' =>
                    Loan::activeLoans()->count(),

                'Overdue' =>
                    Loan::overdueLoans()->count(),

                'Completed' =>
                    Loan::completedLoans()->count(),
            ],

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | RISK METRICS
    |--------------------------------------------------------------------------
    */

    private function riskMetrics(): array
    {
        $totalOverdue =
            Loan::where('loan_status', 'overdue')
                ->sum('outstanding_balance');

        $recoveredFromOverdue =
            Repayment::where('status', 'completed')
                ->whereHas('loan', function ($q) {

                    $q->where(
                        'loan_status',
                        'overdue'
                    );
                })
                ->sum('amount');

        return [

            'portfolioAtRisk' =>
                $totalOverdue,

            'recoveryRate' =>
                $totalOverdue > 0
                    ? ($recoveredFromOverdue / $totalOverdue) * 100
                    : 0,

            'par30' =>
                Loan::where('loan_status', 'overdue')
                    ->whereBetween('due_date', [
                        now()->subDays(30),
                        now()
                    ])
                    ->sum('outstanding_balance'),

            'par60' =>
                Loan::where('loan_status', 'overdue')
                    ->whereBetween('due_date', [
                        now()->subDays(60),
                        now()->subDays(31)
                    ])
                    ->sum('outstanding_balance'),

            'par90' =>
                Loan::where('loan_status', 'overdue')
                    ->where(
                        'due_date',
                        '<=',
                        now()->subDays(90)
                    )
                    ->sum('outstanding_balance'),

            'topDefaulters' =>
                Loan::with('borrower')
                    ->where('loan_status', 'overdue')
                    ->orderByDesc('outstanding_balance')
                    ->take(10)
                    ->get(),

            'highRiskBorrowers' =>
                Loan::with('borrower')
                    ->where(function ($q) {

                        $q->where(
                            'loan_status',
                            'overdue'
                        )
                        ->orWhere(
                            'credit_score',
                            '<',
                            50
                        );
                    })
                    ->orderBy('credit_score')
                    ->orderByDesc('outstanding_balance')
                    ->take(10)
                    ->get(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | TREND METRICS
    |--------------------------------------------------------------------------
    */

    private function trendMetrics(): array
    {
        return [

            'contributionTrend' =>
                Contribution::select(
                    DB::raw(
                        "strftime('%Y-%m', created_at) as month"
                    ),
                    DB::raw(
                        "SUM(amount) as total"
                    )
                )
                ->groupBy('month')
                ->orderBy('month')
                ->get(),

            'disbursementTrend' =>
                Loan::select(
                    DB::raw(
                        "strftime('%Y-%m', disbursed_at) as month"
                    ),
                    DB::raw(
                        "SUM(approved_amount) as total"
                    )
                )
                ->whereNotNull('disbursed_at')
                ->groupBy('month')
                ->orderBy('month')
                ->get(),

            'recoveryTrend' =>
                Repayment::select(
                    DB::raw(
                        "strftime('%Y-%m', payment_date) as month"
                    ),
                    DB::raw(
                        "SUM(amount) as total"
                    )
                )
                ->where('status', 'completed')
                ->groupBy('month')
                ->orderBy('month')
                ->get(),
        ];
    }
}
