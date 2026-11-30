<?php

namespace App\Http\Controllers;

use App\Models\Contribution;
use App\Models\Borrower;
use Illuminate\Http\Request;

use App\Services\ContributionEngineService;
use App\Models\ContributionSchedule;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

use App\Exports\ContributionsExport;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ContributionsStyledExport;
use Barryvdh\DomPDF\Facade\Pdf;

use App\Models\InsuranceLedger;

use App\Services\SettingService;

use App\Services\RuleService;

use App\Models\ShareLedger;   

use App\Models\AuditLog;

use App\Models\WelfareClaim;


class ContributionController extends Controller
{
    public function index(
        Request $request,
        ContributionEngineService $engine
    ) {
        $search = $request->search;
        $currentMonth = now()->format('Y-m');

        // 1. Preserve your critical background schedule & arithmetic engines completely
        $engine->generateMonthlySchedules();
        $engine->processArrears();

        /*
        |--------------------------------------------------------------------------
        | CONTRIBUTIONS DATA SHEET
        |--------------------------------------------------------------------------
        */
        $contributions = Contribution::with('borrower')
            ->when($search, function ($query) use ($search) {
                $query->whereHas('borrower', function ($q) use ($search) {
                    $q->where('firstname', 'like', "%{$search}%")
                    ->orWhere('lastname', 'like', "%{$search}%");
                });
            })
            //->latest()
            ->orderBy('period', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(10);

        /*
        |--------------------------------------------------------------------------
        | RECONCILED DYNAMIC MONTHLY BALANCES & EXPECTED VALUES
        |--------------------------------------------------------------------------
        */
        $monthlyContributions = Contribution::where('period', $currentMonth);
        $monthlyTotal = $monthlyContributions->sum('amount');
        $actualCollections = $monthlyTotal;

        // KPI 2: Sum actual expected values from schedules instead of doing a blind multiplier count
        $expectedCollections = \App\Models\ContributionSchedule::where('period', $currentMonth)
            ->sum('expected_amount');

    /*
    |--------------------------------------------------------------------------
    | RECONCILED MEMBER COMPLIANCE COUNT (PAID VS PENDING TICKET CHIPS)
    |--------------------------------------------------------------------------
    */
    // 🔥 FIXED KPI 3: Count members who are 100% cleared ('paid') for this accounting month
    $paidCount = \App\Models\ContributionSchedule::where('period', $currentMonth)
        ->where('status', 'paid')
        ->count();

    // 🔥 FIXED KPI 4: Count members with outstanding obligations remaining ('pending', 'partial', 'overdue')
    $pendingCount = \App\Models\ContributionSchedule::where('period', $currentMonth)
        ->whereIn('status', ['pending', 'partial', 'overdue'])
        ->count();

    // 🔥 FIXED KPI 5: Collection Rate compares collected funds against actual expectations
    $collectionRate = $expectedCollections > 0
        ? ($actualCollections / $expectedCollections) * 100
        : 0;

    $totalArrearsAmount = ContributionSchedule::sum('balance');

    /*
    |--------------------------------------------------------------------------
    | 🔥 NEW: CUMULATIVE ACCUMULATED POOLS HISTORY REGISTRY
    |--------------------------------------------------------------------------
    */
    // KPI 6: Absolute total of all shares ever saved across the history of the Chama
    $totalCumulativeShares = ShareLedger::sum('credit');

    // KPI 7: Absolute total of all insurance pools ever collected
    $totalCumulativeInsurance = InsuranceLedger::sum('credit');

    // KPI 8: Global cumulative net total of all completed transaction values ever logged
    //$totalCumulativeFunds = Contribution::sum('amount');
    $totalCumulativeFunds = $totalCumulativeShares + $totalCumulativeInsurance;

    /*
    |--------------------------------------------------------------------------
    | MEMBER SPLIT PANELS (Preserves original unique ID tracking for views)
    |--------------------------------------------------------------------------
    */
    $paidMemberIds = $monthlyContributions->pluck('borrower_id')->unique();

    $paidMembers = Borrower::whereIn('id', $paidMemberIds)
        ->orderBy('firstname')
        ->get();

    $pendingMembers = Borrower::whereNotIn('id', $paidMemberIds)
        ->orderBy('firstname')
        ->get();

    /*
    |--------------------------------------------------------------------------
    | DATASETS & CHARTS (Preserved exactly as your frontend expects)
    |--------------------------------------------------------------------------
    */
    $borrowers = Borrower::orderBy('firstname')->get();

    $topContributors = Contribution::with('borrower')
        ->selectRaw('borrower_id, SUM(amount) as total')
        ->groupBy('borrower_id')
        ->orderByDesc('total')
        ->take(5)
        ->get();

    $monthlyTrend = Contribution::selectRaw("period, SUM(amount) as total")
        ->groupBy('period')
        ->orderBy('period')
        ->take(12)
        ->get();

    $chartLabels = $monthlyTrend->pluck('period');
    $chartData = $monthlyTrend->pluck('total');

    $monthlyAnalytics = Contribution::selectRaw('period, SUM(amount) as total')
        ->groupBy('period')
        ->orderBy('period')
        ->get();
    
    // 🚀 FORCE ALIGNMENT: Save the exact name the template wants
    $totalContributions = $totalCumulativeFunds;


    // Compact includes all 8 accurate metrics passed down to drive your index grid layout view
    return view('contributions.index', compact(
        'contributions',
        'borrowers',
        'monthlyTotal',
        'paidCount',
        'pendingCount',
        'paidMembers',
        'pendingMembers',
        'expectedCollections',
        'actualCollections',
        'collectionRate',
        'totalArrearsAmount',
        'topContributors',
        'chartLabels',
        'chartData',
        'monthlyAnalytics',
        'totalCumulativeShares',     // NEW
        'totalCumulativeInsurance',  // NEW
        'totalCumulativeFunds',       // NEW
        'totalContributions'
    ));
}


    /*
    |--------------------------------------------------------------------------
    | STORE
    |--------------------------------------------------------------------------
    */
    
    public function store(
        Request $request,
        ContributionEngineService $engine,
        SettingService $settings
    ) {
        $data = $request->validate([
            'borrower_id' => 'required|exists:borrowers,id',
            'amount' => 'required|numeric|min:1',
            'contribution_date' => ['required', 'date', 'before_or_equal:today'],
            'type' => 'required',
            'notes' => 'nullable',
            'clear_historical' => 'nullable|boolean', // 🚀 NEW FIELD
        ]);

        $borrower = Borrower::findOrFail($data['borrower_id']);

        $rule = RuleService::ruleForContributionDate($data['contribution_date']);

        if (!$rule) {
            return back()->withErrors([
                'contribution_date' => 'No contribution rule found for this date.'
            ]);
        }

        $data['period'] = Carbon::parse($data['contribution_date'])->format('Y-m');
        $data['status'] = 'paid';
        $data['chama_id'] = $borrower->chama_id;

        /*
        |--------------------------------------------------------------------------
        | GUARDRAIL: RESTRICT REGISTRATION FEE TO A SINGLE LIFETIME POSTING
        |--------------------------------------------------------------------------
        */
        if ($request->type === 'registration') {
            // Check if this specific member already has a cleared registration record row in your database table
            $alreadyRegistered = \App\Models\Contribution::where('borrower_id', $request->borrower_id)
                ->where('type', 'registration')
                ->exists();

            if ($alreadyRegistered) {
                // Fetch member details to create a friendly personalized error chip banner
                $member = \App\Models\Borrower::find($request->borrower_id);
                $memberName = $member ? ($member->firstname . ' ' . $member->lastname) : 'This member';

                return redirect()->back()
                    ->withInput()
                    ->with('error', "⚠️ Operation Blocked: {$memberName} has already paid their lifetime enrolment registration fee. Duplicate postings are strictly prohibited.");
            }
        }


        // Extract flag state safely before stripping it out for Contribution::create
        $clearHistorical = $request->boolean('clear_historical', false);
        unset($data['clear_historical']); 

        $isMonthly = ($data['type'] === 'monthly');

        if ($isMonthly) {
            $totalRule = $rule->monthly_contribution;
            if ($totalRule <= 0) {
                throw new \Exception('Invalid contribution rule.');
            }

            $data['shares_amount'] = round($data['amount'] * ($rule->shares_allocation / $totalRule), 2);
            $data['insurance_amount'] = round($data['amount'] * ($rule->insurance_allocation / $totalRule), 2);
        } else {
            $data['shares_amount'] = 0;
            $data['insurance_amount'] = 0;
        }

        DB::transaction(function () use (
            &$contribution,
            $data,
            $rule,
            $borrower,
            $engine,
            $settings,
            $isMonthly,
            $clearHistorical
        ) {
            // 1. Create the master receipt history entry log
            $contribution = Contribution::create([
                ...$data,
                'rule_id' => $rule->id,
                'receipt_no' => $settings->generateReceiptNumber(),
            ]);

            if ($isMonthly) {
                // 2. Resolve the targeted chronological schedule first
                $schedule = \App\Models\ContributionSchedule::firstOrCreate(
                    ['borrower_id' => $borrower->id, 'period' => $data['period']],
                    [
                        'chama_id' => $borrower->chama_id,
                        'rule_id' => $rule->id,
                        'expected_amount' => $rule->monthly_contribution,
                        'paid_amount' => 0,
                        'balance' => $rule->monthly_contribution,
                        'penalty' => 0,
                        'due_date' => \Carbon\Carbon::parse($data['period'] . '-01')->endOfMonth(),
                        'status' => 'pending',
                    ]
                );

                // 3. 🚀 UPDATE: Pass the $contribution instance as the 5th parameter here!
                $engine->applyContribution(
                    $borrower->id,
                    $data['amount'],
                    $data['period'],
                    $clearHistorical,
                    $contribution // <-- This allows the engine to post dynamic logs per month
                );

                // 🧹 NOTE: Step 4 and the old $engine->post... calls have been removed!
                // The engine now writes individual, split rows into the ledger tables on its own.
            }
        });

            // ... your existing code above that validates inputs and saves the record ...
    // (Let's assume your saved row variable is named $contribution)
    
    // 🔥 AUDIT TRAIL ENTRY: Dynamic Contribution Logged
    \App\Models\AuditLog::create([
        'user_id'     => \Auth::id() ?? 1, // Falls back to standard admin account ID if needed
        'action'      => 'contribution_logged',
        'entity_type' => 'App\Models\Contribution', 
        'entity_id'   => $contribution->id,
        'description' => "Recorded a KES " . number_format($contribution->amount, 2) . " [" . strtoupper($contribution->type ?? 'Deposit') . "] contribution payment into ledger pools for member: " . ($contribution->borrower ? $contribution->borrower->firstname . ' ' . $contribution->borrower->lastname : 'Chama Member'),
        'ip_address'  => request()->ip(),
    ]);

    return redirect()->back()->with('success', 'Contribution transaction has been securely logged and audited.');


        //return back()->with('success', 'Contribution recorded successfully');

    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE
    |--------------------------------------------------------------------------
    */

    public function update(Request $request, Contribution $contribution)
    {
        $data = $request->validate([
            'amount' => 'required|numeric|min:1',
            //'contribution_date' => 'required|date',
            'contribution_date' => ['required', 'date', 'before_or_equal:today'],
            'status' => 'required',
            'type' => 'required',
            'notes' => 'nullable',
        ]);

        $data['period'] = date(
            'Y-m',
            strtotime($data['contribution_date'])
        );

        $contribution->update($data);

        // 🔥 AUTOMATED AUDIT TRAIL ENTRY: Track ledger adjustments to contribution postings
        \App\Models\AuditLog::create([
            'user_id'     => auth()->id(),
            'action'      => 'contribution_entry_altered',
            'entity_type' => 'App\Models\Contribution',
            'entity_id'   => $contribution->id,
            'description' => "Altered transaction terms, value amounts, or dates for contribution voucher record #{$contribution->id} belonging to member ID #{$contribution->borrower_id}. Adjusted Value: KES " . number_format($contribution->amount, 2),
            'ip_address'  => $request->ip()
        ]);

        return back()->with(
            'success',
            'Contribution updated successfully'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | RECEIPT
    |--------------------------------------------------------------------------
    *

    public function receipt(Contribution $contribution)
    {
        return view(
            'contributions.receipt',
            compact('contribution')
        );
    }*/

    /*public function receipt($id)
    {
        $contribution = Contribution::with(['borrower', 'rule'])->findOrFail($id);
        
        return view('contributions.receipt', compact('contribution'));
    }*/

        /**
     * Generate an audited receipt record view for a contribution transaction voucher.
     */
    public function receipt($id)
    {
        // 🚀 ENHANCED: Eager load relationships to match standard double-entry records
        $contribution = Contribution::with(['borrower', 'rule'])->findOrFail($id);
        
        // Fetch your configurations denomination currency base cleanly
        $currency = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';

        return view('contributions.receipt', compact('contribution', 'currency'));
    }


    
    /*
    |--------------------------------------------------------------------------
    | CONTRIBUTION SCHEDULE DASHBOARD
    |--------------------------------------------------------------------------
    */

    /*public function schedules()
    {
        $schedules = ContributionSchedule::with('borrower')
            ->latest()
            ->paginate(15);

    /*
    |--------------------------------------------------------------------------
    | KPI
    |--------------------------------------------------------------------------
    *

    $totalExpected = ContributionSchedule::sum('expected_amount');

    $totalPaid = ContributionSchedule::sum('paid_amount');

    $totalBalance = ContributionSchedule::sum('balance');

    $totalPenalties = ContributionSchedule::sum('penalty');

    return view(
        'contributions.schedules',
        compact(
            'schedules',
            'totalExpected',
            'totalPaid',
            'totalBalance',
            'totalPenalties'
        )
      );
    }*/

    /*
 * Display the filtered, sorted, and exportable Contribution Compliance Center.
 *
public function schedules(Request $request)
{
    $search = $request->input('search');
    $statusFilter = $request->input('status');

    // 1. Build the base query with relationships eager loaded to prevent system slowing down
    $query = \App\Models\ContributionSchedule::with('borrower');

    // 2. Apply text search query filters across name parameters
    if ($search) {
        $query->whereHas('borrower', function ($q) use ($search) {
            $q->where('firstname', 'like', "%{$search}%")
              ->orWhere('lastname', 'like', "%{$search}%");
        });
    }

    // 3. Apply explicit client-side compliance status dropdown filters
    if ($statusFilter && $statusFilter !== 'ALL') {
        $query->where('status', strtolower($statusFilter));
    }

    // 4. 🔥 FIXED: Order chronologically by target period starting with the LATEST, then paginate to exactly 10 rows
    $schedules = $query->orderBy('period', 'desc')
        ->orderBy('id', 'desc')
        ->paginate(10)
        ->withQueryString(); // Preserves filter parameters inside pagination page numbers

    /*
    |--------------------------------------------------------------------------
    | CALCULATE THE SUMMARY CARDS AGGREGATES BASED ON FILTER CONSTRAINTS
    |--------------------------------------------------------------------------
    *
    $totalExpected  = \App\Models\ContributionSchedule::sum('expected_amount');
    $totalPaid      = \App\Models\ContributionSchedule::sum('paid_amount');
    $totalBalance   = \App\Models\ContributionSchedule::sum('balance');
    $totalPenalties = \App\Models\ContributionSchedule::sum('penalty');

    return view('contributions.schedules', compact(
        'schedules',
        'totalExpected',
        'totalPaid',
        'totalBalance',
        'totalPenalties'
    ));
}*/


    /*
     * Display the filtered, sorted, and exportable Contribution Compliance Center.
     * Balanced to handle active calendar month constraints automatically.
     *
    public function schedules(Request $request)
    {
        // 1. CAPTURE ACTIVE FILTERS AND RUN FALLBACK PERIOD TO CURRENT MONTH
        $search = $request->input('search');
        $statusFilter = $request->input('status'); // paid, pending
        
        // Lock the operational context strictly to the current year-month (e.g., "2026-06")
        $currentMonthPeriod = date('Y-m');

        // Look for an incoming custom period parameter from the form layout selector
        // If left completely blank, the system safely falls back to the current active month automatically!
        $targetPeriod = $request->input('period', date('Y-m'));

        // 2. CONSTRUCT BASE QUERY STRINGS WITH EAGER LOADED RELATIONSHIPS
        $query = \App\Models\ContributionSchedule::with('borrower')
            ->where('period', $currentMonthPeriod);

        // 3. APPLY INLINE TEXT SEARCH FILTERS ACROSS MEMBERS NAMES
        if ($search) {
            $query->whereHas('borrower', function ($q) use ($search) {
                $q->where('firstname', 'like', "%{$search}%")
                  ->orWhere('lastname', 'like', "%{$search}%");
            });
        }

        // 4. 🚀 FIXED STATUS FILTER: Maps dashboard click parameters perfectly
        if ($statusFilter && $statusFilter !== 'ALL') {
            if ($statusFilter === 'pending') {
                // Captures both completely unpaid (pending) and partial deficits for this month
                $query->whereIn('status', ['pending', 'partial']);
            } else {
                $query->where('status', strtolower($statusFilter));
            }
        }

        // 5. CHRONOLOGICAL MATRIX PAGINATION DISK LOADING
        $schedules = $query->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString(); // Keeps parameters locked inside page numbers links

        /*
        |--------------------------------------------------------------------------
        | 📊 FIX: CALCULATE COMPLIANCE METRICS SECURED TO THE CURRENT MONTH ONLY
        |--------------------------------------------------------------------------
        | Binds data calculations directly to the active calendar month period.
        |--------------------------------------------------------------------------
        */
        //$totalExpected  = \App\Models\ContributionSchedule::where('period', $currentMonthPeriod)->sum('expected_amount');
        //$totalPaid      = \App\Models\ContributionSchedule::where('period', $currentMonthPeriod)->sum('paid_amount');
        //$totalBalance   = \App\Models\ContributionSchedule::where('period', $currentMonthPeriod)->sum('balance');
        //$totalPenalties = \App\Models\ContributionSchedule::where('period', $currentMonthPeriod)->sum('penalty');

        /* METRICS RE-CALCULATION: Forces the top summary aggregates cards to update 
        // dynamically based on the exact historical month you are querying!
        $totalExpected  = \App\Models\ContributionSchedule::where('period', $targetPeriod)->sum('expected_amount');
        $totalPaid      = \App\Models\ContributionSchedule::where('period', $targetPeriod)->sum('paid_amount');
        $totalBalance   = \App\Models\ContributionSchedule::where('period', $targetPeriod)->sum('balance');
        $totalPenalties = \App\Models\ContributionSchedule::where('period', $targetPeriod)->sum('penalty');

        // Fetch all operational historical periods available in your database to populate your view select list dropdown menu
        $availablePeriods = \App\Models\ContributionSchedule::select('period')
            ->distinct()
            ->orderBy('period', 'desc')
            ->pluck('period');

        return view('contributions.schedules', compact(
            'schedules',
            'totalExpected',
            'totalPaid',
            'totalBalance',
            'totalPenalties',
            'currentMonthPeriod',
            'targetPeriod',
            'availablePeriods'
        ));
    }*/

        /**
     * Display the filtered, sorted, and exportable Contribution Compliance Center.
     * Balanced to handle active calendar month and past history constraints flawlessly.
     */
    public function schedules(Request $request)
    {
        // 1. CAPTURE INPUT SEARCH FILTERS, CATEGORY TOGGLES, AND CALENDAR MONTH TARGETS
        $search = $request->input('search');
        $statusFilter = $request->input('status'); // paid, pending, partial, overdue
        
        // 🚀 THE FIX: Use incoming period choice; safely fallback to current month if unselected
        $targetPeriod = $request->input('period', date('Y-m'));
        $currentMonthPeriod = date('Y-m');

        // 2. CONSTRUCT EXPLICIT DATA SOURCE QUERY LINKED TO TARGET TIMELINE
        $query = \App\Models\ContributionSchedule::with('borrower')
            ->where('period', $targetPeriod); // 🚀 FIXED: Dynamic binding opens historical tracking

        // 3. APPLY INLINE TEXT SEARCH OVER MEMBER PROFILES
        if ($search) {
            $query->whereHas('borrower', function ($q) use ($search) {
                $q->where('firstname', 'like', "%{$search}%")
                  ->orWhere('lastname', 'like', "%{$search}%");
            });
        }

        // 4. MULTI-STATE COMPLIANCE STATUS FILTER STRINGS
        if ($statusFilter && $statusFilter !== 'ALL') {
            $normalizedStatus = strtolower($statusFilter);
            
            if ($normalizedStatus === 'pending') {
                // Dashboard Card Link: Captures both completely unpaid and partial deficits
                $query->whereIn('status', ['pending', 'partial']);
            } else {
                $query->where('status', $normalizedStatus);
            }
        }

        // 5. CHRONOLOGICAL DATA SHEET DISK LOADING WITH PARAMETER RETENTION
        $schedules = $query->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString(); // Preserves period choice inside page numbers links

        /*
        |--------------------------------------------------------------------------
        | 📊 DYNAMIC SUMMARY MATRIX VALUATIONS SYNC
        |--------------------------------------------------------------------------
        | Forces your top summary aggregate cards to recalculate dynamically 
        | based on the exact historical month you are currently viewing.
        |--------------------------------------------------------------------------
        */
        $totalExpected  = \App\Models\ContributionSchedule::where('period', $targetPeriod)->sum('expected_amount');
        $totalPaid      = \App\Models\ContributionSchedule::where('period', $targetPeriod)->sum('paid_amount');
        $totalBalance   = \App\Models\ContributionSchedule::where('period', $targetPeriod)->sum('balance');
        $totalPenalties = \App\Models\ContributionSchedule::where('period', $targetPeriod)->sum('penalty');

        // Fetch all operational historical periods inside your database to populate the view dropdown list options
        $availablePeriods = \App\Models\ContributionSchedule::select('period')
            ->distinct()
            ->orderBy('period', 'desc')
            ->pluck('period');

        return view('contributions.schedules', compact(
            'schedules',
            'totalExpected',
            'totalPaid',
            'totalBalance',
            'totalPenalties',
            'currentMonthPeriod',
            'targetPeriod',
            'availablePeriods'
        ));
    }




    public function arrearsDashboard()
    {
        $today = Carbon::today();

        $arrears = ContributionSchedule::with('borrower')
            ->where('status', 'overdue')
            ->orWhere(function ($q) use ($today) {
                $q->where('due_date', '<', $today)
                ->where('status', '!=', 'paid');
            })
            ->get();

        $totalOverdueMembers = $arrears
            ->pluck('borrower_id')
            ->unique()
            ->count();

        $totalArrears = $arrears->sum('balance');

        $totalPenalties = $arrears->sum('penalty');

        $partialPayments = $arrears
            ->where('status', 'partial')
            ->count();

        return view('contributions.arrears', compact(
            'arrears',
            'totalOverdueMembers',
            'totalArrears',
            'totalPenalties',
            'partialPayments'
        ));
    }


    /*public function ledger(Request $request)
    {
        $query = Contribution::with('borrower');

        /*
        |--------------------------------------------------------------------------
        | FILTERS
        |--------------------------------------------------------------------------
        *

        if ($request->member) {

            $query->where('borrower_id', $request->member);
        }

        if ($request->status) {

            $query->where('status', $request->status);
        }

        if ($request->type) {

            $query->where('type', $request->type);
        }

        if ($request->month) {

            $query->where('period', $request->month);
        }

        if ($request->from && $request->to) {

            $query->whereBetween(
                'contribution_date',
                [$request->from, $request->to]
            );
        }

        $contributions = $query
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $borrowers = Borrower::orderBy('firstname')->get();

        return view(
            'contributions.ledger',
            compact('contributions', 'borrowers')
        );
    }*/

    public function ledger(Request $request)
{
    $query = Contribution::with('borrower');

    /*
    |--------------------------------------------------------------------------
    | RECONCILED LEDGER FILTER CONSTRAINTS MATRIX
    |--------------------------------------------------------------------------
    */

    // 🔥 FIXED: Changed from $request->member to read your actual HTML form name 'borrower_id'
    if ($request->has('borrower_id') && $request->borrower_id != '') {
        $query->where('borrower_id', $request->borrower_id);
    }

    if ($request->status) {
        $query->where('status', $request->status);
    }

    if ($request->type) {
        $query->where('type', $request->type);
    }

    if ($request->month) {
        $query->where('period', $request->month);
    }

    // 🔥 FIXED: Made date ranges flexible so selecting just one boundary parameter functions cleanly
    if ($request->from) {
        $query->where('contribution_date', '>=', $request->from);
    }
    
    if ($request->to) {
        $query->where('contribution_date', '<=', $request->to);
    }

    // 🔥 FIXED: Sort chronologically by accounting period starting with the LATEST, then paginate to 10 rows
    $contributions = $query->orderBy('period', 'desc')
        ->orderBy('id', 'desc')
        ->paginate(10)
        ->withQueryString();

    $borrowers = Borrower::orderBy('firstname')->get();

    return view(
        'contributions.ledger',
        compact('contributions', 'borrowers')
    );
}



    public function exportExcel(Request $request)
    {
        return Excel::download(

            new ContributionsExport([

                'borrower_id' => $request->borrower_id,

                'status' => $request->status,

                'type' => $request->type,

                'month' => $request->month,

                'from' => $request->from,

                'to' => $request->to,

            ]),

            'contributions-report.xlsx'
        );
    }

    public function exportStyledExcel(Request $request)
    {
        $contributions = $this->filteredContributions($request)
            ->latest()
            ->get();


        // 🔥 AUTOMATED AUDIT TRAIL ENTRY: Track savings ledger data compilation prints
    \App\Models\AuditLog::create([
        'user_id'     => auth()->id(),
        'action'      => 'savings_report_pdf_downloaded',
        'entity_type' => 'App\Models\Contribution',
        'entity_id'   => 0,
        'description' => "Compiled financial reporting metrics and downloaded a copy of the Member Savings Contributions History Audit Report as a PDF document.",
        'ip_address'  => $request->ip()
    ]);

        return Excel::download(
            new ContributionsStyledExport($contributions),
            'styled-contributions.xlsx'
        );
    }


    public function exportPdf(Request $request)
    {
    $contributions = $this->filteredContributions($request)
        ->latest()
        ->get();

    $totalAmount = $contributions->sum('amount');

    $pdf = Pdf::loadView(
        'contributions.exports.pdf',
        compact(
            'contributions',
            'totalAmount'
        )
    );

    // 🔥 AUTOMATED AUDIT TRAIL ENTRY: Track savings ledger data compilation prints
    \App\Models\AuditLog::create([
        'user_id'     => auth()->id(),
        'action'      => 'savings_report_pdf_downloaded',
        'entity_type' => 'App\Models\Contribution',
        'entity_id'   => 0,
        'description' => "Compiled financial reporting metrics and downloaded a copy of the Member Savings Contributions History Audit Report as a PDF document.",
        'ip_address'  => $request->ip()
    ]);

    return $pdf->download(
        'contributions-report.pdf'
    );
    }


    private function filteredContributions($request)
    {
        return Contribution::with('borrower')

            ->when($request->member, function ($q) use ($request) {
                $q->whereHas('borrower', function ($b) use ($request) {
                    $b->whereRaw(
                        "firstname || ' ' || lastname LIKE ?",
                        ["%{$request->member}%"]
                    );
                });
            })

            ->when($request->status, function ($q) use ($request) {
                $q->where('status', $request->status);
            })

            ->when($request->type, function ($q) use ($request) {
                $q->where('type', $request->type);
            })

            ->when($request->month, function ($q) use ($request) {
                $q->where('period', $request->month);
            })

            ->when($request->from_date, function ($q) use ($request) {
                $q->whereDate(
                    'contribution_date',
                    '>=',
                    $request->from_date
                );
            })

            ->when($request->to_date, function ($q) use ($request) {
                $q->whereDate(
                    'contribution_date',
                    '<=',
                    $request->to_date
                );
            });
    }


    /*
    |--------------------------------------------------------------------------
    | MEMBER STATEMENT
    |--------------------------------------------------------------------------
    *

    public function memberStatement(Borrower $borrower)
    {
    $contributions = Contribution::where(
            'borrower_id',
            $borrower->id
        )
        ->latest()
        ->get();

    $totalAmount = $contributions->sum('amount');

    $pdf = Pdf::loadView(
        'contributions.exports.member-statement',
        compact(
            'borrower',
            'contributions',
            'totalAmount'
        )
    );

    // 🔥 AUTOMATED AUDIT TRAIL ENTRY: Track savings ledger data compilation prints
    \App\Models\AuditLog::create([
        'user_id'     => auth()->id(),
        'action'      => 'savings_report_pdf_downloaded',
        'entity_type' => 'App\Models\Contribution',
        'entity_id'   => 0,
        'description' => "Compiled financial reporting metrics and downloaded a copy of the Member Savings Contributions History Audit Report as a PDF document.",
        'ip_address'  => $request->ip()
    ]);

    return $pdf->stream(
        $borrower->full_name . '-statement.pdf'
    );
    }*/

    /*
    |--------------------------------------------------------------------------
    | MEMBER STATEMENT
    |--------------------------------------------------------------------------
    */

    public function memberStatement(Borrower $borrower)
    {
    $contributions = Contribution::where(
            'borrower_id',
            $borrower->id
        )
        ->latest()
        ->get();

    $totalAmount = $contributions->sum('amount');

    $pdf = Pdf::loadView(
        'contributions.exports.member-statement',
        compact(
            'borrower',
            'contributions',
            'totalAmount'
        )
    );

    // 🔥 AUTOMATED AUDIT TRAIL ENTRY: Fixed to prevent potential crash issues
    \App\Models\AuditLog::create([
        'user_id'     => auth()->id(),
        'action'      => 'savings_report_pdf_downloaded',
        'entity_type' => 'App\Models\Contribution',
        'entity_id'   => 0,
        'description' => "Compiled financial reporting metrics and loaded an on-screen preview of the Member Savings Contributions History Audit Statement Report.",
        'ip_address'  => request()->ip() // Fixed: Swapped $request->ip() with request()->ip()
    ]);

    /*return view(
        'contributions.reports.statement',
        compact(
            'contributions',
            'total'
        )
    );*/

    return $pdf->stream(
        $borrower->full_name . '-statement.pdf'
    );
    }



    /*
|--------------------------------------------------------------------------
| MEMBER STATEMENT
|--------------------------------------------------------------------------
*/

    public function memberStatements(Request $request)
{
    $query = Contribution::with('borrower');

    if ($request->borrower_id) {
        $query->where('borrower_id', $request->borrower_id);
    }

    if ($request->from && $request->to) {
        $query->whereBetween('contribution_date', [$request->from, $request->to]);
    }

    $contributions = $query->orderBy('contribution_date')->get();

    $total = $contributions->sum('amount');

    // 🔥 AUTOMATED AUDIT TRAIL ENTRY: Safe log execution inside its own container bounds
    \App\Models\AuditLog::create([
        'user_id'     => auth()->id(),
        'action'      => 'savings_report_pdf_downloaded',
        'entity_type' => 'App\Models\Contribution',
        'entity_id'   => 0,
        'description' => "Compiled financial reporting metrics and loaded an on-screen preview of the Member Savings Contributions History Audit Statement Report.",
        'ip_address'  => request()->ip()
    ]);

    return view(
        'contributions.reports.statement',
        compact('contributions', 'total')
    );
}



    /*
|--------------------------------------------------------------------------
| TREASURER REPORT
|--------------------------------------------------------------------------
*/

    public function treasurerReport(Request $request)
    {
    $query = Contribution::with('borrower');

    if ($request->month) {

        $query->where(
            'period',
            $request->month
        );
    }

    $contributions = $query
        ->latest()
        ->get();

    $summary = [

        'total_amount' =>
            $contributions->sum('amount'),

        'paid_members' =>
            $contributions
                ->pluck('borrower_id')
                ->unique()
                ->count(),

        'transactions' =>
            $contributions->count(),
    ];

    // 🔥 AUTOMATED AUDIT TRAIL ENTRY: Track savings ledger data compilation prints
    \App\Models\AuditLog::create([
        'user_id'     => auth()->id(),
        'action'      => 'savings_report_pdf_downloaded',
        'entity_type' => 'App\Models\Contribution',
        'entity_id'   => 0,
        'description' => "Compiled financial reporting metrics and downloaded a copy of the Member Savings Contributions History Audit Report as a PDF document.",
        'ip_address'  => $request->ip()
    ]);

    return view(
        'contributions.reports.treasurer',
        compact(
            'contributions',
            'summary'
        )
    );
    }


    /*
    |--------------------------------------------------------------------------
    | AUDIT EXPORT
    |--------------------------------------------------------------------------
    */

    public function auditExport()
    {
        $contributions = Contribution::with('borrower')
            ->latest()
            ->get();

        // 🔥 AUTOMATED AUDIT TRAIL ENTRY: Track savings ledger data compilation prints
    \App\Models\AuditLog::create([
        'user_id'     => auth()->id(),
        'action'      => 'savings_report_pdf_downloaded',
        'entity_type' => 'App\Models\Contribution',
        'entity_id'   => 0,
        'description' => "Compiled financial reporting metrics and downloaded a copy of the Member Savings Contributions History Audit Report as a PDF document.",
        'ip_address'  => $request->ip()
    ]);

        return view(
            'contributions.reports.audit',
            compact('contributions')
        );
    }


    /*
    |--------------------------------------------------------------------------
    | ANALYTICS DASHBOARD
    |--------------------------------------------------------------------------
    */

    public function analytics()
    {
    /*
    |--------------------------------------------------------------------------
    | MONTHLY COLLECTIONS
    |--------------------------------------------------------------------------
    */

    $monthlyData = Contribution::selectRaw(
            'period, SUM(amount) as total'
        )
        ->groupBy('period')
        ->orderBy('period')
        ->get();

    /*
    |--------------------------------------------------------------------------
    | STATUS BREAKDOWN
    |--------------------------------------------------------------------------
    */

    $paidCount = Contribution::where(
        'status',
        'paid'
    )->count();

    $partialCount = Contribution::where(
        'status',
        'partial'
    )->count();

    $pendingCount = Contribution::where(
        'status',
        'pending'
    )->count();

    /*
    |--------------------------------------------------------------------------
    | TYPE BREAKDOWN
    |--------------------------------------------------------------------------
    */

    $monthlyType = Contribution::where(
        'type',
        'monthly'
    )->count();

    $registrationType = Contribution::where(
        'type',
        'registration'
    )->count();

    return view(
        'contributions.analytics',
        compact(
            'monthlyData',
            'paidCount',
            'partialCount',
            'pendingCount',
            'monthlyType',
            'registrationType'
        )
    );
    }


    /*
    |--------------------------------------------------------------------------
    | DELETE
    |--------------------------------------------------------------------------
    */

    public function destroy(Contribution $contribution)
    {
        $contribution->delete();


        // 🔥 AUTOMATED AUDIT TRAIL ENTRY: Track reversal deletion of savings ledger entry
    \App\Models\AuditLog::create([
        'user_id'     => auth()->id(),
        'action'      => 'contribution_entry_deleted',
        'entity_type' => 'App\Models\Contribution',
        'entity_id'   => $contribution->id,
        'description' => "Deleted capital deposit transaction entry voucher #{$contribution->id} matching an amount of KES " . number_format($contribution->amount, 2) . " previously logged for member ID #{$contribution->borrower_id}.",
        'ip_address'  => request()->ip()
    ]);


        return back()->with(
            'success',
            'Contribution deleted successfully'
        );
    }


    /**
 * REFACTORED: Stream a genuine, fast .PDF binary download of the compliance schedules.
 */
public function downloadSchedulesPdf(Request $request)
{
    $query = \App\Models\ContributionSchedule::with('borrower');

    if ($request->filled('search')) {
        $search = $request->search;
        $query->whereHas('borrower', function ($q) use ($search) {
            $q->where('firstname', 'like', "%{$search}%")
              ->orWhere('lastname', 'like', "%{$search}%");
        });
    }

    if ($request->filled('status') && $request->status !== 'ALL') {
        $query->where('status', strtolower($request->status));
    }

    $schedules = $query->orderBy('period', 'desc')->orderBy('id', 'desc')->get();

    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('contributions.exports.schedules_pdf', compact('schedules'))
        ->setPaper('a4', 'landscape');

    // 🔥 AUTOMATED AUDIT TRAIL ENTRY: Track savings ledger data compilation prints
    \App\Models\AuditLog::create([
        'user_id'     => auth()->id(),
        'action'      => 'savings_report_pdf_downloaded',
        'entity_type' => 'App\Models\Contribution',
        'entity_id'   => 0,
        'description' => "Compiled financial reporting metrics and downloaded a copy of the Member Savings Contributions History Audit Report as a PDF document.",
        'ip_address'  => $request->ip()
    ]);

    return $pdf->download('Chama_Contribution_Schedules_' . date('Y-m-d') . '.pdf');
}

/**
 * 🔥 NEW: Export Contribution Arrears into your configured Excel format.
 */
public function exportArrearsExcel(Request $request)
{
    $query = \App\Models\ContributionSchedule::with('borrower')->where('status', 'overdue');

    if ($request->filled('search')) {
        $search = $request->search;
        $query->whereHas('borrower', function ($q) use ($search) {
            $q->where('firstname', 'like', "%{$search}%")
              ->orWhere('lastname', 'like', "%{$search}%");
        });
    }

    $arrears = $query->orderBy('balance', 'desc')->get();

    // Read Configuration preferences
    $brandingTitle = \App\Models\Setting::where('key', 'statement_branding_title')->value('value') ?? 'CHAMA CONTRIBUTION ARREARS DIRECTORY';
    $currencyBase  = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';

    $csvRows = [];
    $csvRows[] = '"' . strtoupper($brandingTitle) . '"';
    $csvRows[] = '"Contribution Arrears Audit Log | Base Unit: ' . $currencyBase . '"';
    $csvRows[] = '';
    $csvRows[] = "Member Full Name,Expected Amount,Paid Amount,Outstanding Arrears Balance,Penalty Owed,Due Date Reference";

    foreach ($arrears as $item) {
        $csvRows[] = [
            '"' . ($item->borrower->full_name ?? 'Unknown Member') . '"',
            $item->expected_amount,
            $item->paid_amount,
            $item->balance,
            $item->penalty,
            '"' . $item->due_date . '"'
        ];
    }

    $csvContent = implode("\n", array_map(function($r) { return is_array($r) ? implode(",", $r) : $r; }, $csvRows));


    // 🔥 AUTOMATED AUDIT TRAIL ENTRY: Track savings ledger data compilation prints
    \App\Models\AuditLog::create([
        'user_id'     => auth()->id(),
        'action'      => 'savings_report_pdf_downloaded',
        'entity_type' => 'App\Models\Contribution',
        'entity_id'   => 0,
        'description' => "Compiled financial reporting metrics and downloaded a copy of the Member Savings Contributions History Audit Report as a PDF document.",
        'ip_address'  => $request->ip()
    ]);

    return response()->streamDownload(function () use ($csvContent) {
        echo $csvContent;
    }, 'Chama_Contribution_Arrears_' . date('Y-m-d') . '.csv', [
        'Content-Type' => 'text/csv',
        'Cache-Control' => 'max-age=0'
    ]);
}

/**
 * 🔥 NEW: Stream a fast, native .PDF binary download of your contribution arrears list.
 */
public function exportArrearsPdf(Request $request)
{
    $query = \App\Models\ContributionSchedule::with('borrower')->where('status', 'overdue');

    if ($request->filled('search')) {
        $search = $request->search;
        $query->whereHas('borrower', function ($q) use ($search) {
            $q->where('firstname', 'like', "%{$search}%")
              ->orWhere('lastname', 'like', "%{$search}%");
        });
    }

    $arrears = $query->orderBy('balance', 'desc')->get();
    
    $brandingTitle = \App\Models\Setting::where('key', 'statement_branding_title')->value('value') ?? 'CHAMA CONTRIBUTION ARREARS DIRECTORY';
    $currency  = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';

    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('contributions.exports.arrears_pdf', compact('arrears', 'brandingTitle', 'currency'))
        ->setPaper('a4', 'landscape');

    // 🔥 AUTOMATED AUDIT TRAIL ENTRY: Track savings ledger data compilation prints
    \App\Models\AuditLog::create([
        'user_id'     => auth()->id(),
        'action'      => 'savings_report_pdf_downloaded',
        'entity_type' => 'App\Models\Contribution',
        'entity_id'   => 0,
        'description' => "Compiled financial reporting metrics and downloaded a copy of the Member Savings Contributions History Audit Report as a PDF document.",
        'ip_address'  => $request->ip()
    ]);

    return $pdf->download('Chama_Contribution_Arrears_Report_' . date('Y-m-d') . '.pdf');
}



/*
 * Advanced Report: Display a 12-month timeline matrix of collections per member per year.
 *
public function yearlySummaryReport(Request $request)
{
    $selectedYear = $request->input('year', date('Y'));
    $search = $request->input('search');

    // 1. Fetch customized currency preferences from master configuration master keys
    $currencyBase = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';

    // 2. Fetch all members matching active search string parameters
    $borrowerQuery = \App\Models\Borrower::query();
    if ($search) {
        $borrowerQuery->where('firstname', 'like', "%{$search}%")
                      ->orWhere('lastname', 'like', "%{$search}%");
    }
    $members = $borrowerQuery->orderBy('firstname', 'asc')->get();

    $reportData = [];

    // 3. Loop through each member to aggregate periods and annual sums
    foreach ($members as $member) {
        // Fetch all contributions for this specific member inside the targeted year
        $contributions = \App\Models\Contribution::where('borrower_id', $member->id)
            ->where('period', 'like', "{$selectedYear}%")
            ->where('status', 'paid')
            ->orderBy('period', 'asc')
            ->get();

        if ($contributions->isEmpty() && $search === null) continue;

        $periodsBreakdown = [];
        $annualSharesTotal = 0;
        $annualInsuranceTotal = 0;
        $annualGrossTotal = 0;

        foreach ($contributions as $c) {
            $shares = (float)($c->shares_amount ?? 0);
            $insurance = (float)($c->insurance_amount ?? 0);
            $gross = (float)($c->amount ?? 0);

            $annualSharesTotal += $shares;
            $annualInsuranceTotal += $insurance;
            $annualGrossTotal += $gross;

            // Convert period string (e.g. "2026-01") to human readable format ("Jan 2026")
            $humanPeriod = \Carbon\Carbon::parse($c->period . '-01')->format('M Y');

            $periodsBreakdown[] = (object)[
                'period_name' => $humanPeriod,
                'shares'      => $shares,
                'insurance'   => $insurance,
                'gross'       => $gross
            ];
        }

        $reportData[] = (object)[
            'member_id'         => $member->id,
            'full_name'         => $member->firstname . ' ' . $member->lastname,
            'periods'           => $periodsBreakdown,
            'annual_shares'     => $annualSharesTotal,
            'annual_insurance'  => $annualInsuranceTotal,
            'annual_gross'      => $annualGrossTotal
        ];
    }

    // Generate years list array for selection filter dropdown box options
    $availableYears = range(date('Y'), date('Y') - 5);

    return view('contributions.yearly_summary', compact('reportData', 'selectedYear', 'availableYears', 'currencyBase'));
}*/


/*
 * Advanced Report: Display a lifetime timeline matrix per member grouping and subtotaling by year.
 *
public function yearlySummaryReport(Request $request)
{
    $search = $request->input('search');
    $currencyBase = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';

    // 1. Fetch all members matching active search string parameters
    $borrowerQuery = \App\Models\Borrower::query();
    if ($search) {
        $borrowerQuery->where('firstname', 'like', "%{$search}%")
                      ->orWhere('lastname', 'like', "%{$search}%");
    }
    $members = $borrowerQuery->orderBy('firstname', 'asc')->get();

    $reportData = [];

    // 2. Loop through each member to aggregate all historical records
    foreach ($members as $member) {
        // Fetch ALL contributions for this member across all time, ordered by period month chronologically
        $contributions = \App\Models\Contribution::where('borrower_id', $member->id)
            ->where('status', 'paid')
            ->orderBy('period', 'asc')
            ->get();

        if ($contributions->isEmpty() && $search === null) continue;

        // Group contributions by Year locally using PHP
        $groupedByYear = [];
        foreach ($contributions as $c) {
            // Extract the 4-digit year from the period format (e.g., "2026-06" -> "2026")
            $year = substr($c->period, 0, 4);
            
            if (!isset($groupedByYear[$year])) {
                $groupedByYear[$year] = [
                    'records' => [],
                    'shares_subtotal' => 0,
                    'insurance_subtotal' => 0,
                    'gross_subtotal' => 0,
                ];
            }

            $shares = (float)($c->shares_amount ?? 0);
            $insurance = (float)($c->insurance_amount ?? 0);
            $gross = (float)($c->amount ?? 0);

            $groupedByYear[$year]['shares_subtotal'] += $shares;
            $groupedByYear[$year]['insurance_subtotal'] += $insurance;
            $groupedByYear[$year]['gross_subtotal'] += $gross;

            $humanPeriod = \Carbon\Carbon::parse($c->period . '-01')->format('M Y');

            $groupedByYear[$year]['records'][] = (object)[
                'period_name' => $humanPeriod,
                'shares'      => $shares,
                'insurance'   => $insurance,
                'gross'       => $gross
            ];
        }

        $reportData[] = (object)[
            'member_id'   => $member->id,
            'full_name'   => $member->firstname . ' ' . $member->lastname,
            'years_data'  => $groupedByYear, // Contains multi-year subtotaled array blocks
            'grand_gross' => $contributions->sum('amount')
        ];
    }

    return view('contributions.yearly_summary', compact('reportData', 'currencyBase'));
}*/


/* WORKING VERY WELL
 * Advanced Report: Displays a continuous lifetime timeline statement table per member profile.
 * 
public function yearlySummaryReport(Request $request)
{
    $search = $request->input('search');
    
    // Fetch customized currency preferences from master configuration master keys
    $currencyBase = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';

    // 1. Fetch all members matching active search string parameters
    $borrowerQuery = \App\Models\Borrower::query();
    if ($search) {
        $borrowerQuery->where('firstname', 'like', "%{$search}%")
                      ->orWhere('lastname', 'like', "%{$search}%");
    }
    $members = $borrowerQuery->orderBy('firstname', 'asc')->get();

    $reportData = [];

    // 2. Loop through each member to aggregate all historical records into a single continuous list
    foreach ($members as $member) {
        // Fetch ALL contributions for this member across all time, ordered chronologically
        $contributions = \App\Models\Contribution::where('borrower_id', $member->id)
            ->where('status', 'paid')
            ->orderBy('period', 'asc')
            ->get();

        if ($contributions->isEmpty() && $search === null) continue;

        $timelineRecords = [];
        $lifetimeShares = 0;
        $lifetimeInsurance = 0;

        foreach ($contributions as $c) {
            $year = substr($c->period, 0, 4);
            $shares = (float)($c->shares_amount ?? 0);
            $insurance = (float)($c->insurance_amount ?? 0);
            $gross = (float)($c->amount ?? 0);

            $lifetimeShares += $shares;
            $lifetimeInsurance += $insurance;

            // Convert period string (e.g. "2026-06") to human readable format ("Jun 2026")
            $humanPeriod = \Carbon\Carbon::parse($c->period . '-01')->format('M Y');

            $timelineRecords[] = (object)[
                'year'        => $year,
                'period_name' => $humanPeriod,
                'shares'      => $shares,
                'insurance'   => $insurance,
                'gross'       => $gross
            ];
        }

        $reportData[] = (object)[
            'full_name'          => $member->firstname . ' ' . $member->lastname,
            'phone'              => $member->contact_no ?? 'N/A',
            'date_joined'        => $member->registration_date ? \Carbon\Carbon::parse($member->registration_date)->format('d M Y') : 'N/A',
            'records'            => $timelineRecords,
            'lifetime_shares'    => $lifetimeShares,
            'lifetime_insurance' => $lifetimeInsurance,
            'lifetime_gross'     => $contributions->sum('amount')
        ];
    }

    return view('contributions.yearly_summary', compact('reportData', 'currencyBase'));
}*/



/*
 * Export the annual collections summary report into your configured Excel format.
 *
public function exportYearlySummaryExcel(Request $request)
{
    $year = $request->input('year', date('Y'));
    $currency = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';
    $brandingTitle = \App\Models\Setting::where('key', 'statement_branding_title')->value('value') ?? 'CHAMA ANNUAL CONTRIBUTIONS SUMMARY';

    $members = \App\Models\Borrower::orderBy('firstname', 'asc')->get();

    $csvRows = [];
    $csvRows[] = '"' . strtoupper($brandingTitle) . ' - CALENDAR YEAR ' . $year . '"';
    $csvRows[] = '"Extraction Date: ' . date('Y-m-d H:i') . ' | Accounting Denomination: ' . $currency . '"';
    $csvRows[] = '';
    $csvRows[] = "Member Full Name,Contribution Period,Shares Saved,Insurance Contributed,Gross Total Paid";

    foreach ($members as $m) {
        $contributions = \App\Models\Contribution::where('borrower_id', $m->id)
            ->where('period', 'like', "{$year}%")
            ->where('status', 'paid')
            ->orderBy('period', 'asc')
            ->get();

        if ($contributions->isEmpty()) {
            $csvRows[] = '"' . $m->full_name . '","No transactions posted for this calendar period",0,0,0';
            continue;
        }

        foreach ($contributions as $c) {
            $humanPeriod = \Carbon\Carbon::parse($c->period . '-01')->format('M Y');
            $csvRows[] = [
                '"' . $m->full_name . '"',
                '"' . $humanPeriod . '"',
                $c->shares_amount ?? 0,
                $c->insurance_amount ?? 0,
                $c->amount
            ];
        }

        // Append a summarized Annual Total sub-row per member profile
        $csvRows[] = [
            '"TOTAL FOR ' . strtoupper($m->full_name) . '"',
            '"ANNUAL TOTAL"',
            $contributions->sum('shares_amount'),
            $contributions->sum('insurance_amount'),
            $contributions->sum('amount')
        ];
        $csvRows[] = ''; // Add separation break space row
    }

    $csvContent = implode("\n", array_map(function($r) { return is_array($r) ? implode(",", $r) : $r; }, $csvRows));

    // Log the file download to the uneditable database trail
    \App\Models\AuditLog::create([
        'user_id'     => auth()->id(),
        'action'      => 'report_exported',
        'entity_type' => 'App\Models\Contribution',
        'entity_id'   => 0,
        'description' => "Generated and downloaded Yearly Contribution Summary Spreadsheet Report for calendar year: [{$year}].",
        'ip_address'  => $request->ip()
    ]);

    return response()->streamDownload(function () use ($csvContent) { echo $csvContent; }, 'Chama_Annual_Contributions_Summary_' . $year . '.csv', [
        'Content-Type' => 'text/csv',
        'Cache-Control' => 'max-age=0'
    ]);
}

/*
 * Stream a real-time, fast .PDF binary download of the yearly contribution summaries.
 *
public function exportYearlySummaryPdf(Request $request)
{
    $year = $request->input('year', date('Y'));
    $currency = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';
    $brandingTitle = \App\Models\Setting::where('key', 'statement_branding_title')->value('value') ?? 'CHAMA ANNUAL CONTRIBUTIONS SUMMARY';

    $members = \App\Models\Borrower::orderBy('firstname', 'asc')->get();
    $reportData = [];

    foreach ($members as $m) {
        $contributions = \App\Models\Contribution::where('borrower_id', $m->id)
            ->where('period', 'like', "{$year}%")
            ->where('status', 'paid')
            ->orderBy('period', 'asc')
            ->get();

        if ($contributions->isEmpty()) continue;

        $reportData[] = (object)[
            'full_name'        => $m->firstname . ' ' . $m->lastname,
            'contributions'    => $contributions,
            'shares_sum'       => $contributions->sum('shares_amount'),
            'insurance_sum'    => $contributions->sum('insurance_amount'),
            'gross_sum'        => $contributions->sum('amount')
        ];
    }

    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('contributions.exports.yearly_summary_pdf', compact('reportData', 'year', 'currency', 'brandingTitle'))
        ->setPaper('a4', 'portrait');

    \App\Models\AuditLog::create([
        'user_id'     => auth()->id(),
        'action'      => 'report_exported',
        'entity_type' => 'App\Models\Contribution',
        'entity_id'   => 0,
        'description' => "Generated and downloaded Yearly Contribution Summary PDF Audit Document for calendar year: [{$year}].",
        'ip_address'  => $request->ip()
    ]);

    return $pdf->download('Chama_Annual_Contributions_Summary_' . $year . '.pdf');
}*/


/*
 * 🔥 FIXED EXCEL: Exports all historical years continuously with annual sub-totals.
 *
public function exportYearlySummaryExcel(Request $request)
{
    $currency = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';
    $brandingTitle = \App\Models\Setting::where('key', 'statement_branding_title')->value('value') ?? 'CHAMA LIFETIME CONTRIBUTIONS STATEMENT';

    $members = \App\Models\Borrower::orderBy('firstname', 'asc')->get();

    $csvRows = [];
    $csvRows[] = '"' . strtoupper($brandingTitle) . '"';
    $csvRows[] = '"Lifetime Continuous Matrix Statement Extract | Denomination: ' . $currency . '"';
    $csvRows[] = '';
    $csvRows[] = "Member Full Name,Contribution Period,Shares Saved,Insurance Contributed,Gross Total Paid";

    foreach ($members as $m) {
        $contributions = \App\Models\Contribution::where('borrower_id', $m->id)
            ->where('status', 'paid')
            ->orderBy('period', 'asc')
            ->get();

        if ($contributions->isEmpty()) continue;

        // Group locally by calendar year
        $grouped = [];
        foreach ($contributions as $c) {
            $year = substr($c->period, 0, 4);
            $grouped[$year][] = $c;
        }

        foreach ($grouped as $calendarYear => $rows) {
            $yearShares = 0; $yearInsurance = 0; $yearGross = 0;

            foreach ($rows as $c) {
                $humanPeriod = \Carbon\Carbon::parse($c->period . '-01')->format('M Y');
                $csvRows[] = [
                    '"' . $m->full_name . '"',
                    '"' . $humanPeriod . '"',
                    $c->shares_amount ?? 0,
                    $c->insurance_amount ?? 0,
                    $c->amount
                ];

                $yearShares += ($c->shares_amount ?? 0);
                $yearInsurance += ($c->insurance_amount ?? 0);
                $yearGross += $c->amount;
            }

            // Append an Annual Sub-Total row for this year
            $csvRows[] = [
                '"SUB-TOTAL FOR ' . strtoupper($m->full_name) . ' (' . $calendarYear . ')"',
                '"YEAR ' . $calendarYear . ' TOTAL"',
                $yearShares,
                $yearInsurance,
                $yearGross
            ];
        }

        // Append a lifetime summary footer line for the member profile
        $csvRows[] = [
            '"GRAND TOTAL FOR ' . strtoupper($m->full_name) . '"',
            '"LIFETIME TOTAL"',
            $contributions->sum('shares_amount'),
            $contributions->sum('insurance_amount'),
            $contributions->sum('amount')
        ];
        $csvRows[] = ''; // Blank spacer row
    }

    $csvContent = implode("\n", array_map(function($r) { return is_array($r) ? implode(",", $r) : $r; }, $csvRows));

    return response()->streamDownload(function () use ($csvContent) { echo $csvContent; }, 'Chama_Lifetime_Contributions_Summary.csv', [
        'Content-Type' => 'text/csv',
        'Cache-Control' => 'max-age=0'
    ]);
}

/*
 * 🔥 FIXED PDF: Streams a multi-year chronological layout with annual totals.
 *
public function exportYearlySummaryPdf(Request $request)
{
    $currency = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';
    $brandingTitle = \App\Models\Setting::where('key', 'statement_branding_title')->value('value') ?? 'CHAMA LIFETIME CONTRIBUTIONS STATEMENT';

    $members = \App\Models\Borrower::orderBy('firstname', 'asc')->get();
    $reportData = [];

    foreach ($members as $m) {
        $contributions = \App\Models\Contribution::where('borrower_id', $m->id)
            ->where('status', 'paid')
            ->orderBy('period', 'asc')
            ->get();

        if ($contributions->isEmpty()) continue;

        // Structure multi-year loops perfectly inside a custom helper block object array
        $yearsData = [];
        foreach ($contributions as $c) {
            $year = substr($c->period, 0, 4);
            $yearsData[$year]['records'][] = $c;
            $yearsData[$year]['shares_subtotal'] = ($yearsData[$year]['shares_subtotal'] ?? 0) + ($c->shares_amount ?? 0);
            $yearsData[$year]['insurance_subtotal'] = ($yearsData[$year]['insurance_subtotal'] ?? 0) + ($c->insurance_amount ?? 0);
            $yearsData[$year]['gross_subtotal'] = ($yearsData[$year]['gross_subtotal'] ?? 0) + $c->amount;
        }

        $reportData[] = (object)[
            'full_name'   => $m->firstname . ' ' . $m->lastname,
            'years_data'  => $yearsData,
            'grand_gross' => $contributions->sum('amount')
        ];
    }

    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('contributions.exports.yearly_summary_pdf', compact('reportData', 'currency', 'brandingTitle'))
        ->setPaper('a4', 'portrait');

    return $pdf->download('Chama_Lifetime_Contributions_Summary_' . date('Y-m-d') . '.pdf');
}*/




    /**
    * Advanced Report: Continuous statement per member with yearly sub-totals and a grand total.
    */
    public function yearlySummaryReport(Request $request)
    {
        $search = $request->input('search');
        $currencyBase = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';

        $borrowerQuery = \App\Models\Borrower::query();
        if ($search) {
            $borrowerQuery->where('firstname', 'like', "%{$search}%")->orWhere('lastname', 'like', "%{$search}%");
        }
        $members = $borrowerQuery->orderBy('firstname', 'asc')->get();

        $reportData = [];

        foreach ($members as $member) {
            $contributions = \App\Models\Contribution::where('borrower_id', $member->id)
                ->where('status', 'paid')
                ->orderBy('period', 'asc')
                ->get();

            if ($contributions->isEmpty() && $search === null) continue;

            // Group locally by year to compute sub-totals dynamically
            $yearsData = [];
            foreach ($contributions as $c) {
                $year = substr($c->period, 0, 4);
                $yearsData[$year]['records'][] = $c;
                $yearsData[$year]['shares_subtotal'] = ($yearsData[$year]['shares_subtotal'] ?? 0) + ($c->shares_amount ?? 0);
                $yearsData[$year]['insurance_subtotal'] = ($yearsData[$year]['insurance_subtotal'] ?? 0) + ($c->insurance_amount ?? 0);
                $yearsData[$year]['gross_subtotal'] = ($yearsData[$year]['gross_subtotal'] ?? 0) + $c->amount;
            }

            $reportData[] = (object)[
                'member_id'          => $member->id,
                'full_name'          => $member->firstname . ' ' . $member->lastname,
                'phone'              => $member->contact_no ?? 'N/A',
                'date_joined'        => $member->registration_date ? \Carbon\Carbon::parse($member->registration_date)->format('d M Y') : 'N/A',
                'years_data'         => $yearsData,
                'lifetime_shares'    => $contributions->sum('shares_amount'),
                'lifetime_insurance' => $contributions->sum('insurance_amount'),
                'lifetime_gross'     => $contributions->sum('amount')
            ];
        }


        // 🔥 AUTOMATED AUDIT TRAIL ENTRY: Track savings ledger data compilation prints
        \App\Models\AuditLog::create([
            'user_id'     => auth()->id(),
            'action'      => 'savings_report_pdf_downloaded',
            'entity_type' => 'App\Models\Contribution',
            'entity_id'   => 0,
            'description' => "Compiled financial reporting metrics and downloaded a copy of the Member Savings Contributions History Audit Report as a PDF document.",
            'ip_address'  => $request->ip()
        ]);

        return view('contributions.yearly_summary', compact('reportData', 'currencyBase'));
    }

    /**
    * Advanced Report Export: Continuous layout for Excel spreadsheets.
    */
    public function exportYearlySummaryExcel(Request $request)
    {   
        $currency = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';
        $brandingTitle = \App\Models\Setting::where('key', 'statement_branding_title')->value('value') ?? 'CHAMA LIFETIME LEDGER DIRECTORY';

        $members = \App\Models\Borrower::orderBy('firstname', 'asc')->get();
        $csvRows = [
            '"' . strtoupper($brandingTitle) . '"',
            '"Continuous Individual Ledger Directory Extract | Unit: ' . $currency . '"',
            '',
            "Member Full Name,Phone Contact,Date Joined,Year,Period Month,Shares Component,Insurance Component,Gross Total Paid"
        ];

        foreach ($members as $m) {
            $contributions = \App\Models\Contribution::where('borrower_id', $m->id)->where('status', 'paid')->orderBy('period', 'asc')->get();
            if ($contributions->isEmpty()) continue;

            $grouped = [];
            foreach ($contributions as $c) { $grouped[substr($c->period, 0, 4)][] = $c; }

            foreach ($grouped as $year => $rows) {
                $yrShares = 0; $yrIns = 0; $yrGross = 0;
                foreach ($rows as $c) {
                    $humanPeriod = \Carbon\Carbon::parse($c->period . '-01')->format('M Y');
                    $csvRows[] = ['"' . $m->full_name . '"', '"' . $m->contact_no . '"', '"' . $m->registration_date . '"', $year, '"' . $humanPeriod . '"', $c->shares_amount ?? 0, $c->insurance_amount ?? 0, $c->amount];
                    $yrShares += ($c->shares_amount ?? 0); $yrIns += ($c->insurance_amount ?? 0); $yrGross += $c->amount;
                }
                $csvRows[] = ['"' . $m->full_name . '"', '""', '""', $year, '"YEAR SUB-TOTAL"', $yrShares, $yrIns, $yrGross];
            }
            $csvRows[] = ['"' . $m->full_name . '"', '""', '""', '"LIFETIME"', '"GRAND TOTAL"', $contributions->sum('shares_amount'), $contributions->sum('insurance_amount'), $contributions->sum('amount')];
            $csvRows[] = ''; 
        }

        $csvContent = implode("\n", array_map(function($r) { return is_array($r) ? implode(",", $r) : $r; }, $csvRows));

        // 🔥 AUTOMATED AUDIT TRAIL ENTRY: Track savings ledger data compilation prints
        \App\Models\AuditLog::create([
            'user_id'     => auth()->id(),
            'action'      => 'savings_report_pdf_downloaded',
            'entity_type' => 'App\Models\Contribution',
            'entity_id'   => 0,
            'description' => "Compiled financial reporting metrics and downloaded a copy of the Member Savings Contributions History Audit Report as a PDF document.",
            'ip_address'  => $request->ip()
        ]);

        return response()->streamDownload(function () use ($csvContent) { echo $csvContent; }, 'Chama_Member_Ledger_Directory_' . date('Y-m-d') . '.csv', ['Content-Type' => 'text/csv']);
    }

    /**
    * Advanced Report Export: Continuous layout for compiled PDF documents.
    */
    public function exportYearlySummaryPdf(Request $request)
    {
        $currency = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';
        $brandingTitle = \App\Models\Setting::where('key', 'statement_branding_title')->value('value') ?? 'CHAMA LIFETIME LEDGER DIRECTORY';

        $members = \App\Models\Borrower::orderBy('firstname', 'asc')->get();
        $reportData = [];

        foreach ($members as $m) {
            $contributions = \App\Models\Contribution::where('borrower_id', $m->id)->where('status', 'paid')->orderBy('period', 'asc')->get();
            if ($contributions->isEmpty()) continue;

            $yearsData = [];
            foreach ($contributions as $c) {
                $year = substr($c->period, 0, 4);
                $yearsData[$year]['records'][] = $c;
                $yearsData[$year]['shares_subtotal'] = ($yearsData[$year]['shares_subtotal'] ?? 0) + ($c->shares_amount ?? 0);
                $yearsData[$year]['insurance_subtotal'] = ($yearsData[$year]['insurance_subtotal'] ?? 0) + ($c->insurance_amount ?? 0);
                $yearsData[$year]['gross_subtotal'] = ($yearsData[$year]['gross_subtotal'] ?? 0) + $c->amount;
            }

            $reportData[] = (object)[
                'full_name'          => $m->firstname . ' ' . $m->lastname,
                'phone'              => $m->contact_no ?? 'N/A',
                'date_joined'        => $m->registration_date ? \Carbon\Carbon::parse($m->registration_date)->format('d M Y') : 'N/A',
                'years_data'         => $yearsData,
                'lifetime_shares'    => $contributions->sum('shares_amount'),
                'lifetime_insurance' => $contributions->sum('insurance_amount'),
                'lifetime_gross'     => $contributions->sum('amount')
            ];
        }

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('contributions.exports.yearly_summary_pdf', compact('reportData', 'currency', 'brandingTitle'))
            ->setPaper('a4', 'portrait');

        // 🔥 AUTOMATED AUDIT TRAIL ENTRY: Track savings ledger data compilation prints
        \App\Models\AuditLog::create([
            'user_id'     => auth()->id(),
            'action'      => 'savings_report_pdf_downloaded',
            'entity_type' => 'App\Models\Contribution',
            'entity_id'   => 0,
            'description' => "Compiled financial reporting metrics and downloaded a copy of the Member Savings Contributions History Audit Report as a PDF document.",
            'ip_address'  => $request->ip()
        ]);

        return $pdf->download('Chama_Member_Ledger_Directory_' . date('Y-m-d') . '.pdf');
    }

    /*
     * Display the Master Contributions Ledger Report page with advanced filters, sorting, and pagination.
     *
    public function masterLedgerReport(\Illuminate\Http\Request $request)
    {
        // 1. CAPTURE USER INTERFACE FILTERS AND KEYWORD INPUT SEARCH STRINGS
        $search = $request->input('search');
        $selectedPool = $request->input('pool_type'); // 'shares' or 'insurance'
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        // 2. CONSTRUCT DYNAMIC QUERIES ON BOTH DOUBLE-ENTRY LEDGERS
        $sharesQuery = \App\Models\ShareLedger::with('borrower');
        $insuranceQuery = \App\Models\InsuranceLedger::with('borrower');

        // Apply global text matching filters
        if ($search) {
            $sharesQuery->where(function($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                  ->orWhereHas('borrower', function($b) use ($search) {
                      $b->where('firstname', 'like', "%{$search}%")->orWhere('lastname', 'like', "%{$search}%");
                  });
            });

            $insuranceQuery->where(function($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                  ->orWhereHas('borrower', function($b) use ($search) {
                      $b->where('firstname', 'like', "%{$search}%")->orWhere('lastname', 'like', "%{$search}%");
                  });
            });
        }

        // Apply Date Range parameters
        if ($fromDate) {
            $sharesQuery->where('transaction_date', '>=', $fromDate);
            $insuranceQuery->where('transaction_date', '>=', $fromDate);
        }
        if ($toDate) {
            $sharesQuery->where('transaction_date', '<=', $toDate);
            $insuranceQuery->where('transaction_date', '<=', $toDate);
        }

        // 3. MERGE BOTH TRANSACTIONS STREAMS CHRONOLOGICALLY
        $mergedCollection = collect();

        if (!$selectedPool || $selectedPool === 'shares') {
            foreach ($sharesQuery->get() as $row) {
                $mergedCollection->push((object)[
                    'date'        => $row->transaction_date ?? $row->created_at->format('Y-m-d'),
                    'member_name' => $row->borrower ? ($row->borrower->firstname . ' ' . $row->borrower->lastname) : 'Chama Admin Pool',
                    'pool_type'   => 'shares',
                    'description' => $row->description ?? 'Savings Deposit Allocation',
                    'debit'       => (float)($row->debit ?? 0),
                    'credit'      => (float)($row->credit ?? 0),
                ]);
            }
        }

        if (!$selectedPool || $selectedPool === 'insurance') {
            foreach ($insuranceQuery->get() as $row) {
                $mergedCollection->push((object)[
                    'date'        => $row->transaction_date ?? $row->created_at->format('Y-m-d'),
                    'member_name' => $row->borrower ? ($row->borrower->firstname . ' ' . $row->borrower->lastname) : 'Welfare Reserve',
                    'pool_type'   => 'insurance',
                    'description' => $row->description ?? 'Welfare Fund Contribution',
                    'debit'       => (float)($row->debit ?? 0),
                    'credit'      => (float)($row->credit ?? 0),
                ]);
            }
        }

        // 4. CHRONOLOGICAL DATA MATRIX SORTING & BALANCES AGGREGATION
        $sortedTransactions = $mergedCollection->sortByDesc('date')->values();
        
        $totalInflowsVolume = $sortedTransactions->sum('credit');
        $totalOutflowsVolume = $sortedTransactions->sum('debit');

        // 5. APPLIED ARRAYS PAGINATION RETAINING QUERY PARAMETERS
        $page = $request->input('page', 1);
        $perPage = 15;
        
        $ledgerRows = new \Illuminate\Pagination\LengthAwarePaginator(
            $sortedTransactions->forPage($page, $perPage),
            $sortedTransactions->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $currency = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';

        return view('financials.contributions_ledger', compact(
            'ledgerRows',
            'totalInflowsVolume',
            'totalOutflowsVolume',
            'currency'
        ));
    }*/


    /*
     * Display the true Master Contributions Ledger Report page.
     * 🚀 REFACTORED: Queries the raw cash receipts table directly to eliminate ledger duplication.
     *
    public function masterLedgerReport(\Illuminate\Http\Request $request)
    {
        $search = $request->input('search');
        $poolType = $request->input('pool_type'); // Maps to contribution payment type: monthly, registration, welfare, penalty
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        // 🚀 ARCHITECTURE FIX: Query the master receipts table directly instead of merging split tables
        $query = \App\Models\Contribution::with('borrower');

        // Filter A: Member Profile Name Search
        if ($search) {
            $query->whereHas('borrower', function($b) use ($search) {
                $b->where('firstname', 'like', "%{$search}%")
                  ->orWhere('lastname', 'like', "%{$search}%")
                  ->orWhere('contact_no', 'like', "%{$search}%");
            });
        }

        // Filter B: Contribution Type (Monthly Deposit, Registration Fee, Welfare, etc.)
        if ($poolType) {
            $query->where('type', $poolType);
        }

        // Filter C: Historical Date Range Parameters
        if ($fromDate) { $query->where('contribution_date', '>=', $fromDate); }
        if ($toDate) { $query->where('contribution_date', '<=', $toDate); }

        // Execute Metrics Aggregations directly over your master cash table rows
        $totalInflowsVolume = (clone $query)->sum('amount');
        $totalOutflowsVolume = 0; // Receipts represent inward cash only

        // Apply memory-safe pagination with url parameter persistence
        $ledgerRows = $query->orderBy('contribution_date', 'desc')
            ->paginate(15)
            ->withQueryString();

        $currency = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';

        return view('financials.contributions_ledger', compact(
            'ledgerRows',
            'totalInflowsVolume',
            'totalOutflowsVolume',
            'currency'
        ));
    }


    /**
     * Export the filtered merged contributions ledger dataset straight into an Excel (.CSV) file format.
     *
    public function exportMasterLedgerExcel(\Illuminate\Http\Request $request)
    {
        $transactions = $this->getRawMergedContributionsData($request);
        $currency = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';

        $csvRows = [];
        $csvRows[] = '"CHAMA MASTER UNIFIED CONTRIBUTIONS GENERAL LEDGER ACCOUNT"';
        $csvRows[] = '"Extraction Date: ' . date('Y-m-d H:i') . ' | Denomination Currency: ' . $currency . '"';
        $csvRows[] = '';
        $csvRows[] = "Posting Date,Member Profile Name,Account Fund Pool,Description Details Memo,Debit Outflow (-),Credit Inflow (+),Running Volume Ledger Balance";

        $runningBalance = 0;
        foreach ($transactions as $row) {
            $runningBalance += ($row->credit - $row->debit);
            $csvRows[] = [
                $row->date,
                '"' . $row->member_name . '"',
                strtoupper($row->pool_type),
                '"' . $row->description . '"',
                $row->debit,
                $row->credit,
                round($runningBalance, 2)
            ];
        }

        $csvContent = implode("\n", array_map(function($r) { return is_array($r) ? implode(",", $r) : $r; }, $csvRows));

        \App\Models\AuditLog::create([
            'user_id'     => auth()->id(),
            'action'      => 'contributions_master_ledger_spreadsheet_downloaded',
            'entity_type' => 'App\Models\ShareLedger',
            'entity_id'   => 0,
            'description' => "Extracted historical transactional lines from the merged contributions registry database and downloaded a CSV statement spreadsheet.",
            'ip_address'  => $request->ip()
        ]);

        return response()->streamDownload(function () use ($csvContent) {
            echo $csvContent;
        }, 'Chama_Master_Contributions_Ledger_' . date('Y-m-d') . '.csv', [
            'Content-Type' => 'text/csv',
            'Cache-Control' => 'max-age=0'
        ]);
    }

    /**
     * Stream an uneditable background landscape A4 PDF compliance statement matching your contributions ledger.
     *
    public function exportMasterLedgerPdf(\Illuminate\Http\Request $request)
    {
        $transactions = $this->getRawMergedContributionsData($request);
        $currency = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';

        // Load the print view layout template from your designated exports subfolder
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('financials.exports.contributions_ledger_pdf', compact('transactions', 'currency'))
            ->setPaper('a4', 'landscape');

        \App\Models\AuditLog::create([
            'user_id'     => auth()->id(),
            'action'      => 'contributions_master_ledger_pdf_report_downloaded',
            'entity_type' => 'App\Models\ShareLedger',
            'entity_id'   => 0,
            'description' => "Compiled and downloaded an uneditable landscape A4 financial audit statement PDF report covering the combined Master Contributions Ledger pool.",
            'ip_address'  => $request->ip()
        ]);

        return $pdf->download('Chama_Master_Contributions_Audit_Statement_' . date('Y-m-d') . '.pdf');
    }*/



        /**
     * Display the true Master Contributions Ledger Report page.
     * 🚀 FIXED: Fully aligned parameters mapping with explicit database collection tables.
     */
    public function masterLedgerReport(\Illuminate\Http\Request $request)
    {
        $search = $request->input('search');
        $poolType = $request->input('pool_type'); // Maps to form dropdown values: monthly, registration, welfare, penalty
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        $query = \App\Models\Contribution::with('borrower');

        // Filter A: Member Profile Name / Contact Search
        if ($search) {
            $query->whereHas('borrower', function($b) use ($search) {
                $b->where('firstname', 'like', "%{$search}%")
                  ->orWhere('lastname', 'like', "%{$search}%")
                  ->orWhere('contact_no', 'like', "%{$search}%");
            });
        }

        // Filter B: Contribution Category Type
        if ($poolType) {
            $query->where('type', $poolType);
        }

        // Filter C: Chronological Date Range Constraints
        if ($fromDate) { $query->where('contribution_date', '>=', $fromDate); }
        if ($toDate) { $query->where('contribution_date', '<=', $toDate); }

        // Execute Metrics Aggregations directly over your master cash table rows
        // KPI 1: Calculate gross total cash volume inside this filtered query view selection
        $totalInflowsVolume = (clone $query)->sum('amount');

        // KPI 2: Calculate mobile money throughput to cross-check with your Safaricom portal balances
        $mpesaThroughputVolume = (clone $query)->where('notes', 'like', '%mpesa%')
            ->orWhere('notes', 'like', '%stk%')
            ->sum('amount');

        // Apply memory-safe pagination with url parameter persistence
        $ledgerRows = $query->orderBy('contribution_date', 'desc')
            ->paginate(15)
            ->withQueryString();

        $currency = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';

        return view('financials.contributions_ledger', compact(
            'ledgerRows',
            'totalInflowsVolume',
            'mpesaThroughputVolume',
            'currency'
        ));
    }


    /**
     * Export the true filtered master receipts ledger dataset straight into an Excel (.CSV) file format.
     * 🚀 FIXED: Reads from the exact same master receipts data table to stop file data mismatches.
     */
    public function exportMasterLedgerExcel(\Illuminate\Http\Request $request)
    {
        $search = $request->input('search');
        $poolType = $request->input('pool_type');
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        $query = \App\Models\Contribution::with('borrower');

        if ($search) {
            $query->whereHas('borrower', function($b) use ($search) {
                $b->where('firstname', 'like', "%{$search}%")->orWhere('lastname', 'like', "%{$search}%");
            });
        }
        if ($poolType) { $query->where('type', $poolType); }
        if ($fromDate) { $query->where('contribution_date', '>=', $fromDate); }
        if ($toDate) { $query->where('contribution_date', '<=', $toDate); }

        $records = $query->orderBy('contribution_date', 'desc')->get();
        $currency = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';

        $csvRows = [];
        $csvRows[] = '"CHAMA MASTER COUNTER CASH RECEIPTS AUDIT EXPORT REGISTER"';
        $csvRows[] = '"Extraction Date: ' . date('Y-m-d H:i') . ' | Currency Base: ' . $currency . '"';
        $csvRows[] = '';
        $csvRows[] = "Receipt Serial No.,Payment Date,Member Profile Name,Contribution Category,Memo Reference Notes,Gross Volume Paid Amount ({$currency})";

        foreach ($records as $row) {
            $csvRows[] = [
                $row->receipt_no ?? 'VCH-'.str_pad($row->id, 4, '0', STR_PAD_LEFT),
                $row->contribution_date,
                '"' . ($row->borrower ? $row->borrower->full_name : 'Chama Pool') . '"',
                strtoupper($row->type),
                '"' . ($row->notes ?? 'Official contribution deposit allocation') . '"',
                $row->amount
            ];
        }

        $csvContent = implode("\n", array_map(function($r) { return is_array($r) ? implode(",", $r) : $r; }, $csvRows));

        \App\Models\AuditLog::create([
            'user_id'     => auth()->id(),
            'action'      => 'contributions_master_ledger_spreadsheet_downloaded',
            'entity_type' => 'App\Models\Contribution',
            'entity_id'   => 0,
            'description' => "Extracted transactional counter receipts logs from the contributions table database and downloaded an audit summary spreadsheet.",
            'ip_address'  => $request->ip()
        ]);

        return response()->streamDownload(function () use ($csvContent) {
            echo $csvContent;
        }, 'Chama_Master_Cash_Receipts_Ledger_' . date('Y-m-d') . '.csv', [
            'Content-Type' => 'text/csv',
            'Cache-Control' => 'max-age=0'
        ]);
    }

    /**
     * Stream an uneditable landscape A4 PDF report matching the actual counter cash ledger.
     * 🚀 FIXED: Reads from the master table to match your screen records exactly.
     */
    public function exportMasterLedgerPdf(\Illuminate\Http\Request $request)
    {
        $search = $request->input('search');
        $poolType = $request->input('pool_type');
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        $query = \App\Models\Contribution::with('borrower');

        if ($search) {
            $query->whereHas('borrower', function($b) use ($search) {
                $b->where('firstname', 'like', "%{$search}%")->orWhere('lastname', 'like', "%{$search}%");
            });
        }
        if ($poolType) { $query->where('type', $poolType); }
        if ($fromDate) { $query->where('contribution_date', '>=', $fromDate); }
        if ($toDate) { $query->where('contribution_date', '<=', $toDate); }

        $transactions = $query->orderBy('contribution_date', 'desc')->get();
        $currency = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('financials.exports.contributions_ledger_pdf', compact('transactions', 'currency'))
            ->setPaper('a4', 'landscape');

        \App\Models\AuditLog::create([
            'user_id'     => auth()->id(),
            'action'      => 'contributions_master_ledger_pdf_report_downloaded',
            'entity_type' => 'App\Models\Contribution',
            'entity_id'   => 0,
            'description' => "Compiled and downloaded an uneditable landscape A4 financial audit statement PDF report covering the master counter cash receipts lines.",
            'ip_address'  => $request->ip()
        ]);

        return $pdf->download('Chama_Master_Cash_Receipts_Audit_Statement_' . date('Y-m-d') . '.pdf');
    }


    /**
     * Private Shared Data Filter Helper Matrix for Extraction Methods
     */
    private function getRawMergedContributionsData(\Illuminate\Http\Request $request)
    {
        $search = $request->input('search');
        $selectedPool = $request->input('pool_type');
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        $sharesQuery = \App\Models\ShareLedger::with('borrower');
        $insuranceQuery = \App\Models\InsuranceLedger::with('borrower');

        if ($search) {
            $sharesQuery->where(function($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")->orWhereHas('borrower', function($b) use ($search) { $b->where('firstname', 'like', "%{$search}%")->orWhere('lastname', 'like', "%{$search}%"); });
            });
            $insuranceQuery->where(function($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")->orWhereHas('borrower', function($b) use ($search) { $b->where('firstname', 'like', "%{$search}%")->orWhere('lastname', 'like', "%{$search}%"); });
            });
        }

        if ($fromDate) { $sharesQuery->where('transaction_date', '>=', $fromDate); $insuranceQuery->where('transaction_date', '>=', $fromDate); }
        if ($toDate) { $sharesQuery->where('transaction_date', '<=', $toDate); $insuranceQuery->where('transaction_date', '<=', $toDate); }

        $mergedCollection = collect();

        if (!$selectedPool || $selectedPool === 'shares') {
            foreach ($sharesQuery->get() as $row) {
                $mergedCollection->push((object)[
                    'date'        => $row->transaction_date ?? $row->created_at->format('Y-m-d'),
                    'member_name' => $row->borrower ? ($row->borrower->firstname . ' ' . $row->borrower->lastname) : 'Chama Admin Pool',
                    'pool_type'   => 'shares',
                    'description' => $row->description ?? 'Savings Deposit Allocation',
                    'debit'       => (float)($row->debit ?? 0),
                    'credit'      => (float)($row->credit ?? 0),
                ]);
            }
        }

        if (!$selectedPool || $selectedPool === 'insurance') {
            foreach ($insuranceQuery->get() as $row) {
                $mergedCollection->push((object)[
                    'date'        => $row->transaction_date ?? $row->created_at->format('Y-m-d'),
                    'member_name' => $row->borrower ? ($row->borrower->firstname . ' ' . $row->borrower->lastname) : 'Welfare Reserve',
                    'pool_type'   => 'insurance',
                    'description' => $row->description ?? 'Welfare Fund Contribution',
                    'debit'       => (float)($row->debit ?? 0),
                    'credit'      => (float)($row->credit ?? 0),
                ]);
            }
        }

        return $mergedCollection->sortByDesc('date')->values();
    }

}
