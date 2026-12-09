<?php

namespace App\Http\Controllers;

use App\Models\Borrower;
use Illuminate\Http\Request;

use App\Services\CreditScoringEngineService;

use Illuminate\Support\Facades\Auth;

use App\Models\WelfareClaim;

class BorrowerController extends Controller
{
	public function index(Request $request)
    {
        /*
        |--------------------------------------------------------------------------
        | SEARCH QUERY
        |--------------------------------------------------------------------------
        */

        $query = Borrower::query();

        if ($request->filled('search')) {

            $search = $request->search;

            $query->where(function ($q) use ($search) {

                $q->where('firstname', 'like', "%{$search}%")
                ->orWhere('lastname', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('contact_no', 'like', "%{$search}%")
                ->orderBy('registration_date', 'asc');
            });
        }

        /*
        |--------------------------------------------------------------------------
        | MEMBERS
        |--------------------------------------------------------------------------
        */

        $borrowers = $query
            ->orderBy('registration_date', 'asc')
            ->paginate(10);

        /*
        |--------------------------------------------------------------------------
        | KPI ENGINE
        |--------------------------------------------------------------------------
        */

        $totalMembers = Borrower::count();

        $activeBorrowers = Borrower::whereHas('loans', function ($q) {

            $q->whereIn('loan_status', [

                'active',
                'ongoing',
                'overdue',

            ]);

        })->count();

        $totalContributions =
            \App\Models\Contribution::sum('amount');

        $totalLoanPortfolio =
            \App\Models\Loan::sum('balance');

        /*
        |--------------------------------------------------------------------------
        | VIEW
        |--------------------------------------------------------------------------
        */

        return view('borrowers.index', compact(

            'borrowers',

            'totalMembers',
            'activeBorrowers',

            'totalContributions',
            'totalLoanPortfolio',
        ));
    }

    public function create()
    {
        return view('borrowers.create');
    }

    public function store(Request $request)
    {
        $request->validate([
        'firstname' => 'required|string|max:255',
        'middlename' => 'nullable|string|max:255',
        'lastname' => 'required|string|max:255',
        'contact_no' => 'required|string|max:20',
        'email' => 'nullable|email',
        'tax_id' => 'nullable|string|max:100',
        'address' => 'nullable|string',
        'registration_date' => 'nullable|date',
        //'borrower_status'   => 'required|string|in:active,inactive',
        ]);

    $newMember = Borrower::create([
        'firstname' => $request->firstname,
        'middlename' => $request->middlename,
        'lastname' => $request->lastname,
        'email' => $request->email,
        'contact_no' => $request->contact_no,
        'registration_date' => $request->registration_date,
        //'borrower_status'   => $request->borrower_status,
        'borrower_status'   => 'active',
        'address' => $request->address,
        'tax_id' => $request->tax_id,
        'chama_id' => 1,
    ]);

    /* AUTOMATED AUDIT TRAIL ENTRY: Track creation of new group member
    \App\Models\AuditLog::create([
        'user_id'     => auth()->id(),
        'action'      => 'member_registered',
        'entity_type' => 'App\Models\Borrower',
        'entity_id'   => $newMember->id,
        'description' => "Registered a brand-new Chama member profile workspace entry for [{$newMember->firstname} {$newMember->lastname}] with Contact Number: [{$newMember->contact_no}].",
        'ip_address'  => $request->ip()
    ]);*/

    return redirect()
        ->route('borrowers.index')
        ->with('success', '✨ New member onboarded and auto-activated successfully.');
    }


        /**
     * Download a pre-formatted CSV template for Bulk Member Onboarding.
     */
    public function downloadImportTemplate()
    {
        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="Chama_Members_Import_Template.csv"',
        ];

        $columns = [
            'firstname',
            'middlename',
            'lastname',
            'contact_no',
            'email',
            'tax_id',
            'registration_date',
            'address',
            'borrower_status',
        ];

        $sampleRows = [
            ['Jane', 'Wanjiku', 'Kamau', '0712345678', 'jane.kamau@example.com', '28491023', '2023-03-15', 'Kisumu Central', 'active'],
            ['Peter', '', 'Ochieng', '0723456789', 'peter.ochieng@example.com', '30192847', '2024-01-10', 'Milimani, Kisumu', 'active'],
        ];

        return response()->stream(function () use ($columns, $sampleRows) {
            $handle = fopen('php://output', 'w');
            fputs($handle, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM for Excel
            fputcsv($handle, $columns);
            foreach ($sampleRows as $row) {
                fputcsv($handle, $row);
            }
            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Process Bulk CSV Member Import with row-level validation & deduplication.
     */
    public function importCsv(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:5120',
        ]);

        $chamaId = session('active_chama_id') ?? auth()->user()?->chama_id ?? 1;
        $path = $request->file('csv_file')->getRealPath();
        $handle = fopen($path, 'r');

        // Read header row and strip UTF-8 BOM if present
        $rawHeader = fgetcsv($handle);
        if (!$rawHeader) {
            fclose($handle);
            return back()->with('error', 'The uploaded CSV file appears to be empty.');
        }

        $header = array_map(function ($col) {
            $col = preg_replace('/^\xEF\xBB\xBF/', '', $col);
            return strtolower(trim($col));
        }, $rawHeader);

        $requiredCols = ['firstname', 'lastname', 'contact_no'];
        foreach ($requiredCols as $req) {
            if (!in_array($req, $header, true)) {
                fclose($handle);
                return back()->with('error', "Missing required column '{$req}' in CSV header. Please use the provided sample template.");
            }
        }

        $importedCount = 0;
        $skippedCount  = 0;
        $rowErrors     = [];
        $lineNumber    = 1;

        while (($row = fgetcsv($handle)) !== false) {
            $lineNumber++;

            // Skip completely blank lines
            if (count(array_filter($row, fn($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $record = [];
            foreach ($header as $idx => $colName) {
                $record[$colName] = isset($row[$idx]) ? trim($row[$idx]) : null;
            }

            $firstname = $record['firstname'] ?? '';
            $lastname  = $record['lastname'] ?? '';
            $rawPhone  = $record['contact_no'] ?? '';
            $taxId     = !empty($record['tax_id']) ? $record['tax_id'] : null;
            $email     = !empty($record['email']) ? $record['email'] : null;

            if ($firstname === '' || $lastname === '' || $rawPhone === '') {
                $rowErrors[] = "Row {$lineNumber}: Missing firstname, lastname, or contact_no.";
                continue;
            }

            // Normalize Kenyan phone format (e.g. 712345678 -> 0712345678, +254712345678 -> 0712345678)
            $digits = preg_replace('/\D+/', '', $rawPhone);
            if (strlen($digits) === 9 && str_starts_with($digits, '7')) {
                $phone = '0' . $digits;
            } elseif (strlen($digits) === 12 && str_starts_with($digits, '254')) {
                $phone = '0' . substr($digits, 3);
            } else {
                $phone = $rawPhone;
            }

            // Deduplication check by National ID or Phone within the same chama
            $exists = Borrower::where('chama_id', $chamaId)
                ->where(function ($q) use ($phone, $taxId) {
                    $q->where('contact_no', $phone);
                    if ($taxId) {
                        $q->orWhere('tax_id', $taxId);
                    }
                })
                ->exists();

            if ($exists) {
                $skippedCount++;
                $rowErrors[] = "Row {$lineNumber} ({$firstname} {$lastname}): Skipped — phone ({$phone}) or National ID ({$taxId}) already registered.";
                continue;
            }

            // Parse registration date safely (supports YYYY-MM-DD, DD/MM/YYYY, etc.)
            $regDate = now()->toDateString();
            if (!empty($record['registration_date'])) {
                try {
                    $normalizedDate = str_replace('/', '-', $record['registration_date']);
                    $regDate = \Carbon\Carbon::parse($normalizedDate)->toDateString();
                } catch (\Throwable $e) {
                    $rowErrors[] = "Row {$lineNumber} ({$firstname} {$lastname}): Invalid registration_date '{$record['registration_date']}'.";
                    continue;
                }
            }

            $status = in_array(strtolower($record['borrower_status'] ?? 'active'), ['active', 'inactive'], true)
                ? strtolower($record['borrower_status'])
                : 'active';

            Borrower::create([
                'chama_id'          => $chamaId,
                'firstname'         => $firstname,
                'middlename'        => $record['middlename'] ?: null,
                'lastname'          => $lastname,
                'contact_no'        => $phone,
                'email'             => $email,
                'tax_id'            => $taxId,
                'registration_date' => $regDate,
                'address'           => $record['address'] ?: null,
                'borrower_status'   => $status,
            ]);

            $importedCount++;
        }

        fclose($handle);

        $flash = redirect()->route('borrowers.index')
            ->with('success', "Bulk Member Import complete: {$importedCount} onboarded, {$skippedCount} duplicates skipped.");

        if (!empty($rowErrors)) {
            $flash->with('import_errors', $rowErrors);
        }

        return $flash;
    }

    
    public function edit(Borrower $borrower)
    {
        return view('borrowers.edit', compact('borrower'));
    }


    public function update(Request $request, Borrower $borrower)
    {
        $request->validate([
            'firstname'         => 'required|string|max:255',
            'lastname'          => 'required|string|max:255',
            'contact_no'        => 'required|string|max:20',
            'email'             => 'nullable|email',
            'tax_id'            => 'nullable|string|max:100',
            'registration_date' => 'nullable|date',
            'address'           => 'nullable|string',
            'borrower_status'   => 'required|string|in:active,inactive',
        ]);

        // INTERCEPT STATUS TRANSITION: Capture if an admin is shifting a user from inactive back to active
        $oldStatus = strtolower($borrower->borrower_status ?? 'active');
        $newStatus = strtolower($request->borrower_status);
        $isReactivating = ($oldStatus === 'inactive' && $newStatus === 'active');

        $borrower->update([
            'firstname'         => $request->firstname,
            'lastname'          => $request->lastname,
            'email'             => $request->email,
            'contact_no'        => $request->contact_no,
            'tax_id'            => $request->tax_id,
            'registration_date' => $request->registration_date,
            'address'           => $request->address,
            'borrower_status'   => $request->borrower_status,
        ]);

        // IF REACTIVATING: Inject a mandatory double-entry file restoration fee into their share ledgers
        if ($isReactivating) {
            $reactivationFeeCharge = 1000.00; // Flat re-onboarding levy parameter
            
            // Query their last active ledger record to map tracking row parameters
            $lastShareBalance = \App\Models\ShareLedger::where('borrower_id', $borrower->id)
                ->orderBy('id', 'desc')
                ->value('balance') ?? 0;

            \App\Models\ShareLedger::create([
                'borrower_id'      => $borrower->id,
                'transaction_type' => 'reactivation_levy',
                'description'      => "🔴 RE-ONBOARDING CHARGE: Mandatory account reactivation file restoration penalty fee posted on profiles re-activation.",
                'debit'            => $reactivationFeeCharge,
                'credit'           => 0,
                'balance'          => round($lastShareBalance - $reactivationFeeCharge, 2), // Adjusts their savings equity weight
                'transaction_date' => now()->format('Y-m-d')
            ]);
            
            /* Log an administrative trace message directly onto your security audits log
            \App\Models\AuditLog::create([
                'user_id'     => auth()->id() ?? 1,
                'action'      => 'member_reactivated_with_levy',
                'entity_type' => 'App\Models\Borrower',
                'entity_id'   => $borrower->id,
                'description' => "Account File Reopened: Reactivated group workspace profile for member ID #{$borrower->id} [{$borrower->firstname} {$borrower->lastname}]. Assessed a standard account restoration charge fee of KES " . number_format($reactivationFeeCharge, 2) . " directly to their savings ledger.",
                'ip_address'  => $request->ip()
            ]);*/
       // } else {
            /* Standard Audit Log for generic modifications
            \App\Models\AuditLog::create([
                'user_id'     => auth()->id() ?? 1,
                'action'      => 'member_particulars_updated',
                'entity_type' => 'App\Models\Borrower',
                'entity_id'   => $borrower->id,
                'description' => "Altered member registration records, demographic fields, or contact properties for profile ID #{$borrower->id} [{$borrower->firstname} {$borrower->lastname}].",
                'ip_address'  => $request->ip()
            ]);*/
        }

        return redirect()
            ->route('borrowers.index')
            ->with('success', 'Member credentials package updated successfully' . ($isReactivating ? ' and account restoration levy assessed.' : '.'));
    }



    public function destroy(Borrower $borrower)
    {
        $borrower->delete();

        /* AUTOMATED AUDIT TRAIL ENTRY: Track removal of member profile workspace row
    \App\Models\AuditLog::create([
        'user_id'     => auth()->id(),
        'action'      => 'member_profile_deleted',
        'entity_type' => 'App\Models\Borrower',
        'entity_id'   => $borrower->id,
        'description' => "Permanently deleted group membership account and transaction history references for member ID #{$borrower->id} [{$borrower->firstname} {$borrower->lastname}].",
        'ip_address'  => request()->ip()
    ]);*/

        return redirect()->route('borrowers.index')
            ->with('success', 'Borrower deleted successfully');
    }


    /*public function show($id)
    {
        $borrower = Borrower::with([

            'loans.repayments',
            'contributions',

        ])->findOrFail($id);

        /*
        |--------------------------------------------------------------------------
        | MEMBER KPIs
        |--------------------------------------------------------------------------
        *

        $totalContributions =
            $borrower->contributions->sum('amount');

        $totalLoans =
            $borrower->loans->sum('amount');

        $totalOutstanding =
            $borrower->loans->sum('balance');

        $totalRepaid =
            $borrower->loans->sum(function ($loan) {

                return $loan->repayments->sum('amount');

        });

        $activeLoans =
            $borrower->loans->whereIn('loan_status', [

                'active',
                'ongoing',
                'overdue',

            ])->count();

        $completedLoans =
            $borrower->loans
                ->where('loan_status', 'completed')
                ->count();

        $overdueLoans =
            $borrower->loans
                ->where('loan_status', 'overdue')
                ->count();

        /*
        |--------------------------------------------------------------------------
        | CREDIT ENGINE
        |--------------------------------------------------------------------------
        *

        $creditScore =
            $borrower->calculateCreditScore();

        $riskGrade =
            $borrower->riskGrade();

        /*
        |--------------------------------------------------------------------------
        | DATASETS
        |--------------------------------------------------------------------------
        *

        $loans = $borrower->loans->sortByDesc('created_at');

        $contributions = $borrower->contributions
            ->sortByDesc('created_at');

        $repayments = $borrower->loans
            ->flatMap(function ($loan) {

                return $loan->repayments;

            })
            ->sortByDesc('created_at');

        return view('borrowers.show', compact(

            'borrower',

            'totalContributions',
            'totalLoans',
            'totalOutstanding',
            'totalRepaid',

            'activeLoans',
            'completedLoans',
            'overdueLoans',

            'creditScore',
            'riskGrade',

            'loans',
            'contributions',
            'repayments',

        ));
    }*/


    public function show($id)
    {
        $borrower = Borrower::with([
            'loans.repayments',
            'contributions',
        ])->findOrFail($id);

        /*
        |--------------------------------------------------------------------------
        | MEMBER KPIs
        |--------------------------------------------------------------------------
        *
        $totalContributions = $borrower->contributions->sum('amount');
        $totalLoans = $borrower->loans->sum('amount');
        $totalOutstanding = $borrower->loans->sum('balance');

        $totalRepaid = $borrower->loans->sum(function ($loan) {
            return $loan->repayments->sum('amount');
        });

        $activeLoans = $borrower->loans->whereIn('loan_status', [
            'active',
            'ongoing',
            'overdue',
        ])->count();

        $completedLoans = $borrower->loans->where('loan_status', 'completed')->count();
        $overdueLoans = $borrower->loans->where('loan_status', 'overdue')->count();*/

        /*
        |--------------------------------------------------------------------------
        | MEMBER KPIs (🚀 UPDATED TO RESPECT INACTIVE DEACTIVATION LIFECYCLES)
        |--------------------------------------------------------------------------
        *
        // Check if this specific profile row reflects an exited membership standing
        $isExited = (strtolower($borrower->borrower_status ?? 'active') === 'inactive');

        // 🛡️ LIFECYCLE RECALCULATION: Forces current active pool values to 0 if the user has exited
        $totalContributions = $isExited ? 0.00 : $borrower->contributions->sum('amount');
        $totalLoans         = $isExited ? 0.00 : $borrower->loans->sum('amount');
        $totalOutstanding   = $isExited ? 0.00 : $borrower->loans->sum('balance');

        // Track cumulative historical repayment records (unchanged for past audit tracing lines)
        $totalRepaid = $borrower->loans->sum(function ($loan) {
            return $loan->repayments->sum('amount');
        });

        // Toggle active count states dynamically based on operational lifecycle status
        $activeLoans    = $isExited ? 0 : $borrower->loans->whereIn('loan_status', ['active', 'ongoing', 'overdue'])->count();
        $completedLoans = $borrower->loans->where('loan_status', 'completed')->count();
        $overdueLoans   = $isExited ? 0 : $borrower->loans->where('loan_status', 'overdue')->count();
        */


        /*
        |--------------------------------------------------------------------------
        | MEMBER KPIs (🚀 FIXED: ONLY COMPUTES FULLY DISBURSED/ACTIVE LIABILITIES)
        |--------------------------------------------------------------------------
        */
        $isExited = (strtolower($borrower->borrower_status ?? 'active') === 'inactive');
        $hasHistoricalExit = \App\Models\MemberExitSettlement::where('borrower_id', $borrower->id)->exists();

        if ($isExited) {
            $totalContributions = 0.00;
            $totalLoans         = 0.00;
            $totalOutstanding   = 0.00;
        } else {
            // 1. Calculate live, wallet spendable shares equity balance
            $totalContributions = \App\Models\ShareLedger::where('borrower_id', $borrower->id)->sum('credit') 
                                - \App\Models\ShareLedger::where('borrower_id', $borrower->id)->sum('debit');

            // 2. 🚀 FIXED: Only sums historical capital that has left the vault (Disbursed or Active)
            $totalLoans = $borrower->loans()
                ->where('application_status', 'approved')
                ->whereIn('loan_status', ['active', 'ongoing', 'overdue', 'completed'])
                ->sum('amount');

            // 3. 🚀 FIXED: Only counts actual outstanding running debt balances on active accounts
            $totalOutstanding = $borrower->loans()
                ->where('application_status', 'approved')
                ->whereIn('loan_status', ['active', 'ongoing', 'overdue'])
                ->sum('balance');
        }

        // Active count trackers filtered cleanly by structural states
        $activeLoans    = $isExited ? 0 : $borrower->loans()->where('application_status', 'approved')->whereIn('loan_status', ['active', 'ongoing', 'overdue'])->count();
        $completedLoans = $borrower->loans()->where('application_status', 'approved')->where('loan_status', 'completed')->count();
        $overdueLoans   = $isExited ? 0 : $borrower->loans()->where('application_status', 'approved')->where('loan_status', 'overdue')->count();


        /*
        |--------------------------------------------------------------------------
        | CREDIT ENGINE (FIXED TO USE YOUR SCORING ENGINE SERVICE)
        |--------------------------------------------------------------------------
        */
        // Call the credit scoring engine service class directly here
        $scoringEngine = app(\App\Services\CreditScoringEngineService::class);
        $creditScore = $scoringEngine->calculateScore($borrower->id);

        // Dynamic risk grade evaluation logic to feed the profile badge view card
        if ($creditScore >= 75) {
            $riskGrade = 'LOW RISK';
        } elseif ($creditScore >= 50) {
            $riskGrade = 'MEDIUM RISK';
        } else {
            $riskGrade = 'HIGH RISK';
        }

        /*
        |--------------------------------------------------------------------------
        | DATASETS
        |--------------------------------------------------------------------------
        */
        
        // 🚀 GAGGED ENGINE: Sorts newest first, then clips the collection array to exactly the top 5 rows
        $loans = $borrower->loans->sortByDesc('created_at')->take(5);
        $contributions = $borrower->contributions->sortByDesc('created_at')->take(5);

        $repayments = $borrower->loans
            ->flatMap(function ($loan) {
                return $loan->repayments;
            })
            ->sortByDesc('created_at');

        $exitAuditLog = \App\Models\MemberExitSettlement::where('borrower_id', $borrower->id)
            ->first();


        /*return view('borrowers.show', compact(
            'borrower',
            'totalContributions',
            'totalLoans',
            'totalOutstanding',
            'totalRepaid',
            'activeLoans',
            'completedLoans',
            'overdueLoans',
            'creditScore',
            'riskGrade', 
            'loans',
            'contributions',
            'repayments',
            'exitAuditLog',
        ));*/

        // Fetch the latest 5 successful repayments logged by the member
        $recentRepayments = \App\Models\Repayment::where('loan_id', function($q) use ($borrower) {
                $q->select('id')->from('loans')->where('borrower_id', $borrower->id)->limit(1);
            })
            ->where('payment_status', 'completed')
            ->latest('payment_date')
            ->take(5)
            ->get();

        // Fetch the latest 5 approved welfare claims logged against their profile
        $recentWelfareClaims = \DB::table('welfare_claims')
            ->where('borrower_id', $borrower->id)
            ->latest('created_at')
            ->take(5)
            ->get();

        return view('borrowers.show', compact(
            'borrower', 'creditScore', 'totalContributions', 'totalLoans', 
            'totalOutstanding', 'activeLoans', 'completedLoans', 'overdueLoans',
            'contributions', 'loans', 'repayments', 'exitAuditLog',
            'recentRepayments', 'recentWelfareClaims',
        ));


    }


    /**
    * Display all members ranked chronologically by their live credit rating health scores.
    */
    public function rankings()
    {
        // Fetch all active borrowers from the database
        $allBorrowers = Borrower::all();
        $scoringEngine = app(\App\Services\CreditScoringEngineService::class);

        $rankedMembers = [];

        foreach ($allBorrowers as $b) {
            $score = $scoringEngine->calculateScore($b->id);
        
            // Match the risk tiers dynamically based on their points
            if ($score >= 75) {
                $grade = 'LOW RISK';
                $color = 'emerald';
            } elseif ($score >= 50) {
                $grade = 'MEDIUM RISK';
                $color = 'amber';
            } else {
                $grade = 'HIGH RISK';
                $color = 'red';
            }

            $rankedMembers[] = (object) [
                'id'         => $b->id,
                'full_name'  => $b->firstname . ' ' . $b->lastname,
                'contact_no' => $b->contact_no ?? 'No Contact',
                'email'      => $b->email ?? 'No Email',
                'score'      => $score,
                'grade'      => $grade,
                'color'      => $color
            ];
        }

        // Sort array from highest credit score to lowest credit score
        usort($rankedMembers, function($a, $b) {
            return $b->score <=> $a->score;
        });

        return view('borrowers.rankings', compact('rankedMembers'));
    }


    /*
    * Display a comprehensive, exportable, and filterable data desk of all chama members.
    *
    public function masterRegister(Request $request)
    {
        // 🔥 FIXED: Direct permission override check using Spatie roles or your test admin account email
        $isAdmin = Auth::user()->hasRole('admin') || Auth::user()->email === 'admin@chama.test';
    
        if (!$isAdmin) {
            abort(403, 'Unauthorized registry access. Only Chama administrators can view the Master Register.');
        }

        // --- The rest of your existing data queries code remains exactly the same ---
        $query = Borrower::with(['contributions', 'loans']);
    
        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('firstname', 'like', "%{$search}%")
                ->orWhere('lastname', 'like', "%{$search}%")
                ->orWhere('contact_no', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $membersRaw = $query->latest()->get();
        $borrowers = [];

        foreach ($membersRaw as $b) {
            $borrowers[] = (object) [
                'id'                => $b->id,
                'full_name'         => $b->firstname . ' ' . $b->lastname,
                'contact_no'        => $b->contact_no,
                'email'             => $b->email ?? 'N/A',
                'total_contributed' => (float) $b->contributions->sum('amount'),
                'active_loans'      => (int) $b->loans()->whereIn('loan_status', ['active','ongoing','overdue'])->count(),
                'status'            => strtoupper($b->memberStatus() ?? 'INACTIVE'),
                'joined_date'       => $b->registration_date ? \Carbon\Carbon::parse($b->registration_date)->format('Y-m-d') : 'N/A'
            ];
        }

        return view('borrowers.master_register', compact('borrowers'));
    }*/

    
    /*    public function masterRegister(Request $request)
    {
    $isAdmin = Auth::user()->hasRole('admin') || Auth::user()->email === 'admin@chama.test';
    if (!$isAdmin) {
        abort(403, 'Unauthorized registry access.');
    }

    $query = Borrower::with(['contributions', 'loans']);

    if ($request->has('search') && $request->search != '') {
        $search = $request->search;
        $query->where(function($q) use ($search) {
            $q->where('firstname', 'like', "%{$search}%")
              ->orWhere('lastname', 'like', "%{$search}%")
              ->orWhere('contact_no', 'like', "%{$search}%")
              ->orWhere('email', 'like', "%{$search}%");
        });
    }

    $members = $query->latest()->get();
    
    // Fetch date format once to avoid repeated DB calls in the loop
    $dateFormat = \App\Models\Setting::where('key', 'date_format')->value('value') ?? 'd M Y';

    // Map to an array of arrays (cleaner for JSON)
    $borrowers = $members->map(function ($b) use ($dateFormat) {
        return [
            'id'         => $b->id,
            'firstname'  => $b->firstname,
            'lastname'   => $b->lastname,
            'full_name'  => $b->firstname . ' ' . $b->lastname,
            'email'      => $b->email ?? 'No email address logged',
            'phone'      => $b->contact_no ?? 'No contact number',
            'tax_id'     => $b->tax_id ?? 'N/A',
            'join_date'  => $b->registration_date 
                            ? \Carbon\Carbon::parse($b->registration_date)->format($dateFormat) 
                            : $b->created_at->format('d M Y'),
            'status'     => strtoupper($b->memberStatus() ?? 'ACTIVE'),
            'edit_url'   => route('borrowers.edit', $b->id),
            'show_url'   => route('borrowers.show', $b->id),
        ];
    });

    return view('borrowers.master_register', compact('borrowers'));
}*/

    /*
     * Display the Advanced Members Management Desk Workspace.
     * 🚀 FIXED: Calls the Credit Scoring Engine dynamically to update risk tags instantly!
     *
    public function masterRegister(Request $request)
    {
        $isAdmin = \Auth::user()->hasRole('admin') || \Auth::user()->email === 'admin@chama.test';
        if (!$isAdmin) {
            abort(403, 'Unauthorized registry access.');
        }

        $query = Borrower::with(['contributions', 'loans']);

        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('firstname', 'like', "%{$search}%")
                  ->orWhere('lastname', 'like', "%{$search}%")
                  ->orWhere('contact_no', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $members = $query->latest()->get();
        $dateFormat = \App\Models\Setting::where('key', 'date_format')->value('value') ?? 'd M Y';
        
        // 🚀 RESOLVE THE SCORING SERVICE LAYOUT INJECTOR ENGINE
        $scoringEngine = app(\App\Services\CreditScoringEngineService::class);

        // Map data arrays cleanly for your Alpine table display grid
        $borrowers = $members->map(function ($b) use ($dateFormat, $scoringEngine) {
            
            // 🚀 THE FIX: Calculate the live, dynamic credit score for each member row on the fly
            $liveScore = $scoringEngine->calculateScore($b->id);
            $liveGrade = $liveScore >= 75 ? 'LOW RISK' : ($liveScore >= 50 ? 'MEDIUM RISK' : 'HIGH RISK');

            return [
                'id'         => $b->id,
                'firstname'  => $b->firstname,
                'lastname'   => $b->lastname,
                'full_name'  => $b->firstname . ' ' . $b->lastname,
                'email'      => $b->email ?? 'No email address logged',
                'phone'      => $b->contact_no ?? 'No contact number',
                'tax_id'     => $b->tax_id ?? 'N/A',
                'join_date'  => $b->registration_date 
                                ? \Carbon\Carbon::parse($b->registration_date)->format($dateFormat) 
                                : $b->created_at->format('d M Y'),
                
                // Overrides old static tags with your live UI Settings values!
                'credit_status'     => "{$liveScore}/100 ({$liveGrade})", 
                // Pass down the raw table status string ('active' or 'inactive')
                'borrower_status'  => strtolower($b->borrower_status ?? 'active'),
                //'borrower_status'   => 'required|string|in:active,inactive',

                'edit_url'   => route('borrowers.edit', $b->id),
                'show_url'   => route('borrowers.show', $b->id),
            ];
        });

        return view('borrowers.master_register', compact('borrowers'));
    }*/


    public function masterRegister(Request $request)
{
    $isAdmin = \Auth::user()->hasRole('admin') || \Auth::user()->email === 'admin@chama.test';
    if (!$isAdmin) { abort(403, 'Unauthorized registry access.'); }

    $query = Borrower::with(['contributions', 'loans']);

    // Maintain your active advanced search query parameters interceptors
    if ($request->has('search') && $request->search != '') {
        $search = $request->search;
        $query->where(function($q) use ($search) {
            $q->where('firstname', 'like', "%{$search}%")
              ->orWhere('lastname', 'like', "%{$search}%")
              ->orWhere('contact_no', 'like', "%{$search}%")
              ->orWhere('email', 'like', "%{$search}%");
        });
    }

    // 🚀 STEP A: Change from flat ->get() to database-level pagination records index (10 records per page)
    $paginatedMembers = $query->latest()->paginate(10);
    
    $dateFormat = \App\Models\Setting::where('key', 'date_format')->value('value') ?? 'd M Y';
    $scoringEngine = app(\App\Services\CreditScoringEngineService::class);

    // 🚀 STEP B: Transform the paginated items array map collection wrapper smoothly
    $borrowersCollection = collect($paginatedMembers->items())->map(function ($b) use ($dateFormat, $scoringEngine) {
        $liveScore = $scoringEngine->calculateScore($b->id);
        $liveGrade = $liveScore >= 75 ? 'LOW RISK' : ($liveScore >= 50 ? 'MEDIUM RISK' : 'HIGH RISK');

        return [
            'id'               => $b->id,
            'firstname'        => $b->firstname,
            'lastname'         => $b->lastname,
            'full_name'        => $b->firstname . ' ' . $b->lastname,
            'email'            => $b->email ?? 'No email logged',
            'phone'            => $b->contact_no ?? 'No phone number',
            'tax_id'           => $b->tax_id ?? 'N/A',
            'join_date'        => $b->registration_date ? \Carbon\Carbon::parse($b->registration_date)->format($dateFormat) : $b->created_at->format('d M Y'),
            'credit_status'    => "{$liveScore}/100 ({$liveGrade})", 
            'borrower_status'  => strtolower($b->borrower_status ?? 'active'),
            'edit_url'         => route('borrowers.edit', $b->id),
            'show_url'         => route('borrowers.show', $b->id),
        ];
    });

    // 🚀 STEP C: Rebind your mapping back directly as an array element matrix match
    $borrowers = $borrowersCollection->toArray();

    // Pass the raw tracking framework instance pagination tracker tool down to view layouts
    return view('borrowers.master_register', compact('borrowers', 'paginatedMembers'));
}




    /**
    * REFACTORED: Stream a genuine, fast .PDF binary download of the membership register.
    */
    public function downloadMembersPdf(Request $request)
    {
        $query = Borrower::with(['contributions', 'loans']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('firstname', 'like', "%{$search}%")
                ->orWhere('lastname', 'like', "%{$search}%")
                ->orderBy('registration_date', 'asc');
            });
        }

        $membersRaw = $query->orderBy('registration_date', 'asc')->get();
        $borrowers = [];

        foreach ($membersRaw as $b) {
            $borrowers[] = (object) [
                'id'                => $b->id,
                'full_name'         => $b->firstname . ' ' . $b->lastname,
                'contact_no'        => $b->contact_no,
                'tax_id'        => $b->tax_id,
                'email'             => $b->email ?? 'N/A',
                'total_contributed' => (float) $b->contributions->sum('amount'),
                'active_loans'      => (int) $b->loans()->whereIn('loan_status', ['active','ongoing','overdue'])->count(),
                'status'            => strtoupper($b->memberStatus() ?? 'INACTIVE'),
                'joined_date'       => $b->registration_date ? \Carbon\Carbon::parse($b->registration_date)->format('Y-m-d') : 'N/A'
            ];
        }

        // Load layout into background wrapper engine
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('borrowers.exports.pdf_file', compact('borrowers'))
            ->setPaper('a4', 'landscape');

        /* AUTOMATED AUDIT TRAIL ENTRY: Track master roster document print exports
        \App\Models\AuditLog::create([
            'user_id'     => auth()->id(),
            'action'      => 'member_register_pdf_downloaded',
            'entity_type' => 'App\Models\Borrower',
            'entity_id'   => 0,
            'description' => "Compiled and exported a wide horizontal document layout copy of the Master Group Membership Register to a printable PDF format file.",
            'ip_address'  => $request->ip()
        ]);*/

        return $pdf->download('Chama_Master_Membership_Register_' . date('Y-m-d') . '.pdf');
    }

}
