<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Models\Borrower;
use Illuminate\Http\Request;
use App\Services\SettingService;

use App\Models\Repayment;

use App\Services\LoanTimelineService;

use App\Models\LoanHistory;

use App\Models\AuditLog;

use Illuminate\Support\Facades\Auth;

use App\Services\NotificationService;

class LoanController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | LOANS DASHBOARD
    |--------------------------------------------------------------------------
    */

    /*
    |--------------------------------------------------------------------------
    | STORE LOAN APPLICATION
    |--------------------------------------------------------------------------
    *

    public function index(Request $request)
    {
    
        Loan::processOverdues();
        
        /*
        |--------------------------------------------------------------------------
        | SEARCHABLE BASE QUERY
        |--------------------------------------------------------------------------
        *
        $baseQuery = Loan::with('borrower');

        if ($request->filled('search')) {
            $baseQuery->whereHas('borrower', function ($q) use ($request) {
                $q->where('firstname', 'like', '%' . $request->search . '%')
                  ->orWhere('lastname', 'like', '%' . $request->search . '%');
            });
        }


        /*
        |--------------------------------------------------------------------------
        | DATASETS
        |--------------------------------------------------------------------------
        *

        $applications = (clone $baseQuery)
            ->applications()
            //->latest()
            ->orderBy('loan_date', 'asc')
            ->get();

        $reviewQueue = (clone $baseQuery)
            ->reviewQueue()
            ->latest()
            ->get();

        $activeLoans = (clone $baseQuery)
            ->activeLoans()
            ->latest()
            ->get();

        $overdueLoans = (clone $baseQuery)
            ->overdueLoans()
            ->latest()
            ->get();

        $completedLoans = (clone $baseQuery)
            ->completedLoans()
            ->latest()
            ->get();

        /*
        |--------------------------------------------------------------------------
        | CORE KPIs
        |--------------------------------------------------------------------------
        *

        $totalLoans = Loan::count();

        $pendingApplications = Loan::applications()->count();

        $reviewCount = Loan::reviewQueue()->count();

        $activeLoansCount = Loan::activeLoans()->count();

        $overdueLoansCount = Loan::overdueLoans()->count();

        $completedLoansCount = Loan::completedLoans()->count();
        //$completedLoans = Loan::where('loan_status', 'completed')->count();

        /*
        |--------------------------------------------------------------------------
        | FINANCIAL KPIs
        |--------------------------------------------------------------------------
        *

        $totalDisbursed = Loan::whereNotNull('disbursed_at')
            ->sum('approved_amount');

        $totalRecovered = Repayment::where(
            'status',
            'completed'
        )->sum('amount');

        $collectionRate = $totalDisbursed > 0
            ? round(
                ($totalRecovered / $totalDisbursed) * 100,
                2
            )
            : 0;

        /*
        |--------------------------------------------------------------------------
        | BORROWERS
        |--------------------------------------------------------------------------
        *

        $borrowers = Borrower::orderBy('full_name')->get();

        /*
        |--------------------------------------------------------------------------
        | LOAN PERFORMANCE KPIs
        |--------------------------------------------------------------------------
        *

        $performingLoans = Loan::whereIn(
            'loan_status',
            [
                'active',
                'ongoing',
            ]
        )->count();

        $nonPerformingLoans = Loan::where(
            'loan_status',
            'overdue'
        )->count();

        $totalPenalties = Loan::sum('penalty_amount');

        /*
        |--------------------------------------------------------------------------
        | LOAN AGING ANALYSIS
        |--------------------------------------------------------------------------
        *

        $currentLoans = Loan::whereIn(
            'loan_status',
            ['active', 'ongoing']
        )->count();

        $days30 = Loan::where('loan_status', 'overdue')
            ->whereRaw("
                julianday('now') - julianday(due_date)
                BETWEEN 1 AND 30
            ")
            ->count();

        $days60 = Loan::where('loan_status', 'overdue')
            ->whereRaw("
                julianday('now') - julianday(due_date)
                BETWEEN 31 AND 60
            ")
            ->count();

        $days90 = Loan::where('loan_status', 'overdue')
            ->whereRaw("
                julianday('now') - julianday(due_date)
                BETWEEN 61 AND 90
            ")
            ->count();

        $days90plus = Loan::where('loan_status', 'overdue')
            ->whereRaw("
                julianday('now') - julianday(due_date)
                > 90
            ")
            ->count();


        /*
        |--------------------------------------------------------------------------
        | AGING AMOUNTS
        |--------------------------------------------------------------------------
        *

        $amount30 = Loan::where('loan_status', 'overdue')
            ->whereRaw("
                julianday('now') - julianday(due_date)
                BETWEEN 1 AND 30
            ")
            ->sum('balance');

        $amount60 = Loan::where('loan_status', 'overdue')
            ->whereRaw("
                julianday('now') - julianday(due_date)
                BETWEEN 31 AND 60
            ")
            ->sum('balance');

        $amount90 = Loan::where('loan_status', 'overdue')
            ->whereRaw("
                julianday('now') - julianday(due_date)
                BETWEEN 61 AND 90
            ")
            ->sum('balance');

        $amount90plus = Loan::where('loan_status', 'overdue')
            ->whereRaw("
                julianday('now') - julianday(due_date)
                > 90
            ")
            ->sum('balance');


        /*
        |--------------------------------------------------------------------------
        | PORTFOLIO KPIs
        |--------------------------------------------------------------------------
        *

        $totalPortfolio = Loan::sum('approved_amount');

        $portfolioValue = Loan::sum('balance');

        $totalOutstanding = Loan::sum('balance');


        /*
        |--------------------------------------------------------------------------
        | LOAN TREND ANALYTICS
        |--------------------------------------------------------------------------
        *

        $applicationsTrend = Loan::selectRaw("
            strftime('%Y-%m', created_at) as month,
            COUNT(*) as total
        ")
        ->groupBy('month')
        ->orderBy('month')
        ->get();

        $disbursementsTrend = Loan::whereNotNull('disbursed_at')
            ->selectRaw("
                strftime('%Y-%m', disbursed_at) as month,
                COUNT(*) as total
            ")
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        $repaymentsTrend = \App\Models\Repayment::where(
            'status',
            'completed'
        )
        ->selectRaw("
            strftime('%Y-%m', payment_date) as month,
            SUM(amount) as total
        ")
        ->groupBy('month')
        ->orderBy('month')
        ->get();


        /*
        |--------------------------------------------------------------------------
        | TOP BORROWERS
        |--------------------------------------------------------------------------
        *

        $topBorrowers = Borrower::withSum(
            'loans',
            'approved_amount'
        )
        ->orderByDesc('loans_sum_approved_amount')
        ->limit(5)
        ->get();

        /*
        |--------------------------------------------------------------------------
        | LARGEST OUTSTANDING LOANS
        |--------------------------------------------------------------------------
        *

        //$largestOutstanding = Loan::with('borrower')
        //    ->where('balance', '>', 0)
        //    ->orderByDesc('balance')
        //    ->limit(5)
        //    ->get();

        $largestOutstanding = Loan::with('borrower')
            ->where('application_status', 'approved')
            ->whereIn('loan_status', ['active', 'ongoing', 'overdue'])
            ->where('balance', '>', 0)
            ->orderByDesc('balance')
            ->take(5)
            ->get();

        /*
        |--------------------------------------------------------------------------
        | UPCOMING DUE LOANS
        |--------------------------------------------------------------------------
        *

        $upcomingDueLoans = Loan::with('borrower')
            ->where('loan_status', '!=', 'completed')
            ->whereDate(
                'due_date',
                '<=',
                now()->addDays(30)
            )
            ->orderBy('due_date')
            ->limit(10)
            ->get();

        /*
        |--------------------------------------------------------------------------
        | RECENT REPAYMENTS
        |--------------------------------------------------------------------------
        *

        $recentRepayments = \App\Models\Repayment::with(
                'loan.borrower'
            )
            ->latest()
            ->limit(10)
            ->get();
        
        /*
        |--------------------------------------------------------------------------
        | VIEW
        |--------------------------------------------------------------------------
        *

        return view('loans.index', compact(

            'applications',
            'reviewQueue',
            'activeLoans',
            'overdueLoans',
            'completedLoans',

            'borrowers',

            'totalLoans',
            'pendingApplications',
            'reviewCount',
            'activeLoansCount',
            'overdueLoansCount',
            'completedLoansCount',

            'totalDisbursed',
            'totalRecovered',
            'collectionRate',

            'performingLoans',
            'nonPerformingLoans',

            'totalPenalties',

            'totalPortfolio',
            'portfolioValue',
            'totalOutstanding',

            'currentLoans',
            'days30',
            'days60',
            'days90',
            'days90plus',

            'amount30',
            'amount60',
            'amount90',
            'amount90plus',

            'applicationsTrend',
            'disbursementsTrend',
            'repaymentsTrend',

            'topBorrowers',
            'largestOutstanding',
            'upcomingDueLoans',
            'recentRepayments',

        ));
    }*/


    /**
     * Display the primary Loans Portfolio Center with advanced filters and dynamic counters.
     */
    public function index(Request $request)
    {
        // Force evaluation of aging delinquency parameters dynamically
        Loan::processOverdues();
        //\App\Models\Loan::processOverdues();
        
        // 1. COLLECT GLOBAL WORKSPACE SEARCH STRINGS AND PARAMETERS
        $search = $request->input('search');
        $status = $request->input('status'); // pending, approved, rejected, active, overdue, completed
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');
        $sortDirection = ($request->input('sort') === 'asc') ? 'asc' : 'desc';

        // 2. CONSTRUCT EXTENSIBLE QUERIES MATRIX
        $baseQuery = Loan::with('borrower');

        if ($search) {
            $baseQuery->whereHas('borrower', function ($q) use ($search) {
                $q->where('firstname', 'like', "%{$search}%")
                  ->orWhere('lastname', 'like', "%{$search}%")
                  ->orWhere('contact_no', 'like', "%{$search}%");
            });
        }

        if ($fromDate) { $baseQuery->where('loan_date', '>=', $fromDate); }
        if ($toDate) { $baseQuery->where('loan_date', '<=', $toDate); }

        // 3. SEPARATE CHANNELS LOOP WITH MEMORY-SAFE PAGINATION
        // We use explicit page parameters to prevent horizontal tabs state bleedover
        $applications = (clone $baseQuery)->where('application_status', 'pending')
            ->orderBy('id', $sortDirection)->paginate(15, ['*'], 'apps_page')->withQueryString();

        $reviewQueue = (clone $baseQuery)->whereIn('application_status', ['approved', 'rejected'])->where('loan_status', 'not_disbursed')
            ->orderBy('id', $sortDirection)->paginate(15, ['*'], 'rev_page')->withQueryString();

        $activeLoans = (clone $baseQuery)->whereIn('loan_status', ['active', 'ongoing'])
            ->orderBy('id', $sortDirection)->paginate(15, ['*'], 'act_page')->withQueryString();

        $overdueLoans = (clone $baseQuery)->where('loan_status', 'overdue')
            ->orderBy('id', $sortDirection)->paginate(15, ['*'], 'over_page')->withQueryString();

        $cancelledLoans = (clone $baseQuery)
            ->where(function ($q) {
                $q->whereIn('loan_status', ['cancelled', 'reversed'])
                  ->orWhereIn('application_status', ['cancelled', 'reversed']);
            })
            ->orderBy('id', $sortDirection)->paginate(15, ['*'], 'canc_page')->withQueryString();

        $completedLoans = (clone $baseQuery)->where('loan_status', 'completed')
            ->orderBy('id', $sortDirection)->paginate(15, ['*'], 'comp_page')->withQueryString();

        // 4. STATISTICAL MATRIX ALLOCATIONS
        $totalLoans = Loan::count();
        $pendingApplications = Loan::applications()->count();
        $reviewCount = Loan::reviewQueue()->count();
        $activeLoansCount = Loan::activeLoans()->count();
        $overdueLoansCount = Loan::overdueLoans()->count();
        $completedLoansCount = Loan::completedLoans()->count();

        // 5. GROUP REVENUE PERFORMANCE VALUATIONS
        $totalDisbursed = Loan::whereNotNull('disbursed_at')->sum('approved_amount');
        $totalRecovered = Repayment::where('status', 'completed')->sum('amount');
        $collectionRate = $totalDisbursed > 0 ? round(($totalRecovered / $totalDisbursed) * 100, 2) : 0;
        $performingLoans = Loan::whereIn('loan_status', ['active', 'ongoing'])->count();
        $nonPerformingLoans = Loan::where('loan_status', 'overdue')->count();
        $totalPenalties = Loan::sum('penalty_amount');

        // 6. DELINQUENCY RISK ANALYSIS GAUGE BUCKETS
        $currentLoans = Loan::whereIn('loan_status', ['active', 'ongoing'])->count();
        $days30 = Loan::where('loan_status', 'overdue')->whereRaw("julianday('now') - julianday(due_date) BETWEEN 1 AND 30")->count();
        $days60 = Loan::where('loan_status', 'overdue')->whereRaw("julianday('now') - julianday(due_date) BETWEEN 31 AND 60")->count();
        $days90 = Loan::where('loan_status', 'overdue')->whereRaw("julianday('now') - julianday(due_date) BETWEEN 61 AND 90")->count();
        $days90plus = Loan::where('loan_status', 'overdue')->whereRaw("julianday('now') - julianday(due_date) > 90")->count();

        $amount30 = Loan::where('loan_status', 'overdue')->whereRaw("julianday('now') - julianday(due_date) BETWEEN 1 AND 30")->sum('balance');
        $amount60 = Loan::where('loan_status', 'overdue')->whereRaw("julianday('now') - julianday(due_date) BETWEEN 31 AND 60")->sum('balance');
        $amount90 = Loan::where('loan_status', 'overdue')->whereRaw("julianday('now') - julianday(due_date) BETWEEN 61 AND 90")->sum('balance');
        $amount90plus = Loan::where('loan_status', 'overdue')->whereRaw("julianday('now') - julianday(due_date) > 90")->sum('balance');

        $totalPortfolio = Loan::sum('approved_amount');
        $portfolioValue = Loan::sum('balance');
        $totalOutstanding = Loan::sum('balance');

        // 7. LINE CHARTS HISTORICAL ANALYTICS INDEXING
        $applicationsTrend = Loan::selectRaw("strftime('%Y-%m', created_at) as month, COUNT(*) as total")->groupBy('month')->orderBy('month')->get();
        $disbursementsTrend = Loan::whereNotNull('disbursed_at')->selectRaw("strftime('%Y-%m', disbursed_at) as month, COUNT(*) as total")->groupBy('month')->orderBy('month')->get();
        $repaymentsTrend = Repayment::where('status', 'completed')->selectRaw("strftime('%Y-%m', payment_date) as month, SUM(amount) as total")->groupBy('month')->orderBy('month')->get();

        $topBorrowers = Borrower::withSum('loans', 'approved_amount')->orderByDesc('loans_sum_approved_amount')->limit(5)->get();
        $largestOutstanding = Loan::with('borrower')->where('application_status', 'approved')->whereIn('loan_status', ['active', 'ongoing', 'overdue'])->where('balance', '>', 0)->orderByDesc('balance')->take(5)->get();
        $upcomingDueLoans = Loan::with('borrower')->where('loan_status', '!=', 'completed')->whereDate('due_date', '<=', now()->addDays(30))->orderBy('due_date')->limit(10)->get();
        $recentRepayments = Repayment::with('loan.borrower')->latest()->limit(10)->get();
        
        //$borrowers = Borrower::orderBy('full_name')->get();

        /* 🚀 THE FIX: Read full records array and map explicitly onto the missing view handle
        $rawBorrowersList = Borrower::orderBy('firstname')->get();
        $borrowers = $rawBorrowersList; // Sets up standard handle expected on line 1086

        $chamaBorrowersJson = $rawBorrowersList->map(function($b) {
            return [
                'id'              => $b->id, 
                'name'            => (string) ($b->firstname . ' ' . $b->lastname), 
                'phone'           => (string) ($b->contact_no ?? ''),
                'borrower_status' => strtolower($b->borrower_status ?? 'active') 
            ];
        })->toArray();

        return view('loans.index', compact(
            'applications', 'reviewQueue', 'activeLoans', 'overdueLoans', 'completedLoans', 
            'borrowers', 'chamaBorrowersJson', // 🚀 BOTH ACTIVE BOUNDARIES INJECTED SAFELY NOW
            'totalLoans', 'pendingApplications', 'reviewCount', 'activeLoansCount', 'overdueLoansCount', 'completedLoansCount',
            'totalDisbursed', 'totalRecovered', 'collectionRate', 'performingLoans', 'nonPerformingLoans', 'totalPenalties',
            'totalPortfolio', 'portfolioValue', 'totalOutstanding', 'currentLoans', 'days30', 'days60', 'days90', 'days90plus',
            'amount30', 'amount60', 'amount90', 'amount90plus', 'applicationsTrend', 'disbursementsTrend', 'repaymentsTrend',
            'topBorrowers', 'largestOutstanding', 'upcomingDueLoans', 'recentRepayments'
        ));*/

        // 🚀 REFACTORED FOR DYNAMIC FRONT-END LIMIT VETTING
        // Fetch all active borrowers from the database registry
        /*$borrowers = Borrower::orderBy('firstname')->get();

        // Compile a high-performance memory-safe array map for Alpine.js tracking
        $chamaBorrowersJson = $borrowers->map(function($b) {
        // 📊 DYNAMIC MATRIX SYNC: Calculate net available shares balance on the fly
            $netSavings = \DB::table('share_ledgers')
                ->where('borrower_id', $b->id)
                ->sum('credit') 
                - \DB::table('share_ledgers')
                ->where('borrower_id', $b->id)
                ->sum('debit');
            
            // Apply the active group 3x borrowing multiplier cap limit
            $maxAllowedBorrowingLimit = max(0, $netSavings * 3);

            // Scan database rows to see if they carry an active ongoing loan liability balance
            $hasActiveLoanLiability = \DB::table('loans')
                ->where('borrower_id', $b->id)
                ->whereIn('loan_status', ['active', 'ongoing', 'overdue'])
                ->exists();

            return [
                'id'              => $b->id, 
                'name'            => (string) ($b->firstname . ' ' . $b->lastname), 
                'phone'           => (string) ($b->contact_no ?? ''),
                'borrower_status' => strtolower($b->borrower_status ?? 'active'),
                'max_limit'       => $maxAllowedBorrowingLimit,
                'has_active_loan' => $hasActiveLoanLiability,
            ];
        })->toArray();

        /*
        $activePolicy = \App\Models\SystemRule::where('active', true)->orderByDesc('effective_from')->first();
        $defaultTermMonths = $activePolicy ? (int) ($activePolicy->max_repayment_months ?? 1) : 1;
        $defaultInterestRate = $activePolicy ? (float) ($activePolicy->interest_rate ?? 8.0) : 8.0;
        $loanReserveAvailable = round(\DB::table('loan_reserves')->sum('credit') - \DB::table('loan_reserves')->sum('debit'), 2);
        *

        $activePolicy = \App\Models\SystemRule::where('active', true)->orderByDesc('effective_from')->first();
        $activeMultiplier = $activePolicy ? (int) ($activePolicy->loan_multiplier ?? 3) : 3;
        $defaultTermMonths = $activePolicy ? (int) ($activePolicy->max_repayment_months ?? 1) : 1;
        $defaultInterestRate = $activePolicy ? (float) ($activePolicy->interest_rate ?? 8.0) : 8.0;
        $minProbationMonths = (int) \App\Services\SettingService::get('scoring_min_contributions_threshold', 3);
        $loanReserveAvailable = round(\DB::table('loan_reserves')->sum('credit') - \DB::table('loan_reserves')->sum('debit'), 2);

        return view('loans.index', compact(
            'applications', 'reviewQueue', 'activeLoans', 'overdueLoans', 'completedLoans', 
            'borrowers', 'chamaBorrowersJson', // 🚀 INJECTED CLEANLY INTO VIEWS PAYLOADS
            'totalLoans', 'pendingApplications', 'reviewCount', 'activeLoansCount', 'overdueLoansCount', 'completedLoansCount',
            'totalDisbursed', 'totalRecovered', 'collectionRate', 'performingLoans', 'nonPerformingLoans', 'totalPenalties',
            'totalPortfolio', 'portfolioValue', 'totalOutstanding', 'currentLoans', 'days30', 'days60', 'days90', 'days90plus',
            'amount30', 'amount60', 'amount90', 'amount90plus', 'applicationsTrend', 'disbursementsTrend', 'repaymentsTrend',
            'topBorrowers', 'largestOutstanding', 'upcomingDueLoans', 'recentRepayments',
            'defaultTermMonths', 'defaultInterestRate', 'loanReserveAvailable'
        ));*/

        $activePolicy = \App\Models\SystemRule::where('active', true)->orderByDesc('effective_from')->first();
        $activeMultiplier = $activePolicy ? (int) ($activePolicy->loan_multiplier ?? 3) : 3;
        $defaultTermMonths = $activePolicy ? (int) ($activePolicy->max_repayment_months ?? 1) : 1;
        $defaultInterestRate = $activePolicy ? (float) ($activePolicy->interest_rate ?? 8.0) : 8.0;
        $minProbationMonths = (int) \App\Services\SettingService::get('scoring_min_contributions_threshold', 3);
        $loanReserveAvailable = round(\DB::table('loan_reserves')->sum('credit') - \DB::table('loan_reserves')->sum('debit'), 2);

        // Fetch all active borrowers from the database registry
        $borrowers = Borrower::orderBy('firstname')->get();

        // Compile a high-performance memory-safe array map for Alpine.js tracking
        $chamaBorrowersJson = $borrowers->map(function($b) use ($activeMultiplier) {
            $netSavings = \DB::table('share_ledgers')
                ->where('borrower_id', $b->id)
                ->sum('credit') 
                - \DB::table('share_ledgers')
                ->where('borrower_id', $b->id)
                ->sum('debit');
            
            // Apply the active policy borrowing multiplier cap limit
            $maxAllowedBorrowingLimit = max(0, round($netSavings * $activeMultiplier, 2));

            $hasActiveLoanLiability = \DB::table('loans')
                ->where('borrower_id', $b->id)
                ->whereIn('loan_status', ['active', 'ongoing', 'overdue'])
                ->exists();

            return [
                'id'              => $b->id, 
                'name'            => (string) ($b->firstname . ' ' . $b->lastname), 
                'phone'           => (string) ($b->contact_no ?? ''),
                'borrower_status' => strtolower($b->borrower_status ?? 'active'),
                'max_limit'       => $maxAllowedBorrowingLimit,
                'has_active_loan' => $hasActiveLoanLiability,
            ];
        })->toArray();

        return view('loans.index', compact(
            'applications', 'reviewQueue', 'activeLoans', 'overdueLoans', 'completedLoans', 'cancelledLoans',
            'borrowers', 'chamaBorrowersJson',
            'totalLoans', 'pendingApplications', 'reviewCount', 'activeLoansCount', 'overdueLoansCount', 'completedLoansCount',
            'totalDisbursed', 'totalRecovered', 'collectionRate', 'performingLoans', 'nonPerformingLoans', 'totalPenalties',
            'totalPortfolio', 'portfolioValue', 'totalOutstanding', 'currentLoans', 'days30', 'days60', 'days90', 'days90plus',
            'amount30', 'amount60', 'amount90', 'amount90plus', 'applicationsTrend', 'disbursementsTrend', 'repaymentsTrend',
            'topBorrowers', 'largestOutstanding', 'upcomingDueLoans', 'recentRepayments',
            'defaultTermMonths', 'defaultInterestRate', 'loanReserveAvailable', 'activeMultiplier', 'minProbationMonths'
        ));

    }



    /*public function store(Request $request)
    {
        // 1. RUN STAGE VALIDATION PROMPT
        $request->validate([
            'borrower_id'     => 'required|exists:borrowers,id',
            'amount'          => 'required|numeric|min:1',
            'duration_months' => 'required|integer|min:1',
            'loan_date'       => 'required|date',
        ]);

        // 2. INITIALIZE DYNAMIC SCORING LOGIC SERVICE LAYER
        $engine = app(\App\Services\CreditScoringEngineService::class);

        // 3. THE GUARDRAILS PRE-CHECK BLOCK INSERTION POINT
        $assessment = $engine->getSystemRecommendation($request->borrower_id, $request->amount);

        // Terminate process instantly with error context if caught by 3-contributions rule
        if ($assessment['recommendation'] === 'auto_rejected') {
            return back()
                ->withInput()
                ->withErrors([
                    'amount' => 'Application Blocked: ' . $assessment['reason']
                ]);
        }

        /*
        |--------------------------------------------------------------------------
        | FINANCIAL CALCULATION MAPS
        |--------------------------------------------------------------------------
        *
        $principal = (float) $request->amount;
        $interestRate = 8.0; // Your defined calculation standard configuration 
        $durationMonths = (int) $request->duration_months;
        $loanDate = \Carbon\Carbon::parse($request->loan_date);

        $interestAmount = ($principal * $interestRate) / 100;
        $totalPayable = $principal + $interestAmount;
        $monthlyInstallment = $totalPayable / $durationMonths;

        /*
        |--------------------------------------------------------------------------
        | CREATE LOAN APPLICATION WITH CALCULATED VALUES MATRIX
        |--------------------------------------------------------------------------
        *
        $loan = Loan::create([
            'borrower_id'           => $request->borrower_id,
            'requested_amount'      => $principal,
            'approved_amount'       => $principal,
            'amount'                => $principal,
            'principal_amount'      => $principal,
            'interest_rate'         => $interestRate,
            'interest_amount'       => $interestAmount,
            'duration_months'       => $durationMonths,
            'loan_date'             => $loanDate,
            'due_date'              => \Carbon\Carbon::parse($request->loan_date)->addMonths($durationMonths),
            'total_payable'         => $totalPayable,
            'monthly_installment'   => $monthlyInstallment,
            'balance'               => $totalPayable,
            'credit_score'          => $assessment['score'],           // 🚀 Map the dynamic score
            'system_recommendation' => $assessment['recommendation'],  // 🚀 Map the dynamic rule recommendation
            'application_status'    => 'pending',
            'loan_status'           => 'not_disbursed',
        ]);

        // After capital changes hands and cash leaves the Chama account drawer pool...
        \App\Models\AuditLog::create([
            'user_id'     => \Auth::id(),
            'action'      => 'loan_applied',
            'entity_type' => 'App\Models\Loan',
            'entity_id'   => $loan->id,
            'description' => "Application for loan #{$loan->id} to " . ($loan->borrower ? $loan->borrower->firstname . ' ' . $loan->borrower->lastname : 'Member') . " amounting to KES " . number_format($loan->amount, 2),
            'ip_address'  => request()->ip(),
        ]);


        LoanTimelineService::record($loan, 'loan_created', 'Loan application submitted', [
            'amount' => $loan->amount,
            'borrower_id' => $loan->borrower_id,
            'applied_at' => $loan->loan_date
        ]);

        return redirect()
            ->route('loans.index')
            ->with('success', 'Loan application submitted successfully.');
    }*/

    
    /*
     * Store a newly submitted loan application with running loan and qualification checks.
     *
    public function store(Request $request)
    {
        // 1. RUN STAGE VALIDATION PROMPT
        $request->validate([
            'borrower_id'     => 'required|exists:borrowers,id',
            'amount'          => 'required|numeric|min:1',
            'duration_months' => 'required|integer|min:1',
            'loan_date'       => 'required|date',
        ]);

        /*
        |--------------------------------------------------------------------------
        | 🔥 NEW GUARDRAIL: BLOCKED IF MEMBER HAS AN ACTIVE RUNNING LOAN
        |--------------------------------------------------------------------------
        *
        $hasActiveLoan = Loan::where('borrower_id', $request->borrower_id)
            ->whereIn('loan_status', ['active', 'ongoing', 'overdue'])
            ->exists();

        if ($hasActiveLoan) {
            $member = \App\Models\Borrower::find($request->borrower_id);
            $memberName = $member ? ($member->firstname . ' ' . $member->lastname) : 'This member';

            return redirect()->back()
                ->withInput()
                ->with('error', "⚠️ Application Blocked: {$memberName} currently has an active, running loan liability. A member must fully clear outstanding balances before applying for fresh credit.");
        }

        // 2. INITIALIZE DYNAMIC SCORING LOGIC SERVICE LAYER
        $engine = app(\App\Services\CreditScoringEngineService::class);

        // 3. THE GUARDRAILS PRE-CHECK BLOCK INSERTION POINT
        $assessment = $engine->getSystemRecommendation($request->borrower_id, $request->amount);

        // 🔥 FIXED: Swapped withErrors() to with('error') to force messages onto your template banners instantly
        if ($assessment['recommendation'] === 'auto_rejected') {
            return redirect()->back()
                ->withInput()
                ->with('error', "❌ Qualification Failed: " . $assessment['reason']);
        }

        /*
        |--------------------------------------------------------------------------
        | FINANCIAL CALCULATION MAPS
        |--------------------------------------------------------------------------
        *
        $principal = (float) $request->amount;
        $interestRate = 8.0; 
        $durationMonths = (int) $request->duration_months;
        $loanDate = \Carbon\Carbon::parse($request->loan_date);

        $interestAmount = ($principal * $interestRate) / 100;
        $totalPayable = $principal + $interestAmount;
        $monthlyInstallment = $totalPayable / $durationMonths;

        /*
        |--------------------------------------------------------------------------
        | CREATE LOAN APPLICATION WITH CALCULATED VALUES MATRIX
        |--------------------------------------------------------------------------
        *
        $loan = Loan::create([
            'borrower_id'           => $request->borrower_id,
            'requested_amount'      => $principal,
            'approved_amount'       => $principal,
            'amount'                => $principal,
            'principal_amount'      => $principal,
            'interest_rate'         => $interestRate,
            'interest_amount'       => $interestAmount,
            'duration_months'       => $durationMonths,
            'loan_date'             => $loanDate,
            'due_date'              => \Carbon\Carbon::parse($request->loan_date)->addMonths($durationMonths),
            'total_payable'         => $totalPayable,
            'monthly_installment'   => $monthlyInstallment,
            'balance'               => $totalPayable,
            'credit_score'          => $assessment['score'],          
            'system_recommendation' => $assessment['recommendation'], 
            'application_status'    => 'pending',
            'loan_status'           => 'not_disbursed',
        ]);

        /* After capital changes hands and cash leaves the Chama account drawer pool...
        \App\Models\AuditLog::create([
            'user_id'     => \Auth::id(),
            'action'      => 'loan_applied',
            'entity_type' => 'App\Models\Loan',
            'entity_id'   => $loan->id,
            'description' => "Application for loan #{$loan->id} to " . ($loan->borrower ? $loan->borrower->firstname . ' ' . $loan->borrower->lastname : 'Member') . " amounting to KES " . number_format($loan->amount, 2),
            'ip_address'  => request()->ip(),
        ]);*

        \App\Services\LoanTimelineService::record($loan, 'loan_created', 'Loan application submitted', [
            'amount' => $loan->amount,
            'borrower_id' => $loan->borrower_id,
            'applied_at' => $loan->loan_date
        ]);

        return redirect()
            ->route('loans.index')
            ->with('success', 'Loan application submitted successfully.');
    }*/


    /*
     * Store a newly submitted loan application with running loan and qualification checks.
     *
    public function store(Request $request)
    {
        // 1. RUN STAGE VALIDATION PROMPT
        $request->validate([
            'borrower_id'     => 'required|exists:borrowers,id',
            'amount'          => 'required|numeric|min:1',
            'duration_months' => 'required|integer|min:1',
            'loan_date'       => 'required|date',
        ]);

        // 🚀 1B. NEW CRITICAL REACTION BLOCKER: Stop inactive or exited members from requesting credit
        $borrower = Borrower::findOrFail($request->borrower_id);

        if (strtolower($borrower->borrower_status ?? 'active') === 'inactive') {
            return redirect()->back()
                ->withInput()
                ->with('error', "🛑 Risk Processing Block: Member [{$borrower->firstname} {$borrower->lastname}] has exited or is marked as INACTIVE. Drafting fresh credit applications against closed profiles is strictly prohibited.");
        }

        /*
        |--------------------------------------------------------------------------
        | 🔥 GUARDRAIL: BLOCKED IF MEMBER HAS AN ACTIVE RUNNING LOAN
        |--------------------------------------------------------------------------
        *
        $hasActiveLoan = Loan::where('borrower_id', $request->borrower_id)
            ->whereIn('loan_status', ['active', 'ongoing', 'overdue'])
            ->exists();

        if ($hasActiveLoan) {
            return redirect()->back()
                ->withInput()
                ->with('error', "⚠️ Application Blocked: {$borrower->firstname} {$borrower->lastname} currently has an active, running loan liability. A member must fully clear outstanding balances before applying for fresh credit.");
        }

        // 2. INITIALIZE DYNAMIC SCORING LOGIC SERVICE LAYER
        $engine = app(\App\Services\CreditScoringEngineService::class);

        // 3. THE GUARDRAILS PRE-CHECK BLOCK INSERTION POINT
        $assessment = $engine->getSystemRecommendation($request->borrower_id, $request->amount);

        if ($assessment['recommendation'] === 'auto_rejected') {
            return redirect()->back()
                ->withInput()
                ->with('error', "❌ Qualification Failed: " . $assessment['reason']);
        }

        /*
        |--------------------------------------------------------------------------
        | FINANCIAL CALCULATION MAPS
        |--------------------------------------------------------------------------
        *
        $principal = (float) $request->amount;
        $interestRate = 8.0; 
        $durationMonths = (int) $request->duration_months;
        $loanDate = \Carbon\Carbon::parse($request->loan_date);

        $interestAmount = ($principal * $interestRate) / 100;
        $totalPayable = $principal + $interestAmount;
        $monthlyInstallment = $totalPayable / $durationMonths;

        /*
        |--------------------------------------------------------------------------
        | CREATE LOAN APPLICATION WITH CALCULATED VALUES MATRIX
        |--------------------------------------------------------------------------
        *
        $loan = Loan::create([
            'borrower_id'           => $request->borrower_id,
            'requested_amount'      => $principal,
            'approved_amount'       => $principal,
            'amount'                => $principal,
            'principal_amount'      => $principal,
            'interest_rate'         => $interestRate,
            'interest_amount'       => $interestAmount,
            'duration_months'       => $durationMonths,
            'loan_date'             => $loanDate,
            'due_date'              => \Carbon\Carbon::parse($request->loan_date)->addMonths($durationMonths),
            'total_payable'         => $totalPayable,
            'monthly_installment'   => $monthlyInstallment,
            'balance'               => $totalPayable,
            'credit_score'          => $assessment['score'],          
            'system_recommendation' => $assessment['recommendation'], 
            'application_status'    => 'pending',
            'loan_status'           => 'not_disbursed',
        ]);

        \App\Services\LoanTimelineService::record($loan, 'loan_created', 'Loan application submitted', [
            'amount' => $loan->amount,
            'borrower_id' => $loan->borrower_id,
            'applied_at' => $loan->loan_date
        ]);

        return redirect()
            ->route('loans.index')
            ->with('success', 'Loan application submitted successfully.');
    }*/

    
    // ==========================================================================
    // 🚀 REFACTORED WORKSPACE ENTRY: UNIFIED APPLICANT INTAKE STORAGE GATEWAY
    // ==========================================================================
    /**
     * Store a newly submitted loan application with running loan and qualification checks.
     */
    public function store(Request $request)
    {
        // 1. RUN STAGE VALIDATION PROMPT
        $request->validate([
            'borrower_id'     => 'required|exists:borrowers,id',
            'amount'          => 'required|numeric|min:1',
            'duration_months' => 'required|integer|min:1',
            'loan_date'       => 'required|date',
        ]);

        // SAFETY GATEWAY CHECK: Stop inactive or exited members from requesting credit
        $borrower = Borrower::findOrFail($request->borrower_id);

        if (strtolower($borrower->borrower_status ?? 'active') === 'inactive') {
            return redirect()->back()
                ->withInput()
                ->with('error', "🛑 Risk Processing Block: Member [{$borrower->firstname} {$borrower->lastname}] has exited or is marked as INACTIVE. Drafting fresh credit applications against closed profiles is strictly prohibited.");
        }

        /*
        |--------------------------------------------------------------------------
        | GUARDRAIL: BLOCKED IF MEMBER HAS AN ACTIVE RUNNING LOAN
        |--------------------------------------------------------------------------
        */
        $hasActiveLoan = Loan::where('borrower_id', $request->borrower_id)
            ->whereIn('loan_status', ['active', 'ongoing', 'overdue'])
            ->exists();

        if ($hasActiveLoan) {
            return redirect()->back()
                ->withInput()
                ->with('error', "⚠️ Application Blocked: {$borrower->firstname} {$borrower->lastname} currently has an active, running loan liability. A member must fully clear outstanding balances before applying for fresh credit.");
        }

        // 2. INITIALIZE DYNAMIC SCORING LOGIC SERVICE LAYER
        $engine = app(\App\Services\CreditScoringEngineService::class);

        // 3. THE GUARDRAILS PRE-CHECK BLOCK INSERTION POINT
        $assessment = $engine->getSystemRecommendation($request->borrower_id, $request->amount);

        if ($assessment['recommendation'] === 'auto_rejected') {
            return redirect()->back()
                ->withInput()
                ->with('error', "❌ Qualification Failed: " . $assessment['reason']);
        }

        /*
        |--------------------------------------------------------------------------
        | FINANCIAL CALCULATION MAPS
        |--------------------------------------------------------------------------
        */
        //$principal = (float) $request->amount;
        //$interestRate = 8.0; 
        //$durationMonths = (int) $request->duration_months;
        //$loanDate = \Carbon\Carbon::parse($request->loan_date);

        $activePolicy = \App\Models\SystemRule::where('active', true)->orderByDesc('effective_from')->first();
        $principal = (float) $request->amount;
        $interestRate = $activePolicy ? (float) ($activePolicy->interest_rate ?? 8.0) : 8.0;
        $maxMonths = $activePolicy ? (int) ($activePolicy->max_repayment_months ?? 1) : 1;
        $durationMonths = min($maxMonths, max(1, (int) ($request->duration_months ?? $maxMonths)));
        $loanDate = \Carbon\Carbon::parse($request->loan_date);

        //$interestAmount = ($principal * $interestRate) / 100;
        //$totalPayable = $principal + $interestAmount;
        //$monthlyInstallment = $totalPayable / $durationMonths;

        // Upfront interest deduction: e.g. KES 10,000 @ 8% => KES 800 interest, KES 9,200 disbursed, KES 10,000 owed
        $interestAmount = round(($principal * $interestRate) / 100, 2);
        $netDisbursed = round($principal - $interestAmount, 2);
        $totalPayable = $principal;
        $monthlyInstallment = round($totalPayable / $durationMonths, 2);

        /*
        |--------------------------------------------------------------------------
        | CREATE LOAN APPLICATION WITH CALCULATED VALUES MATRIX
        |--------------------------------------------------------------------------
        */
        /*$loan = Loan::create([
            'borrower_id'           => $request->borrower_id,
            'requested_amount'      => $principal,
            'approved_amount'       => $principal,
            'amount'                => $principal,
            'principal_amount'      => $principal,
            'interest_rate'         => $interestRate,
            'interest_amount'       => $interestAmount,
            'duration_months'       => $durationMonths,
            'loan_date'             => $loanDate,
            'due_date'              => \Carbon\Carbon::parse($request->loan_date)->addMonths($durationMonths),
            'total_payable'         => $totalPayable,
            'monthly_installment'   => $monthlyInstallment,
            'balance'               => $totalPayable,
            'credit_score'          => $assessment['score'],          
            'system_recommendation' => $assessment['recommendation'], 
            'application_status'    => 'pending',
            'loan_status'           => 'not_disbursed',
        ]);*/

        $loan = Loan::create([
            'borrower_id'           => $request->borrower_id,
            'requested_amount'      => $principal,
            'approved_amount'       => $principal,
            'net_disbursed_amount'  => $netDisbursed,
            'amount'                => $principal,
            'principal_amount'      => $principal,
            'interest_rate'         => $interestRate,
            'interest_amount'       => $interestAmount,
            'duration_months'       => $durationMonths,
            'loan_date'             => $loanDate,
            'due_date'              => $loanDate->copy()->addMonths($durationMonths),
            'total_payable'         => $totalPayable,
            'monthly_installment'   => $monthlyInstallment,
            'balance'               => $totalPayable,
            'credit_score'          => $assessment['score'],
            'system_recommendation' => $assessment['recommendation'],
            'application_status'    => 'pending',
            'loan_status'           => 'not_disbursed',
        ]);

        \App\Services\LoanTimelineService::record($loan, 'loan_created', 'Loan application submitted', [
            'amount' => $loan->amount,
            'borrower_id' => $loan->borrower_id,
            'applied_at' => $loan->loan_date
        ]);

        return redirect()
            ->route('loans.index')
            ->with('success', 'Loan application submitted successfully.');
    }




    /*
    |--------------------------------------------------------------------------
    | APPROVE APPLICATION
    |--------------------------------------------------------------------------
    *

    public function approve(Request $request, $id)
        {
            $loan = Loan::findOrFail($id);
            $engine = app(\App\Services\CreditScoringEngineService::class);
        
            // Fetch recommendation matrix details to check for potential manual overrides
            $assessment = $engine->getSystemRecommendation($loan->borrower_id, $loan->amount);

            // 🚀 THE NOTE VALIDATION RULE: Require a reason if overriding auto-reject, or generic actions
            $rules = [
                'action_note' => $assessment['recommendation'] === 'auto_rejected' 
                    ? 'required|string|min:15' // Enforce a detailed rationale note for risk compliance overrides
                    : 'required|string|min:5'  // Standard notes required for any approval action
            ];

            $request->validate($rules, [
                'action_note.required' => 'You must provide an explanation note to approve this loan application decision.',
                'action_note.min' => 'Please provide a more descriptive note detailing the justification for this action.'
            ]);

            $loan->update([
                'application_status' => 'approved',
                'reviewer_notes' => $request->action_note,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'system_recommendation' => $assessment['recommendation'],
                'credit_score' => $assessment['score']
            ]);

           
            // AUDIT TRAIL ENTRY: Loan Rejected
            \App\Models\AuditLog::create([
                'user_id'     => Auth::id(),
                'action'      => 'loan_approved',
                'entity_type' => 'App\Models\Loan',
                'entity_id'   => $loan->id,
                'description' => "Approved loan account #{$loan->id} for " . ($loan->borrower ? $loan->borrower->firstname . ' ' . $loan->borrower->lastname : 'Borrower') . " of KES " . number_format($loan->amount, 2) . " | Note: " . ($request->action_note ?? 'None'),
                'ip_address'  => $request->ip(),
            ]);



            // 🚀 Notification System Trigger
            NotificationService::send($loan->borrower_id, 'loan_approved', "Your loan application for KES " . number_format($loan->amount) . " has been APPROVED. Review notes: " . $request->action_note);
            LoanTimelineService::record($loan, 'application_approved', 'Application approved manually: ' . $request->action_note);

        return back()->with('success', 'Loan application approved successfully.');
    }*/

    
    public function approve(Request $request, $id)
    {
        $loan = Loan::findOrFail($id);
        
        $request->validate([
            'action_note'     => 'required|string|min:5',
            'approved_amount' => 'nullable|numeric|min:1|max:' . $loan->requested_amount // Enforce it can never exceed the initial requested limit
        ]);

        // Resolve the final capital amount to approve (Fallback to original if no counter-offer was provided)
        $finalApprovedAmount = $request->has('approved_amount') && $request->approved_amount > 0 
            ? (float) $request->approved_amount 
            : (float) $loan->requested_amount;

        /*
        |--------------------------------------------------------------------------
        | RE-CALCULATE FINANCIAL INSTALLMENTS MATRICES FOR AMENDMENTS
        |--------------------------------------------------------------------------
        */
        //$interestRate = 8.0; // Fixed rate configuration
        //$interestAmount = ($finalApprovedAmount * $interestRate) / 100;
        //$totalPayable = $finalApprovedAmount + $interestAmount;
        //$monthlyInstallment = $totalPayable / $loan->duration_months;

        $activePolicy = \App\Models\SystemRule::where('active', true)->orderByDesc('effective_from')->first();
        $interestRate = $activePolicy ? (float) ($activePolicy->interest_rate ?? 8.0) : 8.0;
        $interestAmount = round(($finalApprovedAmount * $interestRate) / 100, 2);
        $netDisbursed = round($finalApprovedAmount - $interestAmount, 2);
        $totalPayable = $finalApprovedAmount;
        $monthlyInstallment = round($totalPayable / max(1, (int) $loan->duration_months), 2);

        // Force update the state parameters array
        /*$loan->update([
            'application_status'   => 'approved',
            'amount'               => $finalApprovedAmount, // Sets the actual principal to disburse
            'approved_amount'      => $finalApprovedAmount,
            'interest_amount'      => $interestAmount,
            'total_payable'        => $totalPayable,
            'monthly_installment'  => $monthlyInstallment,
            'balance'              => $totalPayable,
            'reviewer_notes'       => $request->action_note,
            'reviewed_by'          => auth()->id(),
            'reviewed_at'          => now()
        ]);*/

        $loan->update([
            'application_status'   => 'approved',
            'amount'               => $finalApprovedAmount,
            'approved_amount'      => $finalApprovedAmount,
            'net_disbursed_amount' => $netDisbursed,
            'principal_amount'     => $finalApprovedAmount,
            'interest_rate'        => $interestRate,
            'interest_amount'      => $interestAmount,
            'total_payable'        => $totalPayable,
            'monthly_installment'  => $monthlyInstallment,
            'balance'              => $totalPayable,
            'reviewer_notes'       => $request->action_note,
            'reviewed_by'          => auth()->id(),
            'reviewed_at'          => now(),
        ]);

        /* AUDIT TRAIL ENTRY: Loan Rejected
        \App\Models\AuditLog::create([
            'user_id'     => Auth::id(),
            'action'      => 'loan_approved',
            'entity_type' => 'App\Models\Loan',
            'entity_id'   => $loan->id,
            'description' => "Approved loan account #{$loan->id} for " . ($loan->borrower ? $loan->borrower->firstname . ' ' . $loan->borrower->lastname : 'Borrower') . " of KES " . number_format($loan->amount, 2) . " | Note: " . ($request->action_note ?? 'None'),
            'ip_address'  => $request->ip(),
            ]);*/

        // Send alert notice via your new Notifications center
        $message = "Your loan application has been APPROVED for KES " . number_format($finalApprovedAmount) . " (Amended). Review notes: " . $request->action_note;
        \App\Services\NotificationService::send($loan->borrower_id, 'loan_approved', $message);
        
        \App\Services\LoanTimelineService::record($loan, 'application_approved', 'Application approved with amended amount: ' . $request->action_note);

        return back()->with('success', 'Loan application approved and financial schedules recalculated successfully.');
    }



    /*
    |--------------------------------------------------------------------------
    | REJECT APPLICATION
    |--------------------------------------------------------------------------
    */

    public function reject(Request $request, $id)
    {
        $request->validate([
            'action_note' => 'required|string|min:5'
        ], [
            'action_note.required' => 'A rejection explanatory note must be supplied to deny this application.'
        ]);

        $loan = Loan::findOrFail($id);

        $loan->update([
            'application_status' => 'rejected',
            'reviewer_notes' => $request->action_note,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now()
        ]);

        /* After the loan table status updates to 'rejected'...
        \App\Models\AuditLog::create([
            'user_id'     => \Auth::id(),
            'action'      => 'loan_rejected',
            'entity_type' => 'App\Models\Loan',
            'entity_id'   => $loan->id,
            'description' => "Rejected loan application #{$loan->id} for " . ($loan->borrower ? $loan->borrower->firstname . ' ' . $loan->borrower->lastname : 'Member') . ". Reason: " . ($request->rejection_reason ?? 'Declined during review.'),
            'ip_address'  => request()->ip(),
        ]);*/


        // 🚀 Notification System Trigger
        NotificationService::send($loan->borrower_id, 'loan_rejected', "Your loan application for KES " . number_format($loan->amount) . " has been rejected. Reason: " . $request->action_note);
        LoanTimelineService::record($loan, 'application_rejected', 'Application rejected: ' . $request->action_note);

        return back()->with('success', 'Loan application rejected.');
    }


    /*
    |--------------------------------------------------------------------------
    | DISBURSE LOAN
    |--------------------------------------------------------------------------
    */

     /*public function disburse($id)
     {
        $loan = Loan::findOrFail($id);

        // Check if the loan is currently in the approved, non-disbursed lifecycle stage
        if ($loan->application_status === 'approved' && $loan->loan_status === 'not_disbursed') {
    
            $oldAmount = (float) $loan->amount;
            $newAmount = (float) $request->input('amount');

            if ($oldAmount !== $newAmount) {
                \App\Models\AuditLog::create([
                    'user_id'     => auth()->id(),
                    'action'      => 'approved_loan_modified',
                    'entity_type' => 'App\Models\Loan',
                    'entity_id'   => $loan->id,
                    'description' => "Modified a fully approved loan (#LN-" . str_pad($loan->id, 5, '0', STR_PAD_LEFT) . ") while still in the non-disbursed queue. Principal value altered from KES " . number_format($oldAmount, 2) . " to KES " . number_format($newAmount, 2) . " for member " . ($loan->borrower->full_name ?? 'Member') . ".",
                    'ip_address'  => $request->ip()
                ]);

                LoanTimelineService::record(
                    $loan,
                    'loan_amended',
                    'Loan amount has been amended'
        );
            }
        }

        /*
        |--------------------------------------------------------------------------
        | ONLY APPROVED LOANS
        |--------------------------------------------------------------------------
        *

        if ($loan->application_status !== 'approved') {

            return back()->with(
                'error',
                'Only approved loans can be disbursed.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | DISBURSE
        |--------------------------------------------------------------------------
        *

        $loan->update([
            'loan_status'       => 'active',
            'disbursed_at'      => now(),
            'disbursement_date' => now()->format('Y-m-d'),
            'disbursed_by'      => auth()->id(),
        ]);

        // After capital changes hands and cash leaves the Chama account drawer pool...
        \App\Models\AuditLog::create([
            'user_id'     => \Auth::id(),
            'action'      => 'loan_disbursed',
            'entity_type' => 'App\Models\Loan',
            'entity_id'   => $loan->id,
            'description' => "Disbursed capital funds for loan #{$loan->id} to " . ($loan->borrower ? $loan->borrower->firstname . ' ' . $loan->borrower->lastname : 'Member') . " amounting to KES " . number_format($loan->amount, 2),
            'ip_address'  => request()->ip(),
        ]);


        LoanTimelineService::record(
            $loan,
            'loan_disbursed',
            'Loan funds disbursed'
        );

        /*
        |--------------------------------------------------------------------------
        | GENERATE SCHEDULE
        |--------------------------------------------------------------------------
        *

        //$loan->generateSchedule();
        $loan->generateSchedule();

        LoanTimelineService::record(
            $loan,
            'schedule_generated',
            'Repayment schedule generated'
        );


        return redirect()
            ->route('loans.schedule', $loan->id)
            ->with(
                'success',
                'Loan disbursed and schedule generated successfully.'
        );
    }*/


    /*
    |-----------------
    | DISBURSE LOAN
    |-----------------
    */
     
    public function disburse(Request $request, $id)
    {
        $loan = Loan::findOrFail($id);

        // Validate the optional transaction reference code
        $request->validate([
            'transaction_code' => 'nullable|string|max:50'
        ]);

        // Check if the loan is currently in the approved, non-disbursed lifecycle stage
        if ($loan->application_status === 'approved' && $loan->loan_status === 'not_disbursed') {
    
            $oldAmount = (float) $loan->amount;
            
            // Fallback picks $oldAmount if no custom amount input exists in the request body
            $newAmount = (float) $request->input('amount', $oldAmount);

            if ($oldAmount !== $newAmount) {
                /*\App\Models\AuditLog::create([
                    'user_id'     => auth()->id(),
                    'action'      => 'approved_loan_modified',
                    'entity_type' => 'App\Models\Loan',
                    'entity_id'   => $loan->id,
                    'description' => "Modified a fully approved loan (#LN-" . str_pad($loan->id, 5, '0', STR_PAD_LEFT) . ") while still in the non-disbursed queue. Principal value altered from KES " . number_format($oldAmount, 2) . " to KES " . number_format($newAmount, 2) . " for member " . ($loan->borrower->full_name ?? 'Member') . ".",
                    'ip_address'  => $request->ip()
                ]);*/

                LoanTimelineService::record(
                    $loan,
                    'loan_amended',
                    'Loan amount has been amended'
                );
            }
        }

        /*
        |--------------------------------------------------------------------------
        | ONLY APPROVED LOANS
        |--------------------------------------------------------------------------
        */
        if ($loan->application_status !== 'approved') {
            return back()->with(
                'error',
                'Only approved loans can be disbursed.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | LOAN RESERVE DEDUCTION PIPELINE
        |--------------------------------------------------------------------------
        | Pull the last balance row, deduct the principal amount, and record
        | the transaction row cleanly onto the loan_reserves table disk.
        |--------------------------------------------------------------------------
        */
        /*$lastReserveBalance = \DB::table('loan_reserves')
            ->orderBy('id', 'desc')
            ->value('balance') ?? 0;

        $newReserveBalance = round($lastReserveBalance - $loan->amount, 2);*/

        $netDisbursed = (float) ($loan->net_disbursed_amount ?? round($loan->amount - $loan->interest_amount, 2));
        $lastReserveBalance = round(\DB::table('loan_reserves')->sum('credit') - \DB::table('loan_reserves')->sum('debit'), 2);

        if ($netDisbursed > $lastReserveBalance) {
            return back()->with('error', '⚠️ Insufficient Loan Funding Reserve (Available: KES ' . number_format($lastReserveBalance, 2) . ', Required: KES ' . number_format($netDisbursed, 2) . '). Transfer funds from Central Vault first.');
        }

        $newReserveBalance = round($lastReserveBalance - $netDisbursed, 2);

        /*\DB::table('loan_reserves')->insert([
            'loan_id'          => $loan->id,
            'repayment_id'     => null,
            'type'             => 'disbursement',
            'transaction_code' => $request->transaction_code ?? null, // Logs the reference code
            'description'      => "Capital funds disbursement payout of KES " . number_format($loan->amount, 2) . " issued for member " . $loan->borrower->full_name . ".",
            'debit'            => $loan->amount,
            'credit'           => 0,
            'balance'          => $newReserveBalance,
            'user_id'          => auth()->id(), // Ties the disbursement to the active officer
            'created_at'       => now(),
            'updated_at'       => now()
        ]);*/

        \DB::table('loan_reserves')->insert([
            'loan_id'             => $loan->id,
            'repayment_id'        => null,
            'type'                => 'disbursement',
            'transaction_code'    => $request->transaction_code ?? null,
            'description'         => "Net Loan Disbursement of KES " . number_format($netDisbursed, 2) . " (Loan Face Value: KES " . number_format($loan->amount, 2) . ", Upfront Interest Retained: KES " . number_format($loan->interest_amount, 2) . ") to " . $loan->borrower->full_name . ".",
            'debit'               => $netDisbursed,
            'credit'              => 0,
            'principal_component' => $netDisbursed,
            'interest_component'  => (float) $loan->interest_amount,
            'fines_component'     => 0,
            'balance'             => $newReserveBalance,
            'user_id'             => auth()->id(),
            'created_at'          => now(),
            'updated_at'          => now(),
        ]);

        /*
        |--------------------------------------------------------------------------
        | DISBURSE
        |--------------------------------------------------------------------------
        */
        /*$loan->update([
            'loan_status'       => 'active',
            'disbursed_at'      => now(),
            'disbursement_date' => now()->format('Y-m-d'),
            'disbursed_by'      => auth()->id(),
        ]);*/

        $loan->update([
            'loan_status'          => 'active',
            'net_disbursed_amount' => $netDisbursed,
            'disbursed_at'         => now(),
            'disbursement_date'    => now()->format('Y-m-d'),
            'due_date'             => now()->addMonths(max(1, (int) $loan->duration_months))->format('Y-m-d'),
            'disbursed_by'         => auth()->id(),
        ]);

        // After capital changes hands and cash leaves the Chama account drawer pool...
        /*\App\Models\AuditLog::create([
            'user_id'     => \Auth::id(),
            'action'      => 'loan_disbursed',
            'entity_type' => 'App\Models\Loan',
            'entity_id'   => $loan->id,
            'description' => "Disbursed capital funds for loan #{$loan->id} to " . ($loan->borrower ? $loan->borrower->firstname . ' ' . $loan->borrower->lastname : 'Member') . " amounting to KES " . number_format($loan->amount, 2),
            'ip_address'  => $request->ip(),
        ]);*/

        LoanTimelineService::record(
            $loan,
            'loan_disbursed',
            'Loan funds disbursed'
        );

        /*
        |--------------------------------------------------------------------------
        | GENERATE SCHEDULE
        |--------------------------------------------------------------------------
        */
        $loan->generateSchedule();

        LoanTimelineService::record(
            $loan,
            'schedule_generated',
            'Repayment schedule generated'
        );

        return redirect()
            ->route('loans.schedule_view', $loan->id)
            ->with(
                'success',
                '💸 Loan capital funds disbursed and repayment calendar generated successfully.'
            );
    }


    

    /*
    |--------------------------------------------------------------------------
    | SCHEDULE A LOAN
    |--------------------------------------------------------------------------
    */
    public function schedule($id)
    {
        $loan = Loan::with([

            'borrower',
            'schedules',

        ])->findOrFail($id);

        /*
        |--------------------------------------------------------------------------
        | AUTO GENERATE PREVIEW SCHEDULE
        |--------------------------------------------------------------------------
        */

        if ($loan->schedules->count() == 0) {

            $loan->generateSchedule();

            $loan->load('schedules');
        }

        return view('loans.schedule', compact('loan'));

        LoanTimelineService::record(
            $this,
            'schedule_generated',
            'Repayment schedule generated'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | DELETE LOAN
    |--------------------------------------------------------------------------
    */

    public function destroy($id)
    {
        $loan = Loan::findOrFail($id);

        LoanTimelineService::record(
            $loan,
            'loan_deleted',
            'Loan deleted by ' . auth()->user()->name
        );

        //$loan->delete();
        $loan->update([
            'record_status' => 'archived'
        ]);

        return back()->with(
            'success',
            'Loan deleted successfully.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | SHOW LOAN
    |--------------------------------------------------------------------------
    */

    public function show(Loan $loan)
    {
        $loan->load([

            'borrower',

            'repayments',

            'schedules',

            'approvedBy',

            'disbursedBy',

            'histories',

        ]);

        return view(
            'loans.show',
            compact('loan')
        );
    }


    /*
    |--------------------------------------------------------------------------
    | EDIT LOAN
    |--------------------------------------------------------------------------
    */

    public function edit(Loan $loan)
    {
        $borrowers = Borrower::orderBy('full_name')->get();

        return view(
            'loans.edit',
            compact(
                'loan',
                'borrowers'
            )
        );
    }


    /*
    |--------------------------------------------------------------------------
    | UPDATE LOAN
    |--------------------------------------------------------------------------
    */

    /*public function update(
        Request $request,
        Loan $loan
        )
    {
        $request->validate([

            'approved_amount' =>
                'required|numeric|min:1',

            'interest_rate' =>
                'required|numeric|min:0',

            'duration_months' =>
                'required|integer|min:1',

            //'application_status' =>
            //    'required',
        ]);

    /*
    |--------------------------------------------------------------------------
    | Prevent Editing Disbursed Loans
    |--------------------------------------------------------------------------
    *

        if ($loan->disbursed_at) {

            return back()->with(

                'error',
                'Disbursed loans cannot be modified.'
            );
        }
        
        $principal = $request->approved_amount;

        $interestAmount =
            ($principal * $request->interest_rate) / 100;

        $totalPayable =
            $principal + $interestAmount;

        $monthlyInstallment =
            $totalPayable / $request->duration_months;


        $loan->update([

            'approved_amount' => $principal,

            'amount' => $principal,

            'principal_amount' => $principal,

            'interest_rate' => $request->interest_rate,

            'interest_amount' => $interestAmount,

            'duration_months' => $request->duration_months,

            'total_payable' => $totalPayable,

            'monthly_installment' => $monthlyInstallment,

            'balance' => $totalPayable,

        ]);

        LoanTimelineService::record(
            $loan,
            'loan_updated',
            'Loan terms updated by ' . auth()->user()->name
        );

        return redirect()
            ->route('loans.index')
            ->with(
                'success',
                'Loan updated successfully.'
            );
    }*/


        /*
    |--------------------------------------------------------------------------
    | UPDATE LOAN 
    |--------------------------------------------------------------------------
    */
    public function update(
        Request $request,
        Loan $loan
    ) {
        $request->validate([
            'approved_amount' => 'required|numeric|min:1',
            'interest_rate'   => 'required|numeric|min:0',
            'duration_months' => 'required|integer|min:1',
        ]);

        /*
        |--------------------------------------------------------------------------
        | Prevent Editing Disbursed Loans
        |--------------------------------------------------------------------------
        */
        if ($loan->disbursed_at) {
            return back()->with(
                'error',
                'Disbursed loans cannot be modified.'
            );
        }
        
        $principal = $request->approved_amount;
        $interestRate = (float) $request->interest_rate;
        $durationMonths = max(1, (int) $request->duration_months);
        $oldAmount = (float)$loan->amount;
        $newAmount = (float)$principal;

        /*
        |--------------------------------------------------------------------------
        | 🔥 NEW GUARDRAIL: LOG LOAN APPLICATION AMOUNT AMENDMENTS
        |--------------------------------------------------------------------------
        | Tracks if an operator updates the requested figure on a pending or 
        | approved non-disbursed loan application.
        */
        if ($oldAmount !== $newAmount) {
            /*\App\Models\AuditLog::create([
                'user_id'     => auth()->id(),
                'action'      => 'loan_application_amended',
                'entity_type' => 'App\Models\Loan',
                'entity_id'   => $loan->id,
                'description' => "Amended loan application #" . str_pad($loan->id, 5, '0', STR_PAD_LEFT) . " for member " . ($loan->borrower ? $loan->borrower->firstname . ' ' . $loan->borrower->lastname : 'Member') . ". Principal amount value updated from KES " . number_format($oldAmount, 2) . " to KES " . number_format($newAmount, 2) . ".",
                'ip_address'  => $request->ip()
            ]);*/
        }

        //$interestAmount = ($principal * $request->interest_rate) / 100;
        //$totalPayable = $principal + $interestAmount;
        //$monthlyInstallment = $totalPayable / $request->duration_months;

        // Upfront interest deduction model: interest deducted upfront, face value = total payable
        $interestAmount = round(($principal * $interestRate) / 100, 2);
        $netDisbursed = round($principal - $interestAmount, 2);
        $totalPayable = $principal;
        $monthlyInstallment = round($totalPayable / $durationMonths, 2);

        /*$loan->update([
            'approved_amount'     => $principal,
            'amount'              => $principal,
            'principal_amount'    => $principal,
            'interest_rate'       => $request->interest_rate,
            'interest_amount'     => $interestAmount,
            'duration_months'     => $request->duration_months,
            'total_payable'       => $totalPayable,
            'monthly_installment' => $monthlyInstallment,
            'balance'             => $totalPayable,
        ]);*/

        $loan->update([
            'approved_amount'      => $principal,
            'net_disbursed_amount' => $netDisbursed,
            'amount'               => $principal,
            'principal_amount'     => $principal,
            'interest_rate'        => $interestRate,
            'interest_amount'      => $interestAmount,
            'duration_months'      => $durationMonths,
            'total_payable'        => $totalPayable,
            'monthly_installment'  => $monthlyInstallment,
            'balance'              => $totalPayable,
        ]);

        \App\Services\LoanTimelineService::record(
            $loan,
            'loan_updated',
            'Loan terms updated by ' . auth()->user()->name
        );

        return redirect()
            ->route('loans.index')
            ->with(
                'success',
                'Loan updated successfully.'
            );
    }



    /*
    |--------------------------------------------------------------------------
    | CREDIT ENGINE
    |--------------------------------------------------------------------------
    * WORKING

    private function generateCreditScore($borrowerId)
    {
        /*
        |--------------------------------------------------------------------------
        | PREVIOUS LOANS
        |--------------------------------------------------------------------------
        *

        $previousLoans = Loan::where(
            'borrower_id',
            $borrowerId
        )->count();

        /*
        |--------------------------------------------------------------------------
        | NEW BORROWERS
        |--------------------------------------------------------------------------
        *

        if ($previousLoans == 0) {

            return rand(50, 75);
        }

        /*
        |--------------------------------------------------------------------------
        | EXISTING BORROWERS
        |--------------------------------------------------------------------------
        *

        $completedLoans = Loan::where(
            'borrower_id',
            $borrowerId
        )
        ->completedLoans()
        ->count();

        $overdueLoans = Loan::where(
            'borrower_id',
            $borrowerId
        )
        ->overdueLoans()
        ->count();

        /*
        |--------------------------------------------------------------------------
        | SCORING
        |--------------------------------------------------------------------------
        *

        $score = 60;

        $score += ($completedLoans * 10);

        $score -= ($overdueLoans * 15);

        /*
        |--------------------------------------------------------------------------
        | LIMITS
        |--------------------------------------------------------------------------
        *

        return max(1, min(100, $score));
    } WORKING*/


    /*private function generateCreditScore($borrowerId)
    {
    /*
    |--------------------------------------------------------------------------
    | PREVIOUS GENUINE LOANS (FILTER OUT REJECTED APPLICATIONS)
    |--------------------------------------------------------------------------
    *
    // 🔥 FIXED: We only count loans that were approved by the committee
    $totalLegitLoans = Loan::where('borrower_id', $borrowerId)
        ->where('application_status', 'approved')
        ->count();

    /*
    |--------------------------------------------------------------------------
    | NEW BORROWERS SAFE DEFAULT
    |--------------------------------------------------------------------------
    *
    if ($totalLegitLoans == 0) {
        return 70; // A fair, clean starting score for new trustworthy members
    }

    /*
    |--------------------------------------------------------------------------
    | HISTORICAL DATA LIFECYCLE TRACKERS
    |--------------------------------------------------------------------------
    *
    $completedLoans = Loan::where('borrower_id', $borrowerId)
        ->where('application_status', 'approved')
        ->where('loan_status', 'completed')
        ->count();

    $overdueLoans = Loan::where('borrower_id', $borrowerId)
        ->where('application_status', 'approved')
        ->where('loan_status', 'overdue')
        ->count();

    /*
    |--------------------------------------------------------------------------
    | REPAYMENT STRUCTURE AND PERFORMANCE RATIOS
    |--------------------------------------------------------------------------
    *
    // Sum up everything this member has ever successfully repaid
    $totalAmountPaid = \App\Models\Repayment::whereHas('loan', function($q) use ($borrowerId) {
            $q->where('borrower_id', $borrowerId)->where('application_status', 'approved');
        })
        ->where('status', 'completed')
        ->sum('amount');

    // Sum up the absolute total amount they were supposed to pay back
    $totalAmountExpected = Loan::where('borrower_id', $borrowerId)
        ->where('application_status', 'approved')
        ->sum('total_payable');

    // Calculate the repayment percentage factor
    $repaymentRate = $totalAmountExpected > 0 
        ? ($totalAmountPaid / $totalAmountExpected) * 100 
        : 0;

    /*
    |--------------------------------------------------------------------------
    | DYNAMIC CREDIT SCORING ENGINE MATHEMATICS
    |--------------------------------------------------------------------------
    *
    $score = 65; // Base starting points anchor

    // Reward points for successfully finishing loans
    $score += ($completedLoans * 10);

    // Dynamic reward: Add points matching their contribution repayment performance rate
    $score += ($repaymentRate * 0.25); // Gives up to +25 points for perfect repayment histories

    // Heavy penalty for active overdue items
    $score -= ($overdueLoans * 20);

    /*
    |--------------------------------------------------------------------------
    | ENFORCE SYSTEM UPPER AND LOWER SECURITY LIMIT BOUNDS
    |--------------------------------------------------------------------------
    *
        return max(1, min(100, round($score)));
    }*/
        

    /**
     * 🚀 CLEANED SUMMARY ALIGNMENT: 
     * Erased hardcoded calculations logic to point directly to your unified risk engine.
     */
    private function generateCreditScore($borrowerId)
    {
        return app(\App\Services\CreditScoringEngineService::class)->calculateScore($borrowerId);
    }


    /**
    * Display a comprehensive, exportable, and filterable data registry of all Chama loans.
    */
    public function listRegister(Request $request)
    {
        Loan::processOverdues();

        $query = \App\Models\Loan::with('borrower');

        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->whereHas('borrower', function ($q) use ($search) {
                $q->where('firstname', 'like', "%{$search}%")
                ->orWhere('lastname', 'like', "%{$search}%");
            });
        }

        if ($request->has('status') && $request->status != '' && $request->status !== 'ALL') {
            $query->where('loan_status', strtolower($request->status));
        }

        $loansRaw = $query->orderBy('created_at', 'desc')->get();

        // 🔥 FIXED: If a loan application is rejected, its active balance must be exactly 0
        foreach ($loansRaw as $loan) {
            if ($loan->application_status === 'rejected') {
                $loan->balance = 0.00;
                $loan->loan_status = 'rejected';
            }
        }

    // Paginate the collection manually to match your standard 10 items chunk per page view
    $page = $request->input('page', 1);
    $perPage = 10;
    $loans = new \Illuminate\Pagination\LengthAwarePaginator(
        $loansRaw->forPage($page, $perPage),
        $loansRaw->count(),
        $perPage,
        $page,
        ['path' => $request->url(), 'query' => $request->query()]
    );

    $borrowers = \App\Models\Borrower::orderBy('firstname')->get();

    return view('loans.list', compact('loans', 'borrowers'));
}



/**
 * Display a comprehensive, exportable, and filterable vetting desk of all overdue loans in default.
 */
public function arrearsDesk(Request $request)
{
    Loan::processOverdues();

    // Eager load borrower profiles to avoid performance lag
    $query = \App\Models\Loan::with('borrower')
        ->where('application_status', 'approved')
        ->where('loan_status', 'overdue');

    // 1. Text Search Filter across names
    if ($request->has('search') && $request->search != '') {
        $search = $request->search;
        $query->whereHas('borrower', function ($q) use ($search) {
            $q->where('firstname', 'like', "%{$search}%")
              ->orWhere('lastname', 'like', "%{$search}%");
        });
    }

    // 2. Sort by the highest remaining outstanding balance value at risk (Largest Defaulters First)
    $loans = $query->orderBy('balance', 'desc')
        ->paginate(10)
        ->withQueryString();

    // Calculate total capital value currently trapped in active default
    $totalArrearsTrapped = \App\Models\Loan::where('application_status', 'approved')
        ->where('loan_status', 'overdue')
        ->sum('balance');

    $totalPenaltyTrapped = \App\Models\Loan::where('application_status', 'approved')
        ->where('loan_status', 'overdue')
        ->sum('penalty_amount');

    return view('loans.arrears', compact('loans', 'totalArrearsTrapped', 'totalPenaltyTrapped'));
}


/**
 * Display the Loan Repayments dual-table desk workspace.
 */
public function repaymentsDesk(Request $request)
{
    Loan::processOverdues();

    $search = $request->input('search');

    /*
    |--------------------------------------------------------------------------
    | TABLE 1: UPCOMING SCHEDULED INSTALLMENTS
    |--------------------------------------------------------------------------
    */
    $scheduleQuery = \App\Models\LoanSchedule::with('loan.borrower')
        // 🔥 FIXED: Added the missing closing parenthesis and block brackets below
        ->whereHas('loan', function($q) {
            $q->where('application_status', 'approved')
              ->whereIn('loan_status', ['active', 'ongoing', 'overdue']);
        })
        ->whereIn('status', ['pending', 'overdue', 'partial']);

    if ($search) {
        $scheduleQuery->whereHas('loan.borrower', function ($q) use ($search) {
            $q->where('firstname', 'like', "%{$search}%")
              ->orWhere('lastname', 'like', "%{$search}%");
        });
    }

    // Sort by earliest installment due date milestone first
    $scheduledInstallments = $scheduleQuery->orderBy('due_date', 'asc')
        ->paginate(10, ['*'], 'installments_page')
        ->withQueryString();
        

    /*
    |--------------------------------------------------------------------------
    | TABLE 2: LATEST REPAYMENTS RECEIVED ACTIVITY STREAM
    |--------------------------------------------------------------------------
    */
    $repaymentQuery = \App\Models\Repayment::with('loan.borrower');

    if ($search) {
        $repaymentQuery->whereHas('loan.borrower', function ($q) use ($search) {
            $q->where('firstname', 'like', "%{$search}%")
              ->orWhere('lastname', 'like', "%{$search}%");
        });
    }

    // Sort by latest transaction timeline date entry first
    $latestRepayments = $repaymentQuery->orderBy('created_at', 'desc')
        ->paginate(10, ['*'], 'repayments_page')
        ->withQueryString();

    return view('loans.repayments', compact('scheduledInstallments', 'latestRepayments'));
}


/*
 * Export the Master Loans Register into your configured Excel format.
 *
public function exportMasterLoans(Request $request)
{
    $query = Loan::with('borrower');

    // Apply the exact same name filters used on your register view desk
    if ($request->filled('search')) {
        $search = $request->search;
        $query->whereHas('borrower', function ($q) use ($search) {
            $q->where('firstname', 'like', "%{$search}%")
              ->orWhere('lastname', 'like', "%{$search}%");
        });
    }

    if ($request->has('status') && $request->status != '' && $request->status !== 'ALL') {
        $query->where('loan_status', strtolower($request->status));
    }

    // Pull all matching entries chronologically
    $loans = $query->orderBy('created_at', 'desc')->get();

    // Trigger an instant browser spreadsheet download stream matching your template layout
    return response()->streamDownload(function () use ($loans) {
        echo view('loans.exports.excel', compact('loans'))->render();
    }, 'Chama_Master_Loans_Register_' . date('Y-m-d') . '.xls', [
        'Content-Type' => 'application/vnd.ms-excel',
        'Cache-Control' => 'max-age=0'
    ]);
}*/


/**
     * Unified Master Loan Excel Export Spreadsheet Stream Generator
     */
    public function exportMasterLoans(Request $request)
    {
        $query = Loan::with('borrower');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('borrower', function ($q) use ($search) {
                $q->where('firstname', 'like', "%{$search}%")->orWhere('lastname', 'like', "%{$search}%");
            });
        }
        if ($request->filled('from_date')) { $query->where('loan_date', '>=', $request->from_date); }
        if ($request->filled('to_date')) { $query->where('loan_date', '<=', $request->to_date); }

        $sortDirection = ($request->input('sort') === 'asc') ? 'asc' : 'desc';
        $loans = $query->orderBy('id', $sortDirection)->get();

        return response()->streamDownload(function () use ($loans) {
            echo view('loans.exports.excel', compact('loans'))->render();
        }, 'Chama_Master_Loans_Register_' . date('Y-m-d') . '.xls', [
            'Content-Type' => 'application/vnd.ms-excel',
            'Cache-Control' => 'max-age=0'
        ]);
    }

/**
 * Export the Arrears Defaulters Register into your configured Excel format.
 */
public function exportArrears(Request $request)
{
    $query = Loan::with('borrower')
        ->where('application_status', 'approved')
        ->where('loan_status', 'overdue');

    if ($request->filled('search')) {
        $search = $request->search;
        $query->whereHas('borrower', function ($q) use ($search) {
            $q->where('firstname', 'like', "%{$search}%")
              ->orWhere('lastname', 'like', "%{$search}%");
        });
    }

    $loans = $query->orderBy('balance', 'desc')->get();

    return response()->streamDownload(function () use ($loans) {
        echo view('loans.exports.arrears_excel', compact('loans'))->render();
    }, 'Chama_Defaulters_Arrears_Report_' . date('Y-m-d') . '.xls', [
        'Content-Type' => 'application/vnd.ms-excel',
        'Cache-Control' => 'max-age=0'
    ]);
}

/**
 * 🔥 NEW: Export the Latest Repayments History into your configured Excel format.
 */
/*public function exportRepaymentsHistory(Request $request)
{
    $search = $request->input('search');
    $query = \App\Models\Repayment::with('loan.borrower');

    if ($search) {
        $query->whereHas('loan.borrower', function ($q) use ($search) {
            $q->where('firstname', 'like', "%{$search}%")
              ->orWhere('lastname', 'like', "%{$search}%");
        });
    }

    $latestRepayments = $query->orderBy('created_at', 'desc')->get();

    return response()->streamDownload(function () use ($latestRepayments) {
        echo view('loans.exports.repayments_excel', compact('latestRepayments'))->render();
    }, 'Chama_Loan_Repayments_Report_' . date('Y-m-d') . '.xls', [
        'Content-Type' => 'application/vnd.ms-excel',
        'Cache-Control' => 'max-age=0'
    ]);
}*/

    /*public function exportRepaymentsHistory(Request $request)
    {
        $query = \App\Models\Repayment::with('loan.borrower');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('loan.borrower', function ($q) use ($search) {
                $q->where('firstname', 'like', "%{$search}%")
                  ->orWhere('lastname', 'like', "%{$search}%");
            });
        }

        if ($request->filled('method')) {
            $query->where('payment_method', $request->method);
        }

        $repayments = $query->orderBy('payment_date', 'desc')->get();
        $currencyBase = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';

        $csvRows = [];
        $csvRows[] = '"CHAMA REPAYMENT COLLECTION AUDIT LOG"';
        $csvRows[] = '"Generated: ' . date('Y-m-d H:i') . ' | Denomination Base: ' . $currencyBase . '"';
        $csvRows[] = '';
        $csvRows[] = "Payment Date,Loan Ref ID,Member Full Name,Total Paid ({$currencyBase}),Principal Recovered ({$currencyBase}),Interest Collected ({$currencyBase}),Fines Collected ({$currencyBase}),Payment Method,Receipt Ref";

        foreach ($repayments as $rep) {
            $csvRows[] = [
                '"' . $rep->payment_date . '"',
                '"#LN-' . str_pad($rep->loan_id, 5, '0', STR_PAD_LEFT) . '"',
                '"' . ($rep->loan->borrower->full_name ?? 'Unknown') . '"',
                $rep->amount,
                $rep->principal_paid ?? 0,
                $rep->interest_paid ?? 0,
                $rep->fines_paid ?? 0,
                strtoupper($rep->payment_method),
                '"' . ($rep->transaction_code ?? 'N/A') . '"',
            ];
        }

        $csvContent = implode("\n", array_map(fn($r) => is_array($r) ? implode(',', $r) : $r, $csvRows));

        return response()->streamDownload(fn() => print($csvContent), 'Chama_Repayments_Audit_' . date('Y-m-d') . '.csv', [
            'Content-Type' => 'text/csv',
            'Cache-Control' => 'max-age=0',
        ]);
    }*/

        public function exportRepaymentsHistory(Request $request)
    {
        $query = \App\Models\Repayment::with('loan.borrower');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('loan.borrower', fn($q) => $q->where('firstname', 'like', "%{$search}%")->orWhere('lastname', 'like', "%{$search}%"));
        }
        if ($request->filled('method')) {
            $query->where('payment_method', $request->method);
        }

        $latestRepayments = $query->orderBy('payment_date', 'desc')->get();
        $currencyBase = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';

        return response()->streamDownload(function () use ($latestRepayments, $currencyBase) {
            echo view('loans.exports.repayments_excel', compact('latestRepayments', 'currencyBase'))->render();
        }, 'Chama_Repayments_Audit_' . date('Ymd') . '.xls', [
            'Content-Type' => 'application/vnd.ms-excel',
        ]);
    }




/*
 * REFACTORED: Stream a genuine, fast .PDF binary download of the loan registry.
 *
public function downloadLoansPdf(Request $request)
{
    $query = Loan::with('borrower');

    if ($request->filled('search')) {
        $search = $request->search;
        $query->whereHas('borrower', function ($q) use ($search) {
            $q->where('firstname', 'like', "%{$search}%")
              ->orWhere('lastname', 'like', "%{$search}%");
        });
    }

    if ($request->filled('status') && $request->status !== 'ALL') {
        $query->where('loan_status', strtolower($request->status));
    }

    $loans = $query->orderBy('created_at', 'desc')->get();

    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('loans.exports.pdf_file', compact('loans'))
        ->setPaper('a4', 'landscape');

    return $pdf->download('Chama_Master_Loans_Register_' . date('Y-m-d') . '.pdf');
}*/

/**
     * Unified Landscape A4 PDF Document Generation Stream
     */
    public function downloadLoansPdf(Request $request)
    {
        $query = Loan::with('borrower');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('borrower', function ($q) use ($search) {
                $q->where('firstname', 'like', "%{$search}%")->orWhere('lastname', 'like', "%{$search}%");
            });
        }
        if ($request->filled('from_date')) { $query->where('loan_date', '>=', $request->from_date); }
        if ($request->filled('to_date')) { $query->where('loan_date', '<=', $request->to_date); }

        $sortDirection = ($request->input('sort') === 'asc') ? 'asc' : 'desc';
        $loans = $query->orderBy('id', $sortDirection)->get();

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('loans.exports.pdf_file', compact('loans'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('Chama_Master_Loans_Register_' . date('Y-m-d') . '.pdf');
    }


    /**
    * REFACTORED: Stream a genuine, fast .PDF binary download of the repayments history ledger.
    */
    public function downloadRepaymentsPdf(Request $request)
    {
        $search = $request->input('search');
        $query = \App\Models\Repayment::with('loan.borrower');

        if ($search) {
            $query->whereHas('loan.borrower', function ($q) use ($search) {
                $q->where('firstname', 'like', "%{$search}%")
                ->orWhere('lastname', 'like', "%{$search}%");
            });
        }

        // Load all records chronologically matching active search parameters
        $latestRepayments = $query->orderBy('created_at', 'desc')->get();

        // Compile view file directly inside the Dompdf background engine container
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('loans.exports.repayments_pdf', compact('latestRepayments'))
            ->setPaper('a4', 'landscape'); // Uses clean horizontal wide sheets spacing

        return $pdf->download('Chama_Loan_Repayments_Report_' . date('Y-m-d') . '.pdf');
    }


    /**
     * Display the Master Loans Ledger Report page with advanced filters, sorting, and pagination.
     */
    public function masterLedgerReport(Request $request)
    {
        Loan::processOverdues();

        // 1. COLLECT USER INTERFACE FILTER PARAMETERS
        $search = $request->input('search');
        $status = $request->input('status'); // pending, approved, rejected, active, overdue, completed
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');
        
        // Dynamic Sorting Column & Direction Parameters
        $sortBy = $request->input('sort_by', 'id'); // id, amount, balance, loan_date
        $sortOrder = $request->input('sort_order', 'desc'); // desc, asc

        // Validate safe column fallback inputs to prevent SQL injection vulnerabilities
        if (!in_array($sortBy, ['id', 'amount', 'balance', 'loan_date'])) { $sortBy = 'id'; }
        if (!in_array($sortOrder, ['asc', 'desc'])) { $sortOrder = 'desc'; }

        // 2. CONSTRUCT EXTENSIBLE QUERY WITH EAGER RELATIONSHIPS LOADED
        $query = \App\Models\Loan::with('borrower');

                        // Filter A: Member Profile Name keyword search
        if ($search) {
            // Trim any accidental spaces or hidden character lines
            $searchKeyword = trim($search);

            $query->whereHas('borrower', function($q) use ($searchKeyword) {
                // 🚀 BULLETPROOF: Lowercases both the search keyword and the combined database columns for an exact match
                $q->where(\DB::raw("LOWER(firstname || ' ' || lastname)"), 'like', '%' . strtolower($searchKeyword) . '%')
                  ->orWhere(\DB::raw("LOWER(lastname || ' ' || firstname)"), 'like', '%' . strtolower($searchKeyword) . '%')
                  ->orWhere('firstname', 'like', "%{$searchKeyword}%")
                  ->orWhere('lastname', 'like', "%{$searchKeyword}%")
                  ->orWhere('contact_no', 'like', "%{$searchKeyword}%");
            });
        }



        // Filter B: Life-cycle Portfolio Status Switch
        if ($status) {
            if ($status === 'pending') {
                $query->where('application_status', 'pending');
            } elseif ($status === 'review') {
                $query->whereIn('application_status', ['approved', 'rejected'])->where('loan_status', 'not_disbursed');
            
            // 🚀 FIXED: Captures active serving accounts whether labeled as 'active' or 'ongoing'
            } elseif ($status === 'active' || $status === 'ongoing') {
                $query->whereIn('loan_status', ['active', 'ongoing']);
                
            } else {
                $query->where('loan_status', $status);
            }
        }


        // Filter C: Historical Date Constraints
        if ($fromDate) { $query->where('loan_date', '>=', $fromDate); }
        if ($toDate) { $query->where('loan_date', '<=', $toDate); }

        // 3. EXECUTE METRICS AGGREGATIONS OVER FILTERED BOUNDARIES
        $totalLoansVolume = (clone $query)->sum('amount');
        $totalOutstandingDebt = (clone $query)->sum('balance');

        // 4. APPLY DISK SORTING AND MEMORY-SAFE PAGINATION
        $loans = $query->orderBy($sortBy, $sortOrder)
            ->paginate(15)
            ->withQueryString();

        // Pluck profile listings to populate your autocomplete suggestion row boxes
        $borrowers = \App\Models\Borrower::orderBy('firstname', 'asc')->get();
        $currency = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';

        return view('financials.loans_ledger', compact(
            'loans',
            'borrowers',
            'totalLoansVolume',
            'totalOutstandingDebt',
            'sortBy',
            'sortOrder',
            'currency'
        ));
    }

        /**
     * Cancel a non-disbursed loan or execute an immutable double-entry reversal
     * for a disbursed loan with zero repayments.
     */
    public function reverseLoan(Request $request, $id)
    {
        $request->validate([
            'reversal_reason' => 'required|string|min:10|max:500',
        ], [
            'reversal_reason.required' => 'A detailed audit rationale is mandatory to cancel or reverse a loan.',
            'reversal_reason.min'      => 'Please provide at least 10 characters explaining the reason for this reversal.',
        ]);

        $loan = Loan::with(['borrower', 'repayments', 'schedules'])->findOrFail($id);

        if (in_array($loan->loan_status, ['reversed', 'cancelled', 'completed'], true) || $loan->application_status === 'cancelled') {
            return back()->with('error', '⚠️ Operation Aborted: This loan is already closed, cancelled, or reversed.');
        }

        // Block reversal if repayments have already been posted against this loan
        $totalRepaid = round((float) $loan->repayments()->where('status', 'completed')->sum('amount'), 2);
        if ($totalRepaid > 0) {
            return back()->with('error', '🛑 Reversal Blocked: KES ' . number_format($totalRepaid, 2) . ' in repayments has already been collected against this loan. Reverse the repayment receipts first before voiding the loan.');
        }

        $isDisbursed = !is_null($loan->disbursed_at) || in_array($loan->loan_status, ['active', 'ongoing', 'overdue'], true);
        $memberName = $loan->borrower ? $loan->borrower->full_name : 'Member';
        $reason = trim($request->reversal_reason);

        \DB::transaction(function () use ($loan, $isDisbursed, $memberName, $reason) {
            $beforeState = $loan->only([
                'application_status',
                'loan_status',
                'amount',
                'net_disbursed_amount',
                'balance',
                'penalty_amount',
            ]);

            if ($isDisbursed) {
                $netDisbursed = (float) ($loan->net_disbursed_amount ?? round($loan->amount - $loan->interest_amount, 2));

                // 1. Restore net disbursed cash back into Loan Funding Reserve via immutable credit entry
                $lastReserveBalance = round(\DB::table('loan_reserves')->sum('credit') - \DB::table('loan_reserves')->sum('debit'), 2);
                $newReserveBalance = round($lastReserveBalance + $netDisbursed, 2);

                \DB::table('loan_reserves')->insert([
                    'loan_id'             => $loan->id,
                    'repayment_id'        => null,
                    'type'                => 'loan_reversal',
                    'transaction_code'    => 'REV-LN-' . str_pad($loan->id, 5, '0', STR_PAD_LEFT),
                    'description'         => "🔄 LOAN REVERSAL INFLOW: Restored KES " . number_format($netDisbursed, 2) . " (Face Value: KES " . number_format($loan->amount, 2) . ") from voided loan #LN-" . str_pad($loan->id, 5, '0', STR_PAD_LEFT) . " [{$memberName}]. Reason: {$reason}",
                    'debit'               => 0,
                    'credit'              => $netDisbursed,
                    'principal_component' => $netDisbursed,
                    'interest_component'  => 0,
                    'fines_component'     => 0,
                    'balance'             => $newReserveBalance,
                    'user_id'             => auth()->id() ?? 1,
                    'created_at'          => now(),
                    'updated_at'          => now(),
                ]);

                // 2. Cancel all generated installment schedule rows
                $loan->schedules()->update(['status' => 'cancelled']);

                // 3. Mark loan as reversed & zero out active liability
                $loan->update([
                    'application_status'  => 'reversed',
                    'loan_status'         => 'reversed',
                    'balance'             => 0,
                    'outstanding_balance' => 0,
                    'penalty_amount'      => 0,
                    'reviewer_notes'      => trim("[REVERSED] {$reason} | " . ($loan->reviewer_notes ?? '')),
                ]);

                LoanTimelineService::record(
                    $loan,
                    'loan_reversed',
                    "Disbursed loan reversed & KES " . number_format($netDisbursed, 2) . " returned to Loan Reserve. Reason: {$reason}",
                    ['net_restored' => $netDisbursed, 'reason' => $reason]
                );
            } else {
                // Pre-disbursement cancellation (no vault cash movement needed)
                $loan->update([
                    'application_status'  => 'cancelled',
                    'loan_status'         => 'cancelled',
                    'balance'             => 0,
                    'outstanding_balance' => 0,
                    'reviewer_notes'      => trim("[CANCELLED] {$reason} | " . ($loan->reviewer_notes ?? '')),
                ]);

                LoanTimelineService::record(
                    $loan,
                    'loan_cancelled',
                    "Loan application cancelled prior to disbursement. Reason: {$reason}",
                    ['reason' => $reason]
                );
            }

            // 4. Write to centralized audit log stream
            \App\Services\AuditTrailService::log(
                'financial',
                $isDisbursed ? 'loan_reversed' : 'loan_cancelled',
                ($isDisbursed ? "Reversed disbursed loan #LN-" : "Cancelled loan #LN-") . str_pad($loan->id, 5, '0', STR_PAD_LEFT) . " for [{$memberName}] (KES " . number_format($loan->amount, 2) . "). Reason: {$reason}",
                $loan,
                $beforeState,
                $loan->fresh()->only(['application_status', 'loan_status', 'balance', 'penalty_amount'])
            );

            // 5. Notify member
            NotificationService::send(
                $loan->borrower_id,
                'loan_reversed',
                "Loan #LN-" . str_pad($loan->id, 5, '0', STR_PAD_LEFT) . " for KES " . number_format($loan->amount, 2) . " has been cancelled/reversed. Note: {$reason}"
            );
        });

        return redirect()
            ->route('loans.index')
            ->with('success', $isDisbursed
                ? '🔄 Disbursed loan reversed cleanly and net funds restored to the Loan Funding Reserve.'
                : '🛑 Loan application cancelled and logged in the audit trail.');
    }

}
