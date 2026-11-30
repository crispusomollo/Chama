<?php

namespace App\Http\Controllers;

use App\Models\Borrower;
use App\Models\Loan;
use App\Models\Contribution;
use Carbon\Carbon;

use Illuminate\Support\Facades\DB;
use App\Models\Repayment;

class ReportController extends Controller
{
    public function index()
    {
        /*
        |--------------------------------------------------------------------------
        | MEMBER KPIs
        |--------------------------------------------------------------------------
        */
        $totalMembers = Borrower::count();

        /*
        |--------------------------------------------------------------------------
        | LOAN KPIs
        |--------------------------------------------------------------------------
        */
        $totalLoans = Loan::count();

        $activeLoans = Loan::where('loan_status', 'active')->count();

        $paidLoans = Loan::where('loan_status', 'paid')->count();

        $overdueLoans = Loan::where('loan_status', 'overdue')->count();

        $totalLoanAmount = Loan::sum('amount');

        /*
        |--------------------------------------------------------------------------
        | CONTRIBUTION KPIs
        |--------------------------------------------------------------------------
        */
        $totalContributions = Contribution::sum('amount');

        $thisMonthContributions = Contribution::whereMonth(
            'created_at',
            Carbon::now()->month
        )->sum('amount');

        $lastMonthContributions = Contribution::whereMonth(
            'created_at',
            Carbon::now()->subMonth()->month
        )->sum('amount');

        /*
        |--------------------------------------------------------------------------
        | RECENT CONTRIBUTIONS
        |--------------------------------------------------------------------------
        */
        //$recentContributions = Contribution::latest()
        //    ->take(10)
        //    ->get();
        $recentContributions = Contribution::with('borrower')
            ->latest()
            ->take(10)
            ->get();



        /*
        |--------------------------------------------------------------------------
        | MONTHLY DISBURSEMENTS
        |--------------------------------------------------------------------------
        */

        $disbursementTrend = Loan::select(

            DB::raw("strftime('%Y-%m', disbursed_at) as month"),

            DB::raw("SUM(approved_amount) as total")

        )
        ->whereNotNull('disbursed_at')
        ->groupBy('month')
        ->orderBy('month')
        ->get();



        /*
        |--------------------------------------------------------------------------
        | MONTHLY RECOVERIES
        |--------------------------------------------------------------------------
        */

        $recoveryTrend = \App\Models\Repayment::select(

            DB::raw("strftime('%Y-%m', payment_date) as month"),

            DB::raw("SUM(amount) as total")

        )
        ->where('status', 'completed')
        ->groupBy('month')
        ->orderBy('month')
        ->get();


        /*
        |--------------------------------------------------------------------------
        | CONTRIBUTION TREND CHART
        |--------------------------------------------------------------------------
        */

        $contributionTrend = Contribution::select(

            DB::raw("strftime('%Y-%m', created_at) as month"),

            DB::raw("SUM(amount) as total")

            )
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        

        /*
        |--------------------------------------------------------------------------
        | LOAN PORTFOLIO DISTRIBUTION
        |--------------------------------------------------------------------------
        */

        $loanPortfolio = [

            'Applications' => Loan::applications()->count(),

            'Review Queue' => Loan::reviewQueue()->count(),

            'Active' => Loan::activeLoans()->count(),

            'Overdue' => Loan::overdueLoans()->count(),

            'Completed' => Loan::completedLoans()->count(),

        ];


        /*
        |--------------------------------------------------------------------------
        | COLLECTION & RECOVERY KPIs
        |--------------------------------------------------------------------------
        */

        /*$totalRepaid = \App\Models\Repayment::where(
            'status',
            'completed'
        )->sum('amount');*/
        $totalRepaid = Repayment::where('status', 'completed')
            ->sum('amount');

        /*$totalDisbursed = Loan::whereNotNull(
            'disbursed_at'
        )->sum('approved_amount');*/
        $totalDisbursed = Loan::whereIn('loan_status', [
            'active',
            'ongoing',
            'overdue',
            'completed'
        ])->sum('approved_amount');

        $outstandingPortfolio = Loan::sum(
            'outstanding_balance'
        );

        $collectionRate =
            $totalDisbursed > 0
                ? ($totalRepaid / $totalDisbursed) * 100
                : 0;

        /*$recoveryRate =
            $totalDisbursed > 0
                ? ($totalRepaid / $totalDisbursed) * 100
                : 0;*/
        $totalOverdue = Loan::where('loan_status', 'overdue')
            ->sum('outstanding_balance');

        $recoveredFromOverdue = Repayment::where('status', 'completed')
            ->whereHas('loan', function ($q) {
                $q->where('loan_status', 'overdue');
            })
            ->sum('amount');

        $recoveryRate =
            $totalOverdue > 0
                ? ($recoveredFromOverdue / $totalOverdue) * 100
                : 0;

        /*$portfolioAtRisk = Loan::where(
            'loan_status',
            'overdue'
        )->sum('outstanding_balance');*/
        $portfolioAtRisk =
            Loan::where(
            'loan_status',
            'overdue'
        )->sum(
            'outstanding_balance'
        );


        $calculatedOutstanding = $totalDisbursed - $totalRepaid;

        $contributionGrowth =
            $lastMonthContributions > 0
                ? (($thisMonthContributions - $lastMonthContributions) / $lastMonthContributions) * 100
                : 0;



        
        /*
        |--------------------------------------------------------------------------
        | PORTFOLIO AT RISK (PAR)
        |--------------------------------------------------------------------------
        */

        $par30 = Loan::where(
            'loan_status',
            'overdue'
        )
        ->whereBetween('due_date', [
            now()->subDays(30),
            now()
        ])
        ->sum('outstanding_balance');

        $par60 = Loan::where(
            'loan_status',
            'overdue'
        )
        ->whereBetween('due_date', [
            now()->subDays(60),
            now()->subDays(31)
        ])
        ->sum('outstanding_balance');

        $par90 = Loan::where(
            'loan_status',
            'overdue'
        )
        ->where('due_date', '<=', now()->subDays(90))
        ->sum('outstanding_balance');


        /*
        |--------------------------------------------------------------------------
        | TOP DEFAULTERS
        |--------------------------------------------------------------------------
        */

        $topDefaulters = Loan::with('borrower')

            ->where('loan_status', 'overdue')

            ->orderByDesc('outstanding_balance')

            ->take(10)

            ->get();

        
        /*
        |--------------------------------------------------------------------------
        | HIGH RISK BORROWERS
        |--------------------------------------------------------------------------
        */

        $highRiskBorrowers = Loan::with('borrower')

            ->where(function ($q) {

                $q->where('loan_status', 'overdue')

                ->orWhere('credit_score', '<', 50);

        })

            ->orderBy('credit_score')

            ->orderByDesc('outstanding_balance')

            ->take(10)

            ->get();

        
        
        /*
        |--------------------------------------------------------------------------
        | COLLECTION PERFORMANCE
        |--------------------------------------------------------------------------
        */

        //$totalDisbursed = Loan::whereNotNull('disbursed_at')
        //    ->sum('approved_amount');

        $totalCollected = \App\Models\Repayment::where(
            'status',
            'completed'
        )->sum('amount');

        $collectionEfficiency = $totalDisbursed > 0
            ? ($totalCollected / $totalDisbursed) * 100
            : 0;

        $activePortfolio = Loan::whereIn(
            'loan_status',
            ['active', 'ongoing']
        )->sum('outstanding_balance');

        $parPortfolio = Loan::where(
            'loan_status',
            'overdue'
        )->sum('outstanding_balance');


        /*
        |--------------------------------------------------------------------------
        | RETURN VIEW
        |--------------------------------------------------------------------------
        */
        return view('reports.index', compact(

            'totalMembers',

            'totalLoans',
            'activeLoans',
            'paidLoans',
            'overdueLoans',
            'totalLoanAmount',

            'totalContributions',
            'thisMonthContributions',
            'lastMonthContributions',

            'recentContributions',

            'contributionTrend',

            'loanPortfolio',

            'totalRepaid',
            'totalDisbursed',
            'outstandingPortfolio',
            'collectionRate',
            'recoveryRate',
            'portfolioAtRisk',

            'par30',
            'par60',
            'par90',

            'disbursementTrend',
            'recoveryTrend',

            'topDefaulters',

            'highRiskBorrowers',

            'totalDisbursed',
            'totalCollected',
            'collectionEfficiency',
            'activePortfolio',
            'parPortfolio',

        ));
    }
}
