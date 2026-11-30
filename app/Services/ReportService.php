<?php

namespace App\Services;

use App\Models\Borrower;
use App\Models\Contribution;
use App\Models\Loan;
use App\Models\Repayment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /*public function getDashboardData(): array
    {
        return [
            'members' => $this->memberMetrics(),
            'loans' => $this->loanMetrics(),
            'contributions' => $this->contributionMetrics(),
            'portfolio' => $this->portfolioMetrics(),
            'charts' => $this->chartMetrics(),
            'risk' => $this->riskMetrics(),
            'topDefaulters' => $this->topDefaulters(),
            'highRiskBorrowers' => $this->highRiskBorrowers(),
        ];
    }*/

    public function getDashboardData(): array
{
    return [

        'members' => $this->memberMetrics(),

        'loans' => $this->loanMetrics(),

        'contributions' => $this->contributionMetrics(),

        'portfolio' => $this->portfolioMetrics(),

        'charts' => $this->chartMetrics(),

        'risk' => $this->riskMetrics(),

        'recentContributions' => Contribution::with('borrower')
            ->latest()
            ->take(10)
            ->get(),

        'topDefaulters' => $this->topDefaulters(),

        'highRiskBorrowers' => $this->highRiskBorrowers(),
    ];
}

    /* ---------------- MEMBERS ---------------- */

    private function memberMetrics(): array
    {
        return [
            'totalMembers' => Borrower::count(),
        ];
    }

    /* ---------------- LOANS ---------------- */

    private function loanMetrics(): array
    {
        $totalDisbursed = Loan::whereIn('loan_status', [
            'active', 'ongoing', 'overdue', 'completed'
        ])->sum('approved_amount');

        $totalRepaid = Repayment::where('status', 'completed')->sum('amount');

        $outstandingPortfolio = Loan::sum('outstanding_balance');

        $totalOverdue = Loan::where('loan_status', 'overdue')
            ->sum('outstanding_balance');

        $recoveredFromOverdue = Repayment::where('status', 'completed')
            ->whereHas('loan', function ($q) {
                $q->where('loan_status', 'overdue');
            })
            ->sum('amount');

        return [

                'totalLoans' => Loan::count(),

                'activeLoans' => Loan::whereIn('loan_status', ['active', 'ongoing'])->count(),

                'completedLoans' => Loan::where('loan_status', 'completed')->count(),

                'overdueLoans' => Loan::where('loan_status', 'overdue')->count(),

                // 💰 Accounting truth
                'outstandingPortfolio' => Loan::sum('outstanding_balance'),

                // 💰 System snapshot (optional KPI)
                'systemBalance' => Loan::sum('balance'),

                'totalDisbursed' => $totalDisbursed,

                'totalRepaid' => $totalRepaid,

                'collectionRate' => $totalDisbursed > 0
                    ? ($totalRepaid / $totalDisbursed) * 100
                    : 0,

                'recoveryRate' => $totalOverdue > 0
                    ? ($recoveredFromOverdue / $totalOverdue) * 100
                    : 0,

                'outstandingPortfolio' => Loan::sum('outstanding_balance'),
                'systemBalance' => Loan::sum('balance'),

                'activePortfolio' => Loan::whereIn('loan_status', ['active', 'ongoing'])
                    ->sum('outstanding_balance'),

                'collectionEfficiency' => $totalDisbursed > 0
                    ? ($totalRepaid / $totalDisbursed) * 100
                    : 0,

                'totalCollected' => $totalRepaid,

                'portfolioAtRisk' => $totalOverdue,

            ];
    }

    /* ---------------- CONTRIBUTIONS ---------------- */

    private function contributionMetrics(): array
    {
        $thisMonth = Contribution::whereMonth('created_at', Carbon::now()->month)->sum('amount');

        $lastMonth = Contribution::whereMonth('created_at', Carbon::now()->subMonth()->month)->sum('amount');

        return [
            'totalContributions' => Contribution::sum('amount'),
            'thisMonthContributions' => $thisMonth,
            'lastMonthContributions' => $lastMonth,

            'growth' => $lastMonth > 0
                ? (($thisMonth - $lastMonth) / $lastMonth) * 100
                : 0,
        ];
    }

    /* ---------------- PORTFOLIO ---------------- */

    private function portfolioMetrics(): array
    {
        return [
            'loanPortfolio' => [
                'Applications' => Loan::applications()->count(),
                'Review Queue' => Loan::reviewQueue()->count(),
                'Active' => Loan::activeLoans()->count(),
                'Overdue' => Loan::overdueLoans()->count(),
                'Completed' => Loan::completedLoans()->count(),
            ],
        ];
    }

    /* ---------------- CHARTS ---------------- */

    private function chartMetrics(): array
    {
        return [
            'contributionTrend' => $this->contributionTrend(),
            'disbursementTrend' => $this->disbursementTrend(),
            'recoveryTrend' => $this->recoveryTrend(),
        ];
    }

    private function contributionTrend()
    {
        return Contribution::select(
            DB::raw("strftime('%Y-%m', created_at) as month"),
            DB::raw("SUM(amount) as total")
        )
            ->groupBy('month')
            ->orderBy('month')
            ->get();
    }

    private function disbursementTrend()
    {
        return Loan::select(
            DB::raw("strftime('%Y-%m', disbursed_at) as month"),
            DB::raw("SUM(approved_amount) as total")
        )
            ->whereNotNull('disbursed_at')
            ->groupBy('month')
            ->orderBy('month')
            ->get();
    }

    private function recoveryTrend()
    {
        return Repayment::select(
            DB::raw("strftime('%Y-%m', payment_date) as month"),
            DB::raw("SUM(amount) as total")
        )
            ->where('status', 'completed')
            ->groupBy('month')
            ->orderBy('month')
            ->get();
    }

    /* ---------------- RISK ---------------- */

    private function riskMetrics(): array
    {
        return [
            'par30' => Loan::where('loan_status', 'overdue')
                ->whereBetween('due_date', [now()->subDays(30), now()])
                ->sum('outstanding_balance'),

            'par60' => Loan::where('loan_status', 'overdue')
                ->whereBetween('due_date', [now()->subDays(60), now()->subDays(31)])
                ->sum('outstanding_balance'),

            'par90' => Loan::where('loan_status', 'overdue')
                ->where('due_date', '<=', now()->subDays(90))
                ->sum('outstanding_balance'),

            'portfolioAtRisk' => Loan::where('loan_status', 'overdue')
                ->sum('outstanding_balance'),

            'parPortfolio' => Loan::where('loan_status', 'overdue')
                ->sum('outstanding_balance'),
        ];
    }

    /* ---------------- DEFAULTERS ---------------- */

    private function topDefaulters()
    {
        return Loan::with('borrower')
            ->where('loan_status', 'overdue')
            ->orderByDesc('outstanding_balance')
            ->take(10)
            ->get();
    }

    private function highRiskBorrowers()
    {
        return Loan::with('borrower')
            ->where(function ($q) {
                $q->where('loan_status', 'overdue')
                  ->orWhere('credit_score', '<', 50);
            })
            ->orderBy('credit_score')
            ->orderByDesc('outstanding_balance')
            ->take(10)
            ->get();
    }
}