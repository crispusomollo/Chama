<?php

namespace App\Http\Controllers;

use App\Models\Borrower;
use App\Models\Contribution;
use App\Models\Loan;
use App\Models\Repayment;
use App\Models\WelfareClaim;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Entry Router Gatekeeper: Detects the Spatie security role 
     * and streams the targeted specialized dashboard panels.
     */
    public function index()
    {
        $user = auth()->user();
        
        // Dynamic settings extractions
        $currency = Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';
        $chartThemeAccent = Setting::where('key', 'chart_theme_accent')->value('value') ?? '#059669';

        // 🔀 DYNAMIC ROLE REDIRECTION ROUTING SWITCH
        if ($user->hasRole('treasurer')) {
            return $this->renderTreasurerDashboard($currency, $chartThemeAccent);
        }
        
        if ($user->hasRole('secretary')) {
            return $this->renderSecretaryDashboard($currency);
        }
        
        if ($user->hasRole('auditor')) {
            return $this->renderAuditorDashboard($currency);
        }
        
        if ($user->hasRole('member')) {
            return $this->renderMemberDashboard($user, $currency);
        }

        // Standard Default Admin Clearance Workspace (Your active customized desk layout)
        return $this->renderAdminDashboard($currency, $chartThemeAccent);
    }

        /**
     * 👑 1. ADMIN CLEARANCE DESK ENGINE (CORRECTED ATOMIC PROPERTIES)
     */
    protected function renderAdminDashboard($currency, $chartThemeAccent)
    {
        $loanApplicationsCount = Loan::where('application_status', 'pending')->count();
        $loanReviewCount = Loan::where('application_status', 'approved')->where('loan_status', 'not_disbursed')->count();
        $pendingWelfareClaims = WelfareClaim::where('status', 'pending')->count();
        $totalActionItemsTasks = $loanApplicationsCount + $loanReviewCount + $pendingWelfareClaims;

        $monthKey = now()->format('Y-m');
        $thisMonthContributions = Contribution::where('period', $monthKey)->sum('amount');
        $thisMonthRepayments = Repayment::whereBetween('payment_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])->sum('amount');

        $overdueLoansRiskCount = Loan::where('loan_status', 'overdue')->count();
        $overdueLoansRiskAmount = Loan::where('loan_status', 'overdue')->sum('balance');
        
        $latestSystemLogs = DB::table('central_audit_logs')->orderBy('id', 'desc')->take(5)->get()->map(function($log) {
            return (object)[
                'created_at' => $log->created_at ? \Carbon\Carbon::parse($log->created_at) : now(),
                'action' => $log->action_slug ?? 'action',
                'admin_name' => $log->operator_name ?? 'System',
                'description' => $log->description_memo ?? ''
            ];
        });

        $hasUrgentPendingLoans = Loan::where('application_status', 'pending')->where('created_at', '<=', now()->subDays(2))->exists();
        $hasUrgentWelfareClaims = WelfareClaim::where('status', 'pending')->where('created_at', '<=', now()->subDays(2))->exists();

        // Query active policy constraints directly from your system_rules table matching active configurations
        $currentYear = date('Y');
        $activeRule = \App\Models\SystemRule::where('effective_from', '<=', "{$currentYear}-12-31")
            ->orderBy('effective_from', 'desc')
            ->first();

        // Fallback checks mirroring your sandbox configuration matrix records data
        $perMemberTarget = $activeRule ? (float)($activeRule->monthly_contribution ?? 1500.00) : 1500.00;
        $sharesAllocation = $activeRule ? (float)($activeRule->shares_allocation ?? 1000.00) : 1000.00;
        $insuranceAllocation = $activeRule ? (float)($activeRule->insurance_allocation ?? 500.00) : 500.00;

        $widgetData = (object)[
            'current_year'         => $currentYear,
            'policy_title'         => $activeRule ? ($activeRule->name ?? 'Standard Group Micro-Credit Operational Bylaws') : 'Standard Group Micro-Credit Operational Bylaws',
            'has_split'            => $insuranceAllocation > 0,
            'shares_allotment'     => $sharesAllocation,    // Fixed: Added back property structural anchor
            'insurance_allotment'  => $insuranceAllocation, // Fixed: Added back property structural anchor
            'shares_volume'        => Contribution::where('status', 'paid')->where('period', 'like', "{$currentYear}%")->sum('shares_amount'),
            'insurance_volume'     => Contribution::where('status', 'paid')->where('period', 'like', "{$currentYear}%")->sum('insurance_amount'),
            'gross_volume'         => Contribution::where('status', 'paid')->where('period', 'like', "{$currentYear}%")->sum('amount'),
            'member_pool_count'    => Borrower::count(),
            'expected_monthly'     => $perMemberTarget
        ];

        $chartLabels = []; $chartData = [];
        for ($i = 6; $i >= 0; $i--) {
            $chartLabels[] = now()->subDays($i)->format('d M');
            $chartData[] = Contribution::where('contribution_date', now()->subDays($i)->toDateString())->sum('amount');
        }

        return view('dashboard', compact(
            'currency', 'chartThemeAccent', 'totalActionItemsTasks', 'loanApplicationsCount',
            'loanReviewCount', 'pendingWelfareClaims', 'thisMonthContributions', 'thisMonthRepayments',
            'overdueLoansRiskCount', 'overdueLoansRiskAmount', 'latestSystemLogs',
            'hasUrgentPendingLoans', 'hasUrgentWelfareClaims', 'widgetData', 'chartLabels', 'chartData'
        ));
    }


    /**
     * 💰 2. TREASURER DISK VIEW ROUTINE
     */
    protected function renderTreasurerDashboard($currency, $chartThemeAccent)
    {
        $disbursementQueue = Loan::where('application_status', 'approved')->where('loan_status', 'not_disbursed')->get();
        $totalCapitalToDisburse = Loan::where('application_status', 'approved')->where('loan_status', 'not_disbursed')->sum('amount');
        
        // Grab recent cleared system cash inflow adjustments
        $recentRepayments = Repayment::orderBy('id', 'desc')->take(5)->get();

        return view('dashboards.treasurer', compact('currency', 'chartThemeAccent', 'disbursementQueue', 'totalCapitalToDisburse', 'recentRepayments'));
    }

    /**
     * 📝 3. SECRETARY WORKSPACE DESK ROUTINE
     */
    protected function renderSecretaryDashboard($currency)
    {
        $pendingWelfareClaims = WelfareClaim::where('status', 'pending')->get();
        $recentRegistrations = Borrower::orderBy('id', 'desc')->take(5)->get();

        return view('dashboards.secretary', compact('currency', 'pendingWelfareClaims', 'recentRegistrations'));
    }

    /**
     * 🔎 4. AUDITOR CONSOLE TRACK FLOW ROUTINE
     */
    protected function renderAuditorDashboard($currency)
    {
        $latestSystemLogs = DB::table('central_audit_logs')->orderBy('id', 'desc')->take(15)->get();

        return view('dashboards.auditor', compact('currency', 'latestSystemLogs'));
    }

    /*
     * 👤 5. REGULAR PASSIVE MEMBER PROFILE CONSOLE ROUTINE
     *
    protected function renderMemberDashboard($user, $currency)
    {
        // Try linking user session to a matching database entry in the borrowers table
        $borrower = Borrower::where('email', $user->email)->first();

        $myContributions = [];
        $myActiveLoans = [];
        
        if ($borrower) {
            $myContributions = Contribution::where('borrower_id', $borrower->id)->orderBy('period', 'desc')->take(5)->get();
            $myActiveLoans = Loan::where('borrower_id', $borrower->id)->whereIn('loan_status', ['disbursed', 'overdue'])->get();
        }

        return view('dashboards.member', compact('user', 'currency', 'myContributions', 'myActiveLoans', 'borrower'));
    }*/

    /*
     * 👤 5. REGULAR PASSIVE MEMBER PROFILE CONSOLE ROUTINE (FIXED MATHEMETICAL SUMS)
     *
    protected function renderMemberDashboard($user, $currency)
    {
        // Try linking user session email profile to a matching database borrower
        $borrower = \App\Models\Borrower::where('email', $user->email)->first();

        $myContributions = collect();
        $myActiveLoans = collect();
        $totalContributionsSum = 0.00;
        
        if ($borrower) {
            // 1. Fetch recent transactions for table view (keep registration visible as a record item)
            $myContributions = \App\Models\Contribution::where('borrower_id', $borrower->id)
                ->orderBy('period', 'desc')
                ->take(5)
                ->get();

            // 2. STICT EXCLUSION: Calculate summary cards by explicitly skipping registration fees
            $totalContributionsSum = \App\Models\Contribution::where('borrower_id', $borrower->id)
                ->where('status', 'paid')
                ->where(function($query) {
                    $query->where('type', '!=', 'registration_fee')
                          ->where('type', '!=', 'registration')
                          ->where('type', '!=', 'Registration Fee')
                          ->orWhereNull('type');
                })
                ->sum('amount');

            // 3. Gather active lending exposure parameters
            $myActiveLoans = \App\Models\Loan::where('borrower_id', $borrower->id)
                ->whereIn('loan_status', ['disbursed', 'overdue'])
                ->get();
        }

        return view('dashboards.member', compact(
            'user', 'currency', 'myContributions', 'myActiveLoans', 'borrower', 'totalContributionsSum'
        ));
    }*/

    /**
     * 👤 5. REGULAR PASSIVE MEMBER PROFILE CONSOLE ROUTINE (FULLY LOADED ENGAGEMENT DESK)
     */
    protected function renderMemberDashboard($user, $currency)
    {
        $borrower = \App\Models\Borrower::where('email', $user->email)->first();

        $myContributions = collect();
        $myActiveLoans = collect();
        $totalContributionsSum = 0.00;
        $totalSharesVolume = 0.00;
        $totalWelfareVolume = 0.00;
        $maxBorrowingLimit = 0.00;
        $creditScoreRating = 70; // Baseline initial credit ranking score default

        if ($borrower) {
            $myContributions = \App\Models\Contribution::where('borrower_id', $borrower->id)
                ->orderBy('period', 'desc')->take(5)->get();

            // Compute split pools volume parameters
            $totalSharesVolume = (float)\App\Models\Contribution::where('borrower_id', $borrower->id)->where('status', 'paid')->sum('shares_amount');
            $totalWelfareVolume = (float)\App\Models\Contribution::where('borrower_id', $borrower->id)->where('status', 'paid')->sum('insurance_amount');
            $totalContributionsSum = $totalSharesVolume + $totalWelfareVolume;

            // Fetch dynamic group rule variables (3x multiplier cap logic rules)
            $activeRule = \App\Models\SystemRule::where('active', true)->orderBy('effective_from', 'desc')->first();
            $multiplier = $activeRule ? (int)($activeRule->loan_multiplier ?? 3) : 3;
            $maxBorrowingLimit = $totalSharesVolume * $multiplier;

            // Gather active loan exposures
            $myActiveLoans = \App\Models\Loan::where('borrower_id', $borrower->id)
                ->whereIn('loan_status', ['disbursed', 'overdue'])->get();
                
            // Simulated credit metrics lookups integration logic matching settings rules
            $hasDefaulterHistory = \App\Models\Loan::where('borrower_id', $borrower->id)->where('loan_status', 'overdue')->exists();
            if ($hasDefaulterHistory) { $creditScoreRating -= 20; }
            if ($totalSharesVolume > 20000) { $creditScoreRating += 15; }
            $creditScoreRating = min(100, max(0, $creditScoreRating));
        }

        return view('dashboards.member', compact(
            'user', 'currency', 'myContributions', 'myActiveLoans', 'borrower', 
            'totalContributionsSum', 'totalSharesVolume', 'totalWelfareVolume', 
            'maxBorrowingLimit', 'creditScoreRating'
        ));
    }


    /**
     * 🟢 SHOW LOAN APPLICATION FORM
     */
    /*public function showLoanApplicationForm()
    {
        $currency = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';
        return view('dashboards.portal.apply_loan', compact('currency'));
    }*/

    public function showLoanApplicationForm()
    {
        $currency = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';
        $activePolicy = \App\Models\SystemRule::where('active', true)->orderByDesc('effective_from')->first();
        $defaultTermMonths = $activePolicy ? (int) ($activePolicy->max_repayment_months ?? 1) : 1;
        $defaultInterestRate = $activePolicy ? (float) ($activePolicy->interest_rate ?? 8.0) : 8.0;

        return view('dashboards.portal.apply_loan', compact('currency', 'defaultTermMonths', 'defaultInterestRate'));
    }

    /**
     * 🔵 SUBMIT LOAN APPLICATION FORM TO THE QUEUE (CORRECTED METADATA RECONCILIATION)
     */
    /*public function submitLoanApplication(\Illuminate\Http\Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:500',
            'duration_months' => 'required|integer|min:1|max:12',
            'purpose' => 'required|string|max:255',
        ]);

        $borrower = \App\Models\Borrower::where('email', auth()->user()->email)->first();
        if (!$borrower) {
            return redirect()->route('dashboard')->with('error', 'Sync Error: Profile unlinked.');
        }

        // Insert directly into your active loans layout registry table as a pending request
        \App\Models\Loan::create([
            'borrower_id'        => $borrower->id,
            'amount'             => $request->amount,
            //'balance'            => $request->requested_amount, // Initial liability balance matches principal
            'interest_rate'      => 8.00,             // Pulls system rules baseline parameter defaults
            'application_status' => 'pending',
            'loan_status'        => 'not_disbursed',
            //'purpose_memo'       => $request->purpose,
            
            // 🟢 FIXED: Added the required constraint field parameter properties data
            'loan_date'          => now()->toDateString(), 
        ]);

        return redirect()->route('dashboard')->with('success', '🚀 Loan application submitted successfully! It is now awaiting vetting by the credit committee.');
    }*/

    public function submitLoanApplication(\Illuminate\Http\Request $request)
    {
        $activePolicy = \App\Models\SystemRule::where('active', true)->orderByDesc('effective_from')->first();
        $maxMonths = $activePolicy ? (int) ($activePolicy->max_repayment_months ?? 1) : 1;
        $interestRate = $activePolicy ? (float) ($activePolicy->interest_rate ?? 8.0) : 8.0;

        $request->validate([
            'amount'          => 'required|numeric|min:500',
            'duration_months' => 'required|integer|min:1|max:' . $maxMonths,
            'purpose'         => 'required|string|max:255',
        ]);

        $borrower = \App\Models\Borrower::where('email', auth()->user()->email)->first();
        if (!$borrower) {
            return redirect()->route('dashboard')->with('error', 'Sync Error: Profile unlinked.');
        }

        $principal = (float) $request->amount;
        $durationMonths = (int) $request->duration_months;
        $interestAmount = round(($principal * $interestRate) / 100, 2);
        $netDisbursed = round($principal - $interestAmount, 2);
        $totalPayable = $principal;
        $loanDate = now();

        \App\Models\Loan::create([
            'borrower_id'          => $borrower->id,
            'requested_amount'     => $principal,
            'approved_amount'      => $principal,
            'net_disbursed_amount' => $netDisbursed,
            'amount'               => $principal,
            'principal_amount'     => $principal,
            'interest_rate'        => $interestRate,
            'interest_amount'      => $interestAmount,
            'duration_months'      => $durationMonths,
            'loan_date'            => $loanDate->toDateString(),
            'due_date'             => $loanDate->copy()->addMonths($durationMonths)->toDateString(),
            'total_payable'        => $totalPayable,
            'monthly_installment'  => round($totalPayable / $durationMonths, 2),
            'balance'              => $totalPayable,
            'application_status'   => 'pending',
            'loan_status'          => 'not_disbursed',
        ]);

        return redirect()->route('dashboard')->with('success', '🚀 Loan application submitted successfully! Net disbursable amount after ' . $interestRate . '% upfront interest: ' . ($currency ?? 'KES') . ' ' . number_format($netDisbursed, 2) . '.');
    }


    /**
     * 🟢 SHOW WELFARE CLAIM FORM
     */
    public function showWelfareRequestForm()
    {
        $currency = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';
        return view('dashboards.portal.request_welfare', compact('currency'));
    }

    /**
     * 🔵 SUBMIT WELFARE CLAIM REQUEST TO SECRETARIAT QUEUE (RECONCILED ALIGNMENT)
     */
    public function submitWelfareRequest(\Illuminate\Http\Request $request)
    {
        $request->validate([
            'amount'   => 'required|numeric|min:100',
            'claim_type' => 'required|string',
            'notes'    => 'required|string|max:500',
        ]);

        $borrower = \App\Models\Borrower::where('email', auth()->user()->email)->first();
        if (!$borrower) {
            return redirect()->route('dashboard')->with('error', 'Sync Error: Profile unlinked.');
        }

        // Insert into your active welfare_claims table layout registry
        \App\Models\WelfareClaim::create([
            // 🟢 FIXED: Swapped out borrower_id mapping to resolve the database NOT NULL constraint error
            'member_id'   => $borrower->id, 
            'borrower_id' => $borrower->id, // Keeps both populated as a fallback match step
            'amount_requested'      => $request->amount,
            'claim_type' => $request->claim_type,
            'status'      => 'pending',
            'description' => '[' . strtoupper($request->description) . '] ' . $request->notes,
        ]);

        return redirect()->route('dashboard')->with('success', '📅 Welfare claim file logged! The Secretariat has received it for documentation checks.');
    }


    /*
     * 🖨️ ON-DEMAND PERSONAL PASSBOOK STATEMENT GENERATION
     *
    public function downloadPersonalPassbook()
    {
        $user = auth()->user();
        $borrower = \App\Models\Borrower::where('email', $user->email)->first();
        if (!$borrower) { abort(403, 'Passbook allocation unlinked.'); }

        $currency = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';
        $contributions = \App\Models\Contribution::where('borrower_id', $borrower->id)->orderBy('period', 'desc')->get();

        // Outputs a print-ready canvas stream for clear record saving
        return view('financials.print_ledger', [
            'currency' => $currency,
            'brandingTitle' => strtoupper($user->name) . ' - PERSONAL SAVINGS PASSBOOK',
            'totalSharesPool' => \App\Models\Contribution::where('borrower_id', $borrower->id)->where('status', 'paid')->sum('shares_amount'),
            'totalInsurancePool' => \App\Models\Contribution::where('borrower_id', $borrower->id)->where('status', 'paid')->sum('insurance_amount'),
            'totalCombinedValue' => \App\Models\Contribution::where('borrower_id', $borrower->id)->where('status', 'paid')->sum('amount'),
            'contributions' => $contributions
        ]);
    }*/

        /**
     * 🖨️ ON-DEMAND PERSONAL PASSBOOK STATEMENT GENERATION (FULL ENRICHED ARCHITECTURE)
     */
    public function downloadPersonalPassbook()
    {
        $user = auth()->user();
        $borrower = \App\Models\Borrower::where('email', $user->email)->first();
        if (!$borrower) { 
            abort(403, 'Passbook allocation unlinked.'); 
        }

        $currency = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';
        
        // 1. Core Inflows: Fetch full contributions sequence logs stack
        $contributions = \App\Models\Contribution::where('borrower_id', $borrower->id)
            ->orderBy('period', 'desc')
            ->get();

        // 2. Credit Exposure: Fetch all dynamic loan applications historical roster rows
        $loans = \App\Models\Loan::where('borrower_id', $borrower->id)
            ->orderBy('loan_date', 'desc')
            ->get();

        // 3. Debt Servicing: Fetch repayment transactions cleared under this member
        $loanIds = $loans->pluck('id')->toArray();
        $repayments = \App\Models\Repayment::whereIn('loan_id', $loanIds)
            ->orderBy('payment_date', 'desc')
            ->get();

        // 4. Social Safety Outflows: Fetch welfare claims logged by member id or member_id table keys
        $welfareClaims = \App\Models\WelfareClaim::where('member_id', $borrower->id)
            ->orWhere('borrower_id', $borrower->id)
            ->orderBy('created_at', 'desc')
            ->get();

        // Compute summary pool asset total values fields parameters metrics
        $totalSharesPool = \App\Models\Contribution::where('borrower_id', $borrower->id)->where('status', 'paid')->sum('shares_amount');
        $totalInsurancePool = \App\Models\Contribution::where('borrower_id', $borrower->id)->where('status', 'paid')->sum('insurance_amount');
        $totalCombinedValue = \App\Models\Contribution::where('borrower_id', $borrower->id)->where('status', 'paid')->sum('amount');

        return view('financials.print_ledger', [
            'currency' => $currency,
            'brandingTitle' => strtoupper($user->name) . ' - PERSONAL SAVINGS PASSBOOK',
            'totalSharesPool' => $totalSharesPool,
            'totalInsurancePool' => $totalInsurancePool,
            'totalCombinedValue' => $totalCombinedValue,
            'contributions' => $contributions,
            
            // 🟢 Injected extra portfolios matching your reporting requirements specifications
            'loans' => $loans,
            'repayments' => $repayments,
            'welfareClaims' => $welfareClaims,
        ]);
    }

}
