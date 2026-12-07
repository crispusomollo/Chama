<?php

namespace App\Http\Controllers;

use App\Models\Borrower;
use App\Models\ShareLedger;
use App\Models\InsuranceLedger;
use App\Models\Loan;
use App\Models\Repayment;
use App\Models\WelfareClaim; // Integrated from your original code
use App\Models\Setting;
use Illuminate\Http\Request;
use Carbon\Carbon;

class ReportController extends Controller
{
    /*
     * Compute and display Chama capital pools metrics and 12-month analytics.
     *
    public function index(Request $request)
    {
        // 1. Mapped from your original file: Establish a full 12-month chronological lookback window
        $months = [];
        for ($i = 11; $i >= 0; $i--) {
            $months[] = now()->subMonths($i)->format('Y-m');
        }

        // Pull customized configuration parameters from your Reports Configuration Master rows
        $currency = Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';
        $chartThemeAccent = Setting::where('key', 'chart_theme_accent')->value('value') ?? '#2563eb';

        /*
        |--------------------------------------------------------------------------
        | DATA CENTER 1: 12-MONTH SAVINGS TRENDS (SHARES VS WELFARE VS PAYOUTS)
        |--------------------------------------------------------------------------
        *
        $sharesData = [];
        $insuranceData = [];
        $payoutsData = []; 

        foreach ($months as $month) {
            $sharesData[] = ShareLedger::where('transaction_date', 'like', "{$month}%")->sum('credit');
            $insuranceData[] = InsuranceLedger::where('transaction_date', 'like', "{$month}%")->sum('credit');
            
            // Integrated from your original code: Monthly approved welfare payouts
            $payoutsData[] = WelfareClaim::where('status', 'approved')
                ->where('reviewed_at', 'like', "{$month}%")
                ->sum('amount_approved');
        }

        /*
        |--------------------------------------------------------------------------
        | DATA CENTER 2: 12-MONTH CREDIT CASH FLOW (DISBURSEMENTS VS REPAYMENTS)
        |--------------------------------------------------------------------------
        *
        $disbursementsData = [];
        $repaymentsData = [];

        foreach ($months as $month) {
            $disbursementsData[] = Loan::where('disbursement_date', 'like', "{$month}%")->sum('amount');
            $repaymentsData[] = Repayment::where('payment_date', 'like', "{$month}%")->sum('amount');
        }

        /*
        |--------------------------------------------------------------------------
        | DATA CENTER 3: SUMMARY KPI STATISTICS MATRICES
        |--------------------------------------------------------------------------
        *
        $totalSharesSavings = ShareLedger::sum('credit');
        $grossWelfareCollections = InsuranceLedger::sum('credit');
        $totalWelfarePayouts = WelfareClaim::where('status', 'approved')->sum('amount_approved');

        // Net Welfare Cash availability limit balance calculation check
        $totalInsurancePool = $grossWelfareCollections - $totalWelfarePayouts;

        $totalDisbursedFunds = Loan::sum('amount');
        $totalRecoveredFunds = Repayment::sum('amount');
        $activePortfolioRisk = Loan::whereIn('loan_status', ['active', 'ongoing', 'overdue'])->sum('balance');

        // Advanced Risk Metrics: Portfolio at Risk (PAR %)
        $totalActiveOwed = Loan::whereIn('loan_status', ['active', 'ongoing', 'overdue'])->sum('balance');
        $par30Amount = Loan::where('loan_status', 'overdue')->sum('balance');
        $portfolioAtRiskRate = $totalActiveOwed > 0 ? ($par30Amount / $totalActiveOwed) * 100 : 0;

        // Convert raw year-month strings to beautiful labels (e.g., "Jan 2026")
        $chartLabels = array_map(function($month) {
            return Carbon::parse($month . '-01')->format('M Y');
        }, $months);

        return view('reports.index', compact(
            'currency', 'chartThemeAccent', 'chartLabels', 'sharesData', 'insuranceData', 
            'payoutsData', 'disbursementsData', 'repaymentsData', 'totalSharesSavings', 
            'totalInsurancePool', 'totalDisbursedFunds', 'totalRecoveredFunds', 
            'activePortfolioRisk', 'portfolioAtRiskRate', 'totalWelfarePayouts'
        ));
    }*/

    /*
     * Compute and display Chama capital pools metrics and 12-month analytics.
     *
    public function index(Request $request)
    {
        // 1. Mapped from your original file: Establish a full 12-month chronological lookback window
        $months = [];
        for ($i = 11; $i >= 0; $i--) {
            $months[] = now()->subMonths($i)->format('Y-m');
        }

        // Pull customized configuration parameters from your Reports Configuration Master rows
        $currency = Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';
        $chartThemeAccent = Setting::where('key', 'chart_theme_accent')->value('value') ?? '#2563eb';

        /*
        |--------------------------------------------------------------------------
        | DATA CENTER 1: 12-MONTH SAVINGS TRENDS (SHARES VS WELFARE VS PAYOUTS)
        |--------------------------------------------------------------------------
        *
        $sharesData = [];
        $insuranceData = [];
        $payoutsData = []; 

        foreach ($months as $month) {
            $sharesData[] = ShareLedger::where('transaction_date', 'like', "{$month}%")->sum('credit');
            $insuranceData[] = InsuranceLedger::where('transaction_date', 'like', "{$month}%")->sum('credit');
            
            // Integrated from your original code: Monthly approved welfare payouts
            $payoutsData[] = WelfareClaim::where('status', 'approved')
                ->where('reviewed_at', 'like', "{$month}%")
                ->sum('amount_approved');
        }

        /*
        |--------------------------------------------------------------------------
        | DATA CENTER 2: 12-MONTH CREDIT CASH FLOW (DISBURSEMENTS VS REPAYMENTS)
        |--------------------------------------------------------------------------
        *
        $disbursementsData = [];
        $repaymentsData = [];

        foreach ($months as $month) {
            $disbursementsData[] = Loan::where('disbursement_date', 'like', "{$month}%")->sum('amount');
            $repaymentsData[] = Repayment::where('payment_date', 'like', "{$month}%")->sum('amount');
        }

        /*
        |--------------------------------------------------------------------------
        | DATA CENTER 3: SUMMARY KPI STATISTICS MATRICES
        |--------------------------------------------------------------------------
        *
        $totalSharesSavings = ShareLedger::sum('credit');
        $grossWelfareCollections = InsuranceLedger::sum('credit');
        $totalWelfarePayouts = WelfareClaim::where('status', 'approved')->sum('amount_approved');

        // Net Welfare Cash availability limit balance calculation check
        $totalInsurancePool = $grossWelfareCollections - $totalWelfarePayouts;

        $totalDisbursedFunds = Loan::sum('amount');
        $totalRecoveredFunds = Repayment::sum('amount');
        $activePortfolioRisk = Loan::whereIn('loan_status', ['active', 'ongoing', 'overdue'])->sum('balance');

        // Advanced Risk Metrics: Portfolio at Risk (PAR %)
        $totalActiveOwed = Loan::whereIn('loan_status', ['active', 'ongoing', 'overdue'])->sum('balance');
        $par30Amount = Loan::where('loan_status', 'overdue')->sum('balance');
        $portfolioAtRiskRate = $totalActiveOwed > 0 ? ($par30Amount / $totalActiveOwed) * 100 : 0;

        // Convert raw year-month strings to beautiful labels (e.g., "Jan 2026")
        $chartLabels = array_map(function($month) {
            return Carbon::parse($month . '-01')->format('M Y');
        }, $months);


        /*
        |--------------------------------------------------------------------------
        | 🔥 NEW WIDGETS DATASETS (MOVED TO DRIVE THE BOTTOM ROW ELEMENTS)
        |--------------------------------------------------------------------------
        *
        // A. Top Borrowers (Moved from LoanController)
        $topBorrowers = Borrower::withSum('loans', 'approved_amount')
            ->orderByDesc('loans_sum_approved_amount')
            ->limit(5)
            ->get();

        // B. Largest Outstanding Loans (Moved from LoanController)
        $largestOutstanding = Loan::with('borrower')
            ->where('application_status', 'approved')
            ->whereIn('loan_status', ['active', 'ongoing', 'overdue'])
            ->where('balance', '>', 0)
            ->orderByDesc('balance')
            ->take(5)
            ->get();

        // C. Portfolio Aging Analysis (Moved from LoanController via SQLite syntax check)
        $days30 = Loan::where('loan_status', 'overdue')->whereRaw("julianday('now') - julianday(due_date) BETWEEN 1 AND 30")->count();
        $days60 = Loan::where('loan_status', 'overdue')->whereRaw("julianday('now') - julianday(due_date) BETWEEN 31 AND 60")->count();
        $days90 = Loan::where('loan_status', 'overdue')->whereRaw("julianday('now') - julianday(due_date) BETWEEN 61 AND 90")->count();
        $days90plus = Loan::where('loan_status', 'overdue')->whereRaw("julianday('now') - julianday(due_date) > 90")->count();

        $amount30 = Loan::where('loan_status', 'overdue')->whereRaw("julianday('now') - julianday(due_date) BETWEEN 1 AND 30")->sum('balance');
        $amount60 = Loan::where('loan_status', 'overdue')->whereRaw("julianday('now') - julianday(due_date) BETWEEN 31 AND 60")->sum('balance');
        $amount90 = Loan::where('loan_status', 'overdue')->whereRaw("julianday('now') - julianday(due_date) BETWEEN 61 AND 90")->sum('balance');
        $amount90plus = Loan::where('loan_status', 'overdue')->whereRaw("julianday('now') - julianday(due_date) > 90")->sum('balance');

        // D. Top Cumulative Contributors (Moved from ContributionController)
        $topContributors = \App\Models\Contribution::with('borrower')
            ->selectRaw('borrower_id, SUM(amount) as total')
            ->groupBy('borrower_id')
            ->orderByDesc('total')
            ->take(3)
            ->get();


        /*
        |--------------------------------------------------------------------------
        | RENDER TARGETED BLADE TEMPLATE WITH FULL VARIABLES CONTEXT
        |--------------------------------------------------------------------------
        *
        return view('reports.index', compact(
            'currency', 'chartThemeAccent', 'chartLabels', 'sharesData', 'insuranceData', 
            'payoutsData', 'disbursementsData', 'repaymentsData', 'totalSharesSavings', 
            'totalInsurancePool', 'totalDisbursedFunds', 'totalRecoveredFunds', 
            'activePortfolioRisk', 'portfolioAtRiskRate', 'totalWelfarePayouts',
            
            // Added variables context fixing layout crashes completely
            'topBorrowers', 'largestOutstanding', 'topContributors',
            'days30', 'days60', 'days90', 'days90plus',
            'amount30', 'amount60', 'amount90', 'amount90plus'
        ));
    }



    /**
     * Compute and display Chama capital pools metrics and 12-month analytics.
     */
    public function index(Request $request)
    {
        // Capture individual member routing constraints
        $borrowerId = $request->get('borrower_id');

        // 1. Establish a full 12-month chronological lookback window
        $months = [];
        for ($i = 11; $i >= 0; $i--) {
            $months[] = now()->subMonths($i)->format('Y-m');
        }

        $currency = Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';
        $chartThemeAccent = Setting::where('key', 'chart_theme_accent')->value('value') ?? '#2563eb';

        /*
        |--------------------------------------------------------------------------
        | DATA CENTER 1 & 2: SCOPED 12-MONTH HISTORICAL GRAPH TRENDS
        |--------------------------------------------------------------------------
        */
        $sharesData = []; $insuranceData = []; $payoutsData = [];
        $disbursementsData = []; $repaymentsData = [];

        foreach ($months as $month) {
            $sharesData[] = ShareLedger::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))
                ->where('transaction_date', 'like', "{$month}%")->sum('credit');

            $insuranceData[] = InsuranceLedger::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))
                ->where('transaction_date', 'like', "{$month}%")->sum('credit');
            
            $payoutsData[] = WelfareClaim::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))
                ->where('status', 'approved')->where('reviewed_at', 'like', "{$month}%")->sum('amount_approved');

            $disbursementsData[] = Loan::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))
                ->where('disbursement_date', 'like', "{$month}%")->sum('amount');

            //$repaymentsData[] = Repayment::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))
            //    ->where('payment_date', 'like', "{$month}%")->sum('amount');
            $repaymentsData[] = Repayment::when($borrowerId, fn($q) => $q->whereHas('loan', fn($l) => $l->where('borrower_id', $borrowerId)))
                ->where('payment_date', 'like', "{$month}%")->sum('amount');


        }

        /*
        |--------------------------------------------------------------------------
        | DATA CENTER 3: SUMMARY KPI STATISTICS MATRICES
        |--------------------------------------------------------------------------
        */
        //$totalSharesSavings = ShareLedger::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->sum('credit');
        $totalSharesSavings = round(
            ShareLedger::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->sum('credit')
            - ShareLedger::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->sum('debit'),
            2
        );
        /*
        $grossWelfareCollections = InsuranceLedger::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->sum('credit');
        $totalWelfarePayouts = WelfareClaim::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->where('status', 'approved')->sum('amount_approved');

        $totalInsurancePool = $grossWelfareCollections - $totalWelfarePayouts;
        $totalDisbursedFunds = Loan::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->sum('amount');
        $totalRecoveredFunds = Repayment::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->sum('amount');
        */
        $grossWelfareCollections = InsuranceLedger::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->sum('credit');
        $grossWelfareDebits      = InsuranceLedger::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->sum('debit');
        $totalWelfarePayouts     = WelfareClaim::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->where('status', 'approved')->sum('amount_approved');

        $totalInsurancePool  = round($grossWelfareCollections - $grossWelfareDebits, 2);
        $totalDisbursedFunds = Loan::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->sum('amount');
        $totalRecoveredFunds = Repayment::when($borrowerId, fn($q) => $q->whereHas('loan', fn($l) => $l->where('borrower_id', $borrowerId)))->sum('amount');

        $activePortfolioRisk = Loan::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->whereIn('loan_status', ['active', 'ongoing', 'overdue'])->sum('balance');

        $totalActiveOwed = Loan::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->whereIn('loan_status', ['active', 'ongoing', 'overdue'])->sum('balance');
        $par30Amount = Loan::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->where('loan_status', 'overdue')->sum('balance');
        $portfolioAtRiskRate = $totalActiveOwed > 0 ? ($par30Amount / $totalActiveOwed) * 100 : 0;

        $globalCollectionRate = $totalDisbursedFunds > 0 ? ($totalRecoveredFunds / $totalDisbursedFunds) * 100 : 0;

        // RESERVE pool liquidity statistics to metrics view array mapping
        //$loanReserveLiquidityPool = \DB::table('loan_reserves')->orderBy('id', 'desc')->value('balance') ?? 0;

        // Fix Loan Reserve Liquidity calculation (sum credits minus debits)
        $loanReserveLiquidityPool = round(\DB::table('loan_reserves')->sum('credit') - \DB::table('loan_reserves')->sum('debit'), 2);

        // Selected Year & Month filter for Revenue Breakdown (Interest vs. Fines)
        $reportYear  = (int) $request->input('year', date('Y'));
        $reportMonth = $request->input('month'); // Optional YYYY-MM filter

        $repaymentRevQuery = Repayment::when($borrowerId, fn($q) => $q->whereHas('loan', fn($l) => $l->where('borrower_id', $borrowerId)))
            ->whereYear('payment_date', $reportYear);

        if ($reportMonth) {
            $repaymentRevQuery->where('payment_date', 'like', "{$reportMonth}%");
        }

        $totalInterestCollectedPeriod  = round((clone $repaymentRevQuery)->sum('interest_paid'), 2);
        $totalFinesCollectedPeriod     = round((clone $repaymentRevQuery)->sum('fines_paid'), 2);
        $totalPrincipalRecoveredPeriod = round((clone $repaymentRevQuery)->sum('principal_paid'), 2);

        $contribPenQuery = \App\Models\Contribution::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))
            ->where('type', 'penalty')
            ->where('is_reversed', false)
            ->whereYear('contribution_date', $reportYear);
        if ($reportMonth) {
            $contribPenQuery->where('contribution_date', 'like', "{$reportMonth}%");
        }
        $totalContributionPenaltiesCollected = round($contribPenQuery->sum('amount'), 2);

        $totalRegistrationFeesCollected = round(
            \App\Models\Contribution::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))
                ->where('type', 'registration')
                ->where('is_reversed', false)
                ->sum('amount'),
            2
        );

        // 12-Month Interest vs. Fines Breakdown Table for the selected year
        $monthlyRevenueBreakdown = [];
        for ($m = 1; $m <= 12; $m++) {
            $ym = sprintf('%04d-%02d', $reportYear, $m);
            $mQuery = Repayment::when($borrowerId, fn($q) => $q->whereHas('loan', fn($l) => $l->where('borrower_id', $borrowerId)))
                ->where('payment_date', 'like', "{$ym}%");
            $monthlyRevenueBreakdown[] = (object)[
                'month_label' => Carbon::parse($ym . '-01')->format('M Y'),
                'ym'          => $ym,
                'principal'   => round((clone $mQuery)->sum('principal_paid'), 2),
                'interest'    => round((clone $mQuery)->sum('interest_paid'), 2),
                'fines'       => round((clone $mQuery)->sum('fines_paid'), 2),
                'total'       => round((clone $mQuery)->sum('amount'), 2),
            ];
        }

        // Collectible Yield Projection from current Loan Reserve liquidity
        $activeRule = \App\Models\SystemRule::where('active', true)->orderByDesc('effective_from')->first();
        $policyInterestRate = $activeRule ? (float) ($activeRule->interest_rate ?? 8.0) : 8.0;
        $rateDec = $policyInterestRate / 100;
        $projectedMaxLoanBook = ($rateDec > 0 && $rateDec < 1) ? round($loanReserveLiquidityPool / (1 - $rateDec), 2) : $loanReserveLiquidityPool;
        $projectedCollectibleInterest = round($projectedMaxLoanBook - $loanReserveLiquidityPool, 2);


        $chartLabels = array_map(function($month) {
            return Carbon::parse($month . '-01')->format('M Y');
        }, $months);

        /*
        |--------------------------------------------------------------------------
        | 🔥 NEW ADVANCED KPIs FOR THE MAIN SCREEN DISPLAY
        |--------------------------------------------------------------------------
        */
        // ⏱️ A. Average Loan Velocity Period (Turnaround Days)
        /*$averageTurnaroundDays = Loan::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))
            ->where('application_status', 'approved')
            ->whereNotNull('disbursement_date')
            ->whereNotNull('created_at')
            ->selectRaw("AVG(julianday(disbursement_date) - julianday(created_at)) as avg_days")
            ->value('avg_days') ?? 0;
        */
        $disbursedLoans = Loan::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))
            ->where('application_status', 'approved')
            ->whereNotNull('disbursement_date')
            ->whereNotNull('created_at')
            ->get(['created_at', 'disbursement_date']);

        $averageTurnaroundDays = $disbursedLoans->isNotEmpty()
            ? round($disbursedLoans->avg(fn($l) => Carbon::parse($l->created_at)->diffInDays(Carbon::parse($l->disbursement_date))), 1)
            : 0;

        // 🛡️ B. Welfare Claim Loss Ratio Percentage
        $welfareLossRatio = $grossWelfareCollections > 0 
            ? ($totalWelfarePayouts / $grossWelfareCollections) * 100 
            : 0;

        // 📈 C. Average Savings Balance per Registered Member
        $totalRegisteredMembers = Borrower::count();
        $averageSavingsPerMember = $borrowerId 
            ? $totalSharesSavings 
            : ($totalRegisteredMembers > 0 ? ($totalSharesSavings / $totalRegisteredMembers) : 0);

        /*
        |--------------------------------------------------------------------------
        | LOWER TABLES ARCHITECTURE DATASETS
        |----
        $topBorrowers = Borrower::withSum('loans', 'approved_amount')->orderByDesc('loans_sum_approved_amount')->limit(5)->get();
        $largestOutstanding = Loan::with('borrower')->where('application_status', 'approved')->whereIn('loan_status', ['active', 'ongoing', 'overdue'])->where('balance', '>', 0)->orderByDesc('balance')->take(5)->get();

        $days30 = Loan::where('loan_status', 'overdue')->whereRaw("julianday('now') - julianday(due_date) BETWEEN 1 AND 30")->count();
        $days60 = Loan::where('loan_status', 'overdue')->whereRaw("julianday('now') - julianday(due_date) BETWEEN 31 AND 60")->count();
        $days90 = Loan::where('loan_status', 'overdue')->whereRaw("julianday('now') - julianday(due_date) BETWEEN 61 AND 90")->count();
        $days90plus = Loan::where('loan_status', 'overdue')->whereRaw("julianday('now') - julianday(due_date) > 90")->count();

        $amount30 = Loan::where('loan_status', 'overdue')->whereRaw("julianday('now') - julianday(due_date) BETWEEN 1 AND 30")->sum('balance');
        $amount60 = Loan::where('loan_status', 'overdue')->whereRaw("julianday('now') - julianday(due_date) BETWEEN 31 AND 60")->sum('balance');
        $amount90 = Loan::where('loan_status', 'overdue')->whereRaw("julianday('now') - julianday(due_date) BETWEEN 61 AND 90")->sum('balance');
        $amount90plus = Loan::where('loan_status', 'overdue')->whereRaw("julianday('now') - julianday(due_date) > 90")->sum('balance');*/

        /*
        |--------------------------------------------------------------------------
        | LOWER TABLES ARCHITECTURE DATASETS (CROSS-DATABASE SECURE)
        |--------------------------------------------------------------------------
        */
        $topBorrowers = Borrower::withSum('loans', 'approved_amount')
            ->orderByDesc('loans_sum_approved_amount')
            ->limit(5)
            ->get();

        $largestOutstanding = Loan::with('borrower')
            ->where('application_status', 'approved')
            ->whereIn('loan_status', ['active', 'ongoing', 'overdue'])
            ->where('balance', '>', 0)
            ->orderByDesc('balance')
            ->take(5)
            ->get();

        // 📅 Establish Standardized Carbon Boundaries Independent of SQL Dialect
        $today            = now()->endOfDay();
        $boundary30DaysAgo = now()->subDays(30)->startOfDay();
        $boundary60DaysAgo = now()->subDays(60)->startOfDay();
        $boundary90DaysAgo = now()->subDays(90)->startOfDay();

        // Category A: 1 to 30 Days Overdue
        $days30 = Loan::where('loan_status', 'overdue')
            ->whereBetween('due_date', [$boundary30DaysAgo, $today])
            ->count();
            
        $amount30 = Loan::where('loan_status', 'overdue')
            ->whereBetween('due_date', [$boundary30DaysAgo, $today])
            ->sum('balance');

        // Category B: 31 to 60 Days Overdue
        $days60 = Loan::where('loan_status', 'overdue')
            ->whereBetween('due_date', [$boundary60DaysAgo, $boundary30DaysAgo->copy()->subSecond()])
            ->count();
            
        $amount60 = Loan::where('loan_status', 'overdue')
            ->whereBetween('due_date', [$boundary60DaysAgo, $boundary30DaysAgo->copy()->subSecond()])
            ->sum('balance');

        // Category C: 61 to 90 Days Overdue
        $days90 = Loan::where('loan_status', 'overdue')
            ->whereBetween('due_date', [$boundary90DaysAgo, $boundary60DaysAgo->copy()->subSecond()])
            ->count();
            
        $amount90 = Loan::where('loan_status', 'overdue')
            ->whereBetween('due_date', [$boundary90DaysAgo, $boundary60DaysAgo->copy()->subSecond()])
            ->sum('balance');

        // Category D: Severe Delinquency (90+ Days Overdue)
        $days90plus = Loan::where('loan_status', 'overdue')
            ->whereDate('due_date', '<', $boundary90DaysAgo)
            ->count();
            
        $amount90plus = Loan::where('loan_status', 'overdue')
            ->whereDate('due_date', '<', $boundary90DaysAgo)
            ->sum('balance');

        //$topContributors = \App\Models\Contribution::with('borrower')->selectRaw('borrower_id, SUM(amount) as total')->groupBy('borrower_id')->orderByDesc('total')->take(3)->get();

        /*
        $topContributors = \App\Models\Contribution::with('borrower')
            ->selectRaw('borrower_id, SUM(amount) as total')
            ->groupBy('borrower_id')
            ->orderByDesc('total')
            ->take(3)
            ->get();
        */
        
        $topContributors = \App\Models\Contribution::with('borrower')
            ->where('is_reversed', false)
            ->selectRaw('borrower_id, SUM(amount) as total')
            ->groupBy('borrower_id')
            ->orderByDesc('total')
            ->take(3)
            ->get();

        
        /*
        |--------------------------------------------------------------------------
        | RENDER TARGETED BLADE TEMPLATE WITH FULL VARIABLES CONTEXT
        |--------------------------------------------------------------------------
        */
        return view('reports.index', compact(
            'currency', 'chartThemeAccent', 'chartLabels', 'sharesData', 'insuranceData', 
            'payoutsData', 'disbursementsData', 'repaymentsData', 'totalSharesSavings', 
            'totalInsurancePool', 'totalDisbursedFunds', 'totalRecoveredFunds', 
            'activePortfolioRisk', 'portfolioAtRiskRate', 'totalWelfarePayouts', 'globalCollectionRate',
            'topBorrowers', 'largestOutstanding', 'topContributors', 'days30', 'days60', 'days90', 'days90plus', 'amount30', 'amount60', 'amount90', 'amount90plus',
            
            // 🔥 Passed down the 3 new metrics safely to the frontend view grid
            'averageTurnaroundDays', 'welfareLossRatio', 'averageSavingsPerMember',
            'loanReserveLiquidityPool',

            /*'reportYear', 'reportMonth', 'totalInterestCollectedPeriod', 'totalFinesCollectedPeriod',
            'totalPrincipalRecoveredPeriod', 'monthlyRevenueBreakdown', 'policyInterestRate',
            'projectedMaxLoanBook', 'projectedCollectibleInterest',*/

            'reportYear', 'reportMonth', 'totalInterestCollectedPeriod', 'totalFinesCollectedPeriod',
            'totalPrincipalRecoveredPeriod', 'totalContributionPenaltiesCollected', 'totalRegistrationFeesCollected',
            'monthlyRevenueBreakdown', 'policyInterestRate', 'projectedMaxLoanBook', 'projectedCollectibleInterest'

        ));
    }





    /*
     * 🔥 FIXED EXCEL: Corrected to absolute standard PHP syntax definitions.
     *
    public function exportExcel()
    {
        $data = $this->getRawReportDataset();
        
        // 🔥 FIXED: Swapped JavaScript 'let' for standard PHP variable syntax arrays
        $csvRows = [];
        
        // 1. Core Header Branding Labels
        $csvRows[] = '"' . strtoupper($data['brandingTitle']) . '"';
        $csvRows[] = '"Core Capital Positions Audit | Base Denomination: ' . $data['currency'] . '"';
        $csvRows[] = ''; // Empty Spacing line
        
        // 2. Table Column Grid Headers
        $csvRows[] = "Financial Account Ledger Category Sector,Reconciled Balanced Position Status";
        
        // 3. Populate matching metrics rows using native string formatting rules
        $csvRows[] = '"Total Registered Members Base","' . $data['totalMembers'] . ' Profiles"';
        $csvRows[] = '"Gross Cumulative Member Shares Savings","' . $data['currency'] . ' ' . number_format($data['totalSharesSavings'], 2, '.', '') . '"';
        $csvRows[] = '"Insurance/Welfare Available Net Pool Balance","' . $data['currency'] . ' ' . number_format($data['totalInsurancePool'], 2, '.', '') . '"';
        $csvRows[] = '"Total Disbursed Loan Principal Capital","' . $data['currency'] . ' ' . number_format($data['totalDisbursedFunds'], 2, '.', '') . '"';
        $csvRows[] = '"Total Installments Capital Recovered","' . $data['currency'] . ' ' . number_format($data['totalRecoveredFunds'], 2, '.', '') . '"';
        $csvRows[] = '"Active Outstanding Portfolio Debt Risk","' . $data['currency'] . ' ' . number_format($data['activePortfolioRisk'], 2, '.', '') . '"';

        $csvContent = implode("\n", $csvRows);

        return response()->streamDownload(function () use ($csvContent) {
            echo $csvContent;
        }, 'Chama_Core_Financial_Summary_' . date('Y-m-d') . '.csv', [
            'Content-Type' => 'text/csv',
            'Cache-Control' => 'max-age=0'
        ]);
    }*/

    
    /*
     * 🔥 FIXED EXCEL: Corrected to absolute standard PHP syntax definitions.
     *
    public function exportExcel()
    {
        $data = $this->getRawReportDataset();
        $csvRows = [];
        
        // 1. Core Header Branding Labels
        $csvRows[] = '"' . strtoupper($data['brandingTitle']) . '"';
        $csvRows[] = '"Core Capital Positions Audit | Base Denomination: ' . $data['currency'] . '"';
        $csvRows[] = ''; 
        
        // 2. Table Column Grid Headers
        $csvRows[] = "Financial Account Ledger Category Sector,Reconciled Balanced Position Status";
        
        // 3. Populate matching metrics rows using native string formatting rules
        $csvRows[] = '"Total Registered Members Base","' . $data['totalMembers'] . ' Profiles"';
        $csvRows[] = '"Gross Cumulative Member Shares Savings","' . $data['currency'] . ' ' . number_format($data['totalSharesSavings'], 2, '.', '') . '"';
        $csvRows[] = '"Insurance/Welfare Available Net Pool Balance","' . $data['currency'] . ' ' . number_format($data['totalInsurancePool'], 2, '.', '') . '"';
        $csvRows[] = '"Total Approved Welfare Deductions Payouts","' . $data['currency'] . ' ' . number_format($data['totalWelfarePayouts'], 2, '.', '') . '"';
        $csvRows[] = '"Total Disbursed Loan Principal Capital","' . $data['currency'] . ' ' . number_format($data['totalDisbursedFunds'], 2, '.', '') . '"';
        $csvRows[] = '"Total Installments Capital Recovered","' . $data['currency'] . ' ' . number_format($data['totalRecoveredFunds'], 2, '.', '') . '"';
        $csvRows[] = '"Global Capital Collection Rate","' . $data['globalCollectionRate'] . '%"';
        $csvRows[] = '"Active Outstanding Portfolio Debt Risk","' . $data['currency'] . ' ' . number_format($data['activePortfolioRisk'], 2, '.', '') . '"';
        $csvRows[] = '"Unpaid Accumulated Delinquent Penalties","' . $data['currency'] . ' ' . number_format($data['unpaidPenalties'], 2, '.', '') . '"';
        $csvRows[] = '"Portfolio at Risk Rate (PAR %)","' . number_format($data['portfolioAtRiskRate'], 1) . '%"';

        $csvContent = implode("\n", $csvRows);

        return response()->streamDownload(function () use ($csvContent) {
            echo $csvContent;
        }, 'Chama_Core_Financial_Summary_' . date('Y-m-d') . '.csv', [
            'Content-Type' => 'text/csv',
            'Cache-Control' => 'max-age=0'
        ]);
    }*/

    
    /**
     * Excel file download processor pipeline with advanced metrics lines.
     */
    /*public function exportExcel(Request $request)
    {
        $data = $this->getRawReportDataset($request);
        $csvRows = [];
        
        $csvRows[] = '"' . strtoupper($data['brandingTitle']) . '"';
        $csvRows[] = '"' . $data['reportScopeLabel'] . ' | Base Denomination: ' . $data['currency'] . '"';
        $csvRows[] = ''; 
        
        $csvRows[] = "Financial Account Ledger Category Sector,Reconciled Balanced Position Status";
        $csvRows[] = '"Gross Cumulative Member Shares Savings","' . $data['currency'] . ' ' . number_format($data['totalSharesSavings'], 2, '.', '') . '"';
        $csvRows[] = '"Insurance/Welfare Available Net Pool Balance","' . $data['currency'] . ' ' . number_format($data['totalInsurancePool'], 2, '.', '') . '"';
        $csvRows[] = '"Total Approved Welfare Deductions Payouts","' . $data['currency'] . ' ' . number_format($data['totalWelfarePayouts'], 2, '.', '') . '"';
        $csvRows[] = '"Total Disbursed Loan Principal Capital","' . $data['currency'] . ' ' . number_format($data['totalDisbursedFunds'], 2, '.', '') . '"';
        $csvRows[] = '"Total Installments Capital Recovered","' . $data['currency'] . ' ' . number_format($data['totalRecoveredFunds'], 2, '.', '') . '"';
        $csvRows[] = '"Active Outstanding Portfolio Debt Risk","' . $data['currency'] . ' ' . number_format($data['activePortfolioRisk'], 2, '.', '') . '"';
        $csvRows[] = '"Portfolio at Risk Rate (PAR %)","' . number_format($data['portfolioAtRiskRate'], 1) . '%"';
        
        // 🔥 New Advanced Efficiency rows appended cleanly into the spreadsheet content
        $csvRows[] = '"Global Capital Collection Rate","' . number_format($data['globalCollectionRate'], 1) . '%"';
        $csvRows[] = '"Average Loan Disbursement Velocity","' . number_format($data['averageTurnaroundDays'], 1) . ' Days"';
        $csvRows[] = '"Welfare Claim Loss Ratio","' . number_format($data['welfareLossRatio'], 1) . '%"';
        $csvRows[] = '"Mean Savings Density Equity Value","' . $data['currency'] . ' ' . number_format($data['averageSavingsPerMember'], 2, '.', '') . '"';

        return response()->streamDownload(fn() => print(implode("\n", $csvRows)), 'Chama_Financial_Report_' . date('Y-m-d') . '.csv', [
            'Content-Type' => 'text/csv', 'Cache-Control' => 'max-age=0'
        ]);
    }*/


    /*public function exportExcel(Request $request)
    {
        $data = $this->getRawReportDataset($request);
        $generatorName = auth()->user()->name ?? 'System Officer';
        $csvRows = [];
        
        $csvRows[] = '"' . strtoupper($data['brandingTitle']) . '"';
        $csvRows[] = '"' . $data['reportScopeLabel'] . ' | CURRENCY: ' . $data['currency'] . '"';
        $csvRows[] = '"Generated On: ' . now()->format('d M Y, H:i') . ' | Generated By: ' . $generatorName . '"';
        $csvRows[] = ''; 
        
        $csvRows[] = "Financial Account Ledger Category Sector,Reconciled Balanced Position Status";
        $csvRows[] = '"Net Cumulative Member Shares Savings","' . $data['currency'] . ' ' . number_format($data['totalSharesSavings'], 2, '.', '') . '"';
        $csvRows[] = '"Insurance/Welfare Available Net Pool Balance","' . $data['currency'] . ' ' . number_format($data['totalInsurancePool'], 2, '.', '') . '"';
        $csvRows[] = '"Total Approved Welfare Deductions Payouts","' . $data['currency'] . ' ' . number_format($data['totalWelfarePayouts'], 2, '.', '') . '"';
        $csvRows[] = '"Total Disbursed Loan Principal Capital","' . $data['currency'] . ' ' . number_format($data['totalDisbursedFunds'], 2, '.', '') . '"';
        $csvRows[] = '"Total Installments Capital Recovered","' . $data['currency'] . ' ' . number_format($data['totalRecoveredFunds'], 2, '.', '') . '"';
        $csvRows[] = '"Loan Principal Recovered (' . $data['revenuePeriodLabel'] . ')","' . $data['currency'] . ' ' . number_format($data['totalPrincipalRecovered'], 2, '.', '') . '"';
        $csvRows[] = '"Loan Interest Collected (' . $data['revenuePeriodLabel'] . ')","' . $data['currency'] . ' ' . number_format($data['totalInterestCollected'], 2, '.', '') . '"';
        $csvRows[] = '"Loan Fines / Penalties Collected (' . $data['revenuePeriodLabel'] . ')","' . $data['currency'] . ' ' . number_format($data['totalFinesCollected'], 2, '.', '') . '"';
        $csvRows[] = '"Projected Collectible Interest from Reserve","' . $data['currency'] . ' ' . number_format($data['projectedCollectibleInterest'], 2, '.', '') . '"';
        $csvRows[] = '"Active Outstanding Portfolio Debt Risk","' . $data['currency'] . ' ' . number_format($data['activePortfolioRisk'], 2, '.', '') . '"';
        $csvRows[] = '"Portfolio at Risk Rate (PAR %)","' . number_format($data['portfolioAtRiskRate'], 1) . '%"';
        $csvRows[] = '"Global Capital Collection Rate","' . number_format($data['globalCollectionRate'], 1) . '%"';
        $csvRows[] = '"Average Loan Disbursement Velocity","' . number_format($data['averageTurnaroundDays'], 1) . ' Days"';
        $csvRows[] = '"Welfare Claim Loss Ratio","' . number_format($data['welfareLossRatio'], 1) . '%"';
        $csvRows[] = '"Mean Savings Density Equity Value","' . $data['currency'] . ' ' . number_format($data['averageSavingsPerMember'], 2, '.', '') . '"';

        return response()->streamDownload(fn() => print(implode("\n", $csvRows)), 'Chama_Financial_Report_' . date('Y-m-d') . '.csv', [
            'Content-Type' => 'text/csv', 'Cache-Control' => 'max-age=0'
        ]);
    }*/

    public function exportExcel(Request $request)
    {
        $data = $this->getRawReportDataset($request);
        $generatorName = auth()->user()->name ?? 'System Officer';
        $csvRows = [];
        
        $csvRows[] = '"' . strtoupper($data['brandingTitle']) . '"';
        $csvRows[] = '"' . $data['reportScopeLabel'] . ' | CURRENCY: ' . $data['currency'] . '"';
        $csvRows[] = '"Generated On: ' . now()->format('d M Y, H:i') . ' | Generated By: ' . $generatorName . '"';
        $csvRows[] = ''; 
        
        $csvRows[] = "Financial Account Ledger Category Sector,Reconciled Balanced Position Status";
        $csvRows[] = '"Net Cumulative Member Shares Savings","' . $data['currency'] . ' ' . number_format($data['totalSharesSavings'], 2, '.', '') . '"';
        $csvRows[] = '"Insurance/Welfare Available Net Pool Balance","' . $data['currency'] . ' ' . number_format($data['totalInsurancePool'], 2, '.', '') . '"';
        $csvRows[] = '"Total Approved Welfare Deductions Payouts","' . $data['currency'] . ' ' . number_format($data['totalWelfarePayouts'], 2, '.', '') . '"';
        $csvRows[] = '"Member Enrolment Registration Fees Collected (All-Time)","' . $data['currency'] . ' ' . number_format($data['totalRegistrationFeesCollected'], 2, '.', '') . '"';
        $csvRows[] = '"Late Contribution Penalties Collected (' . $data['revenuePeriodLabel'] . ')","' . $data['currency'] . ' ' . number_format($data['totalContributionPenaltiesCollected'], 2, '.', '') . '"';
        $csvRows[] = '"Total Disbursed Loan Principal Capital","' . $data['currency'] . ' ' . number_format($data['totalDisbursedFunds'], 2, '.', '') . '"';
        $csvRows[] = '"Total Installments Capital Recovered","' . $data['currency'] . ' ' . number_format($data['totalRecoveredFunds'], 2, '.', '') . '"';
        $csvRows[] = '"Loan Principal Recovered (' . $data['revenuePeriodLabel'] . ')","' . $data['currency'] . ' ' . number_format($data['totalPrincipalRecovered'], 2, '.', '') . '"';
        $csvRows[] = '"Loan Interest Collected (' . $data['revenuePeriodLabel'] . ')","' . $data['currency'] . ' ' . number_format($data['totalInterestCollected'], 2, '.', '') . '"';
        $csvRows[] = '"Loan Fines / Penalties Collected (' . $data['revenuePeriodLabel'] . ')","' . $data['currency'] . ' ' . number_format($data['totalFinesCollected'], 2, '.', '') . '"';
        $csvRows[] = '"Projected Collectible Interest from Reserve","' . $data['currency'] . ' ' . number_format($data['projectedCollectibleInterest'], 2, '.', '') . '"';
        $csvRows[] = '"Active Outstanding Portfolio Debt Risk","' . $data['currency'] . ' ' . number_format($data['activePortfolioRisk'], 2, '.', '') . '"';
        $csvRows[] = '"Portfolio at Risk Rate (PAR %)","' . number_format($data['portfolioAtRiskRate'], 1) . '%"';
        $csvRows[] = '"Global Capital Collection Rate","' . number_format($data['globalCollectionRate'], 1) . '%"';
        $csvRows[] = '"Average Loan Disbursement Velocity","' . number_format($data['averageTurnaroundDays'], 1) . ' Days"';
        $csvRows[] = '"Welfare Claim Loss Ratio","' . number_format($data['welfareLossRatio'], 1) . '%"';
        $csvRows[] = '"Mean Savings Density Equity Value","' . $data['currency'] . ' ' . number_format($data['averageSavingsPerMember'], 2, '.', '') . '"';

        return response()->streamDownload(fn() => print(implode("\n", $csvRows)), 'Chama_Financial_Report_' . date('Y-m-d') . '.csv', [
            'Content-Type' => 'text/csv', 'Cache-Control' => 'max-age=0'
        ]);
    }


    /*
     * 🔥 FIXED PDF: Mapped exactly to your pdf template variable expectations.
     *
    public function exportPdf()
    {
        $data = $this->getRawReportDataset();

        // Load your layout view directly using our clean dataset map variables array
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('reports.exports.pdf_file', $data)
            ->setPaper('a4', 'portrait');

        return $pdf->download('Chama_Core_Financial_Summary_' . date('Y-m-d') . '.pdf');
    }*/

    /**
     * PDF file print stream generation pipeline.
     */
    public function exportPdf(Request $request)
    {
        $data = $this->getRawReportDataset($request);
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('reports.exports.pdf_file', $data)->setPaper('a4', 'portrait');
        return $pdf->download('Chama_Financial_Report_' . date('Y-m-d') . '.pdf');
    }


    /*
     * 🔥 FIXED DATA MAP: Variables match your PDF template fields exactly.
     *
    private function getRawReportDataset()
    {
        $grossWelfareCollections = \App\Models\InsuranceLedger::sum('credit');
        $totalWelfarePayouts = \App\Models\WelfareClaim::where('status', 'approved')->sum('amount_approved');

        return [
            'brandingTitle'       => \App\Models\Setting::where('key', 'statement_branding_title')->value('value') ?? 'CHAMA GENERAL FINANCIAL STATEMENT',
            'currency'            => \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES',
            
            // 🔥 Variable names aligned with your pdf_file.blade.php template fields
            'totalMembers'        => \App\Models\Borrower::count(),
            'totalSharesSavings'  => \App\Models\ShareLedger::sum('credit'),
            'totalInsurancePool'  => $grossWelfareCollections - $totalWelfarePayouts,
            'totalDisbursedFunds' => \App\Models\Loan::sum('amount'),
            'totalRecoveredFunds' => \App\Models\Repayment::sum('amount'),
            'activePortfolioRisk' => \App\Models\Loan::whereIn('loan_status', ['active', 'ongoing', 'overdue'])->sum('balance'),
            'unpaidPenalties'     => \App\Models\Loan::whereIn('loan_status', ['active', 'ongoing', 'overdue'])->sum('penalty_amount'),
        ];
    }*/

    /*
     * 🔥 FIXED DATA MAP: Variables match your PDF template fields and new widgets exactly.
     *
    private function getRawReportDataset()
    {
        $grossWelfareCollections = \App\Models\InsuranceLedger::sum('credit');
        $totalWelfarePayouts = \App\Models\WelfareClaim::where('status', 'approved')->sum('amount_approved');
        
        $totalDisbursedFunds = \App\Models\Loan::sum('amount');
        $totalRecoveredFunds = \App\Models\Repayment::sum('amount');

        // Calculate the new contextual metric
        $globalCollectionRate = $totalDisbursedFunds > 0
            ? round(($totalRecoveredFunds / $totalDisbursedFunds) * 100, 1)
            : 0;

        return [
            'brandingTitle'       => \App\Models\Setting::where('key', 'statement_branding_title')->value('value') ?? 'CHAMA GENERAL FINANCIAL STATEMENT',
            'currency'            => \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES',
            
            'totalMembers'        => \App\Models\Borrower::count(),
            'totalSharesSavings'  => \App\Models\ShareLedger::sum('credit'),
            'totalInsurancePool'  => $grossWelfareCollections - $totalWelfarePayouts,
            'totalWelfarePayouts' => $totalWelfarePayouts,
            'totalDisbursedFunds' => $totalDisbursedFunds,
            'totalRecoveredFunds' => $totalRecoveredFunds,
            'globalCollectionRate'=> $globalCollectionRate, // New variable
            'activePortfolioRisk' => \App\Models\Loan::whereIn('loan_status', ['active', 'ongoing', 'overdue'])->sum('balance'),
            'unpaidPenalties'     => \App\Models\Loan::whereIn('loan_status', ['active', 'ongoing', 'overdue'])->sum('penalty_amount'),
            
            // Advanced Credit Quality Tracking Risk Metric (PAR %)
            'portfolioAtRiskRate' => \App\Models\Loan::whereIn('loan_status', ['active', 'ongoing', 'overdue'])->sum('balance') > 0
                ? (\App\Models\Loan::where('loan_status', 'overdue')->sum('balance') / \App\Models\Loan::whereIn('loan_status', ['active', 'ongoing', 'overdue'])->sum('balance')) * 100
                : 0,
        ];
    }*/


    /**
     * Central data map provider for both document export layouts.
     */
    /*private function getRawReportDataset(Request $request)
    {
        $borrowerId = $request->get('borrower_id');
        $member = $borrowerId ? \App\Models\Borrower::find($borrowerId) : null;

        // Base Calculations
        $totalRegisteredMembers = \App\Models\Borrower::count();
        $grossWelfareCollections = \App\Models\InsuranceLedger::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->sum('credit');
        $totalWelfarePayouts = \App\Models\WelfareClaim::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->where('status', 'approved')->sum('amount_approved');
        
        $totalSharesSavings = \App\Models\ShareLedger::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->sum('credit');
        $totalDisbursedFunds = \App\Models\Loan::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->sum('amount');
        $totalRecoveredFunds = \App\Models\Repayment::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->sum('amount');

        // ⏱️ 1. Loan Turnaround Velocity Calculation
        $averageTurnaroundDays = \App\Models\Loan::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))
            ->where('application_status', 'approved')
            ->whereNotNull('disbursement_date')
            ->whereNotNull('created_at')
            ->selectRaw("AVG(julianday(disbursement_date) - julianday(created_at)) as avg_days")
            ->value('avg_days') ?? 0;

        // 🛡️ 2. Welfare Loss Ratio Percentage
        $welfareLossRatio = $grossWelfareCollections > 0 
            ? ($totalWelfarePayouts / $grossWelfareCollections) * 100 
            : 0;

        // 📈 3. Average Savings Balance per Registered Member
        $averageSavingsPerMember = $borrowerId 
            ? $totalSharesSavings 
            : ($totalRegisteredMembers > 0 ? ($totalSharesSavings / $totalRegisteredMembers) : 0);

        return [
            'brandingTitle'          => \App\Models\Setting::where('key', 'statement_branding_title')->value('value') ?? 'CHAMA GENERAL FINANCIAL STATEMENT',
            'reportScopeLabel'       => $member ? "INDIVIDUAL FINANCIAL SUMMARY STATEMENT: {$member->full_name}" : "GROUP RECONCILED GENERAL AUDIT BALANCE STATEMENT",
            'currency'               => \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES',
            'totalMembers'           => $totalRegisteredMembers,
            'unpaidPenalties'        => \App\Models\Loan::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->whereIn('loan_status', ['active', 'ongoing', 'overdue'])->sum('penalty_amount'),

            'totalSharesSavings'     => $totalSharesSavings,
            'totalInsurancePool'     => $grossWelfareCollections - $totalWelfarePayouts,
            'totalWelfarePayouts'    => $totalWelfarePayouts,
            'totalDisbursedFunds'    => $totalDisbursedFunds,
            'totalRecoveredFunds'    => $totalRecoveredFunds,
            'globalCollectionRate'   => $totalDisbursedFunds > 0 ? round(($totalRecoveredFunds / $totalDisbursedFunds) * 100, 1) : 0,
            'activePortfolioRisk'    => \App\Models\Loan::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->whereIn('loan_status', ['active', 'ongoing', 'overdue'])->sum('balance'),
            'portfolioAtRiskRate'    => \App\Models\Loan::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->whereIn('loan_status', ['active', 'ongoing', 'overdue'])->sum('balance') > 0
                ? (\App\Models\Loan::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->where('loan_status', 'overdue')->sum('balance') / \App\Models\Loan::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->whereIn('loan_status', ['active', 'ongoing', 'overdue'])->sum('balance')) * 100
                : 0,
                
            'averageTurnaroundDays'  => $averageTurnaroundDays,
            'welfareLossRatio'       => $welfareLossRatio,
            'averageSavingsPerMember'=> $averageSavingsPerMember,
            
        ];
    }*/

    /*private function getRawReportDataset(Request $request)
    {
        $borrowerId  = $request->get('borrower_id');
        $reportYear  = (int) $request->input('year', date('Y'));
        $reportMonth = $request->input('month');
        $member      = $borrowerId ? \App\Models\Borrower::find($borrowerId) : null;

        $totalRegisteredMembers = \App\Models\Borrower::count();
        $grossWelfareCollections = \App\Models\InsuranceLedger::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->sum('credit');
        $totalWelfarePayouts = \App\Models\WelfareClaim::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->where('status', 'approved')->sum('amount_approved');

        //$totalSharesSavings  = \App\Models\ShareLedger::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->sum('credit');
        $totalSharesSavings = round(
            \App\Models\ShareLedger::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->sum('credit')
            - \App\Models\ShareLedger::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->sum('debit'),
            2
        );
        $totalDisbursedFunds = \App\Models\Loan::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->sum('amount');
        $totalRecoveredFunds = \App\Models\Repayment::when($borrowerId, fn($q) => $q->whereHas('loan', fn($l) => $l->where('borrower_id', $borrowerId)))->sum('amount');

        // Distinct Interest vs. Fines vs. Principal Breakdown for selected Year/Month
        $revQuery = \App\Models\Repayment::when($borrowerId, fn($q) => $q->whereHas('loan', fn($l) => $l->where('borrower_id', $borrowerId)))
            ->whereYear('payment_date', $reportYear);
        if ($reportMonth) {
            $revQuery->where('payment_date', 'like', "{$reportMonth}%");
        }

        $totalPrincipalRecovered = round((clone $revQuery)->sum('principal_paid'), 2);
        $totalInterestCollected  = round((clone $revQuery)->sum('interest_paid'), 2);
        $totalFinesCollected     = round((clone $revQuery)->sum('fines_paid'), 2);

        // Projected Collectible Interest from current Loan Reserve liquidity
        $loanReserveLiquidity = round(\DB::table('loan_reserves')->sum('credit') - \DB::table('loan_reserves')->sum('debit'), 2);
        $activeRule = \App\Models\SystemRule::where('active', true)->orderByDesc('effective_from')->first();
        $policyRate = $activeRule ? (float) ($activeRule->interest_rate ?? 8.0) : 8.0;
        $rateDec = $policyRate / 100;
        $projectedLoanBook = ($rateDec > 0 && $rateDec < 1) ? round($loanReserveLiquidity / (1 - $rateDec), 2) : $loanReserveLiquidity;
        $projectedCollectibleInterest = round($projectedLoanBook - $loanReserveLiquidity, 2);

        $averageTurnaroundDays = \App\Models\Loan::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))
            ->where('application_status', 'approved')->whereNotNull('disbursement_date')->whereNotNull('created_at')
            ->selectRaw("AVG(julianday(disbursement_date) - julianday(created_at)) as avg_days")->value('avg_days') ?? 0;

        $welfareLossRatio = $grossWelfareCollections > 0 ? ($totalWelfarePayouts / $grossWelfareCollections) * 100 : 0;
        $averageSavingsPerMember = $borrowerId ? $totalSharesSavings : ($totalRegisteredMembers > 0 ? ($totalSharesSavings / $totalRegisteredMembers) : 0);

        return [
            'brandingTitle'                => \App\Models\Setting::where('key', 'statement_branding_title')->value('value') ?? 'CHAMA GENERAL FINANCIAL STATEMENT',
            'reportScopeLabel'             => $member ? "INDIVIDUAL FINANCIAL SUMMARY STATEMENT: {$member->full_name}" : "GROUP RECONCILED GENERAL AUDIT BALANCE STATEMENT",
            'revenuePeriodLabel'           => $reportMonth ?: "Year {$reportYear}",
            'currency'                     => \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES',
            'totalMembers'                 => $totalRegisteredMembers,
            'unpaidPenalties'              => \App\Models\Loan::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->whereIn('loan_status', ['active', 'ongoing', 'overdue'])->sum('penalty_amount'),
            'totalSharesSavings'           => $totalSharesSavings,
            'totalInsurancePool'           => $grossWelfareCollections - $totalWelfarePayouts,
            'totalWelfarePayouts'          => $totalWelfarePayouts,
            'totalDisbursedFunds'          => $totalDisbursedFunds,
            'totalRecoveredFunds'          => $totalRecoveredFunds,
            'totalPrincipalRecovered'      => $totalPrincipalRecovered,
            'totalInterestCollected'       => $totalInterestCollected,
            'totalFinesCollected'          => $totalFinesCollected,
            'projectedCollectibleInterest' => $projectedCollectibleInterest,
            'globalCollectionRate'         => $totalDisbursedFunds > 0 ? round(($totalRecoveredFunds / $totalDisbursedFunds) * 100, 1) : 0,
            'activePortfolioRisk'          => \App\Models\Loan::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->whereIn('loan_status', ['active', 'ongoing', 'overdue'])->sum('balance'),
            'portfolioAtRiskRate'          => \App\Models\Loan::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->whereIn('loan_status', ['active', 'ongoing', 'overdue'])->sum('balance') > 0
                ? (\App\Models\Loan::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->where('loan_status', 'overdue')->sum('balance') / \App\Models\Loan::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->whereIn('loan_status', ['active', 'ongoing', 'overdue'])->sum('balance')) * 100
                : 0,
            'averageTurnaroundDays'        => $averageTurnaroundDays,
            'welfareLossRatio'             => $welfareLossRatio,
            'averageSavingsPerMember'      => $averageSavingsPerMember,
        ];
    }*/

    private function getRawReportDataset(Request $request)
    {
        $borrowerId  = $request->get('borrower_id');
        $reportYear  = (int) $request->input('year', date('Y'));
        $reportMonth = $request->input('month');
        $member      = $borrowerId ? \App\Models\Borrower::find($borrowerId) : null;

        $totalRegisteredMembers = \App\Models\Borrower::count();
        $grossWelfareCollections = \App\Models\InsuranceLedger::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->sum('credit');
        $grossWelfareDebits      = \App\Models\InsuranceLedger::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->sum('debit');
        $totalWelfarePayouts     = \App\Models\WelfareClaim::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->where('status', 'approved')->sum('amount_approved');

        $totalSharesSavings = round(
            \App\Models\ShareLedger::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->sum('credit')
            - \App\Models\ShareLedger::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->sum('debit'),
            2
        );
        $totalInsurancePool = round($grossWelfareCollections - $grossWelfareDebits, 2);

        $totalDisbursedFunds = \App\Models\Loan::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->sum('amount');
        $totalRecoveredFunds = \App\Models\Repayment::when($borrowerId, fn($q) => $q->whereHas('loan', fn($l) => $l->where('borrower_id', $borrowerId)))->sum('amount');

        // Distinct Loan Interest vs. Loan Fines vs. Loan Principal Breakdown for selected Year/Month
        $revQuery = \App\Models\Repayment::when($borrowerId, fn($q) => $q->whereHas('loan', fn($l) => $l->where('borrower_id', $borrowerId)))
            ->whereYear('payment_date', $reportYear);
        if ($reportMonth) {
            $revQuery->where('payment_date', 'like', "{$reportMonth}%");
        }

        $totalPrincipalRecovered = round((clone $revQuery)->sum('principal_paid'), 2);
        $totalInterestCollected  = round((clone $revQuery)->sum('interest_paid'), 2);
        $totalFinesCollected     = round((clone $revQuery)->sum('fines_paid'), 2);

        // Contribution Penalties & Registration Fees Collected
        $contribPenQuery = \App\Models\Contribution::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))
            ->where('type', 'penalty')
            ->where('is_reversed', false)
            ->whereYear('contribution_date', $reportYear);
        if ($reportMonth) {
            $contribPenQuery->where('contribution_date', 'like', "{$reportMonth}%");
        }
        $totalContributionPenaltiesCollected = round($contribPenQuery->sum('amount'), 2);

        $totalRegistrationFeesCollected = round(
            \App\Models\Contribution::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))
                ->where('type', 'registration')
                ->where('is_reversed', false)
                ->sum('amount'),
            2
        );

        // Projected Collectible Interest from current Loan Reserve liquidity
        $loanReserveLiquidity = round(\DB::table('loan_reserves')->sum('credit') - \DB::table('loan_reserves')->sum('debit'), 2);
        $activeRule = \App\Models\SystemRule::where('active', true)->orderByDesc('effective_from')->first();
        $policyRate = $activeRule ? (float) ($activeRule->interest_rate ?? 8.0) : 8.0;
        $rateDec = $policyRate / 100;
        $projectedLoanBook = ($rateDec > 0 && $rateDec < 1) ? round($loanReserveLiquidity / (1 - $rateDec), 2) : $loanReserveLiquidity;
        $projectedCollectibleInterest = round($projectedLoanBook - $loanReserveLiquidity, 2);

        // Cross-database Turnaround Velocity (No SQLite julianday)
        $disbursedLoans = \App\Models\Loan::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))
            ->where('application_status', 'approved')
            ->whereNotNull('disbursement_date')
            ->whereNotNull('created_at')
            ->get(['created_at', 'disbursement_date']);

        $averageTurnaroundDays = $disbursedLoans->isNotEmpty()
            ? round($disbursedLoans->avg(fn($l) => Carbon::parse($l->created_at)->diffInDays(Carbon::parse($l->disbursement_date))), 1)
            : 0;

        $welfareLossRatio = $grossWelfareCollections > 0 ? ($totalWelfarePayouts / $grossWelfareCollections) * 100 : 0;
        $averageSavingsPerMember = $borrowerId ? $totalSharesSavings : ($totalRegisteredMembers > 0 ? ($totalSharesSavings / $totalRegisteredMembers) : 0);

        return [
            'brandingTitle'                       => \App\Models\Setting::where('key', 'statement_branding_title')->value('value') ?? 'CHAMA GENERAL FINANCIAL STATEMENT',
            'isIndividual'                        => (bool) $member,
            'reportScopeLabel'                    => $member ? "INDIVIDUAL FINANCIAL SUMMARY STATEMENT: {$member->full_name}" : "GROUP RECONCILED GENERAL AUDIT BALANCE STATEMENT",
            'revenuePeriodLabel'                  => $reportMonth ?: "Year {$reportYear}",
            'currency'                            => \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES',
            'totalMembers'                        => $totalRegisteredMembers,
            'unpaidPenalties'                     => \App\Models\Loan::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->whereIn('loan_status', ['active', 'ongoing', 'overdue'])->sum('penalty_amount'),
            'totalSharesSavings'                  => $totalSharesSavings,
            'totalInsurancePool'                  => $totalInsurancePool,
            'totalWelfarePayouts'                 => $totalWelfarePayouts,
            'totalRegistrationFeesCollected'      => $totalRegistrationFeesCollected,
            'totalContributionPenaltiesCollected' => $totalContributionPenaltiesCollected,
            'totalDisbursedFunds'                 => $totalDisbursedFunds,
            'totalRecoveredFunds'                 => $totalRecoveredFunds,
            'totalPrincipalRecovered'             => $totalPrincipalRecovered,
            'totalInterestCollected'              => $totalInterestCollected,
            'totalFinesCollected'                 => $totalFinesCollected,
            'projectedCollectibleInterest'        => $projectedCollectibleInterest,
            'globalCollectionRate'                => $totalDisbursedFunds > 0 ? round(($totalRecoveredFunds / $totalDisbursedFunds) * 100, 1) : 0,
            'activePortfolioRisk'                 => \App\Models\Loan::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->whereIn('loan_status', ['active', 'ongoing', 'overdue'])->sum('balance'),
            'portfolioAtRiskRate'                 => \App\Models\Loan::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->whereIn('loan_status', ['active', 'ongoing', 'overdue'])->sum('balance') > 0
                ? (\App\Models\Loan::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->where('loan_status', 'overdue')->sum('balance') / \App\Models\Loan::when($borrowerId, fn($q) => $q->where('borrower_id', $borrowerId))->whereIn('loan_status', ['active', 'ongoing', 'overdue'])->sum('balance')) * 100
                : 0,
            'averageTurnaroundDays'               => $averageTurnaroundDays,
            'welfareLossRatio'                    => $welfareLossRatio,
            'averageSavingsPerMember'             => $averageSavingsPerMember,
        ];
    }


}