<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\WelfareClaim;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Borrower;
use App\Models\InsuranceLedger;
use App\Models\AuditLog;

class WelfareClaimController extends Controller
{
    /*
     * Show the claim submission form and historical list.
     *
    public function index()
    {
        // 1. Fetch all members from your actual 'borrowers' database table in alphabetical order
        $members = Borrower::orderBy('firstname', 'asc')->get();

        // 2. Check permissions via Spatie Roles package or your direct test account email
        $isAdmin = Auth::user()->hasRole('admin') || Auth::user()->email === 'admin@chama.test';

        // 3. Admin sees all claims mapped out. Regular user only sees theirs.
        $claims = $isAdmin 
            ? WelfareClaim::with('member')->latest()->get()
            : WelfareClaim::where('member_id', Auth::id())->latest()->get();

        return view('welfare.index', compact('claims', 'members'));
    }*/

    /**
     * Show the claim submission form and historical list.
     */
    public function index()
    {
        // 1. Fetch all members from your actual 'borrowers' database table in alphabetical order
        $members = Borrower::orderBy('firstname', 'asc')->get();

        // 2. Check permissions via Spatie Roles package or your direct test account email
        $isAdmin = Auth::user()->hasRole('admin') || Auth::user()->email === 'admin@chama.test';

        // 3. Admin sees all claims mapped out. Regular user only sees theirs mapped via borrower profile.
        if ($isAdmin) {
            //$claims = WelfareClaim::with('member')->latest()->get();
            $claims = WelfareClaim::with('member')->latest()->paginate(5);
        } else {
            // Locate the borrower record explicitly matching the authenticated user's email address
            $borrowerId = Borrower::where('email', Auth::user()->email)->value('id') ?? 0;
            $claims = WelfareClaim::with('member')->where('member_id', $borrowerId)->latest()->paginate(5);
        }

        return view('welfare.index', compact('claims', 'members'));
    }


    /*
     * Store a newly submitted welfare claim in the database and audit-log it.
     *
    public function store(Request $request)
    {
        $rules = [
            'claim_type' => 'required|string|in:bereavement,wedding,graduation,medical_emergency,other',
            'amount_requested' => 'required|numeric|min:1',
            'description' => 'required|string|max:1000',
            'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ];

        $isAdmin = Auth::user()->hasRole('admin') || Auth::user()->email === 'admin@chama.test';

        // If you are logged in as admin, require choosing an active borrower profile link
        if ($isAdmin) {
            $rules['member_id'] = 'required|exists:borrowers,id';
        }

        $request->validate($rules);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('welfare_attachments', 'public');
        }

        // Create the core welfare transaction claim row entry record
        $claim = WelfareClaim::create([
            'member_id'        => $isAdmin ? $request->member_id : Auth::id(),
            'claim_type'       => $request->claim_type,
            'amount_requested' => $request->amount_requested,
            'description'      => $request->description,
            'attachment_path'  => $attachmentPath,
            'status'           => 'pending',
        ]);

        // 🔥 AUTOMATED AUDIT TRAIL ENTRY: Record initial claim submission instantly
        AuditLog::create([
            'user_id'     => Auth::id(),
            'action'      => 'welfare_applied',
            'entity_type' => 'App\Models\WelfareClaim',
            'entity_id'   => $claim->id,
            'description' => "Registered a new welfare claim application #" . $claim->id . " for " . ($claim->member ? $claim->member->firstname . ' ' . $claim->member->lastname : 'Member') . ". Category: [" . strtoupper(str_replace('_', ' ', $claim->claim_type)) . "] | Requested Amount: KES " . number_format($claim->amount_requested, 2),
            'ip_address'  => $request->ip()
        ]);

        return redirect()->back()->with('success', 'Welfare transaction has been successfully registered and tracked.');
    }*/

    /**
     * Store a newly submitted welfare claim in the database and audit-log it.
     */
    public function store(Request $request)
    {
        $rules = [
            'claim_type' => 'required|string|in:bereavement,wedding,graduation,medical_emergency,other',
            'amount_requested' => 'required|numeric|min:1',
            'description' => 'required|string|max:1000',
            'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ];

        $isAdmin = Auth::user()->hasRole('admin') || Auth::user()->email === 'admin@chama.test';

        // If you are logged in as admin, require choosing an active borrower profile link
        if ($isAdmin) {
            $rules['member_id'] = 'required|exists:borrowers,id';
        }

        $request->validate($rules);

        // Determine target member row identifier based on permission roles
        if ($isAdmin) {
            $targetMemberId = $request->member_id;
        } else {
            $targetMemberId = Borrower::where('email', Auth::user()->email)->value('id');
            if (!$targetMemberId) {
                return redirect()->back()->with('error', '🛑 Application Blocked: Your user login profile is not connected to a standard Chama Member record entry.');
            }
        }

        // 🛡️ LIFECYCLE RESTRUCTURING GUARD: Hard stop if profile is terminated or inactive
        $member = Borrower::findOrFail($targetMemberId);
        if (strtolower($member->borrower_status ?? 'active') === 'inactive') {
            return redirect()->back()
                ->withInput()
                ->with('error', "🛑 Access Violations: Member [{$member->firstname} {$member->lastname}] has exited the group or is marked as INACTIVE. Closed accounts are barred from drawing welfare pool distributions.");
        }

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('welfare_attachments', 'public');
        }

        // Create the core welfare transaction claim row entry record
        $claim = WelfareClaim::create([
            'member_id'        => $targetMemberId,
            'claim_type'       => $request->claim_type,
            'amount_requested' => $request->amount_requested,
            'description'      => $request->description,
            'attachment_path'  => $attachmentPath,
            'status'           => 'pending',
        ]);

        /* 🔥 AUTOMATED AUDIT TRAIL ENTRY: Record initial claim submission instantly
        AuditLog::create([
            'user_id'     => Auth::id(),
            'action'      => 'welfare_applied',
            'entity_type' => 'App\Models\WelfareClaim',
            'entity_id'   => $claim->id,
            'description' => "Registered a new welfare claim application #" . $claim->id . " for " . ($claim->member ? $claim->member->firstname . ' ' . $claim->member->lastname : 'Member') . ". Category: [" . strtoupper(str_replace('_', ' ', $claim->claim_type)) . "] | Requested Amount: KES " . number_format($claim->amount_requested, 2),
            'ip_address'  => $request->ip()
        ]);*/

        return redirect()->back()->with('success', 'Welfare transaction has been successfully registered and tracked.');
    }



    /**
     * Show a dedicated review screen for a single welfare claim application.
     */
    public function review($id)
    {
        $isAdmin = Auth::user()->hasRole('admin') || Auth::user()->email === 'admin@chama.test';
        if (!$isAdmin) {
            abort(403, 'Unauthorized. Only admins can review welfare applications.');
        }

        $claim = WelfareClaim::with('member')->findOrFail($id);
        return view('welfare.review', compact('claim'));
    }

    /**
     * Process the final decision (Approve/Reject) on a welfare application with adjustment triggers.
     */
    public function decide(Request $request, $id)
    {
        $isAdmin = Auth::user()->hasRole('admin') || Auth::user()->email === 'admin@chama.test';
        if (!$isAdmin) {
            abort(403, 'Unauthorized.');
        }

        $action = $request->input('status') ?? $request->input('action'); 

        $claim = WelfareClaim::with('member')->findOrFail($id);

        // 🛡️ SECURITY SHIELD: Re-verify profile standing before dispersing approved vault reserves
        if ($claim->member && strtolower($claim->member->borrower_status ?? 'active') === 'inactive') {
            return redirect()->route('welfare.index')
                ->with('error', '🛑 Process Aborted: This claim is attached to an inactive or exited profile roll. Capital pool allocations cannot be authorized.');
        }

        if ($action === 'approve') $action = 'approved';
        if ($action === 'reject') $action = 'rejected';

        $request->validate([
            'amount_approved'  => 'required_if:action,approve|required_if:status,approved|numeric|min:0',
            'rejection_reason' => 'required_if:action,reject|required_if:status,rejected|nullable|string|max:500',
            'review_notes'     => 'nullable|string|max:500'
        ]);

        $claim = WelfareClaim::with('member')->findOrFail($id);

        if ($action === 'approved') {
            $approvedAmount = $request->input('amount_approved') ?? $claim->amount_requested;

            /*
            |--------------------------------------------------------------------------
            | LIQUIDITY GUARDRAIL: CHCK AVAILABLE INSURANCE FUND RESERVES POOL
            |--------------------------------------------------------------------------
            */
            // Calculate the exact live net cash remaining inside your emergency social fund pool
            $grossWelfareCollections = \App\Models\InsuranceLedger::sum('credit');
            $totalWelfarePayouts = \App\Models\WelfareClaim::where('status', 'approved')->sum('amount_approved');
            $netAvailableInsuranceReserve = $grossWelfareCollections - $totalWelfarePayouts;

            // Block the operation if the committee tries to pay out more than what is available
            if ($approvedAmount > $netAvailableInsuranceReserve) {
                $currencySymbol = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';
                
                return redirect()->back()
                    ->withInput()
                    ->with('error', "⚠️ Insufficient Reserves Pool: The approved payout of {$currencySymbol} " . number_format($approvedAmount, 2) . " exceeds the current net available cash inside the Social Welfare Fund. Available balance: {$currencySymbol} " . number_format($netAvailableInsuranceReserve, 2) . ". Please adjust the approved amount.");
            }

            $isAdjusted = (float)$approvedAmount !== (float)$claim->amount_requested;

            $claim->update([
                'status'          => 'approved',
                'amount_approved' => $approvedAmount,
                'description'     => $claim->description . ($request->review_notes ? ' | Review Notes: ' . $request->review_notes : ''),
                'reviewed_by'     => Auth::id(),
                'reviewed_at'     => now(),
            ]);

            // Log payout to your active ledger pool table
            InsuranceLedger::create([
                'borrower_id'      => $claim->member_id, 
                'transaction_date' => now()->format('Y-m-d'),
                'description'      => 'Welfare Payout Approved: ' . ucfirst(str_replace('_', ' ', $claim->claim_type)),
                'debit'            => $approvedAmount, 
                'credit'           => 0,
                'chama_id'         => $claim->member ? $claim->member->chama_id : 1, 
            ]);

            // ==========================================================================
            // ⚖️ MASTER DOUBLE-ENTRY INTEGRATION: DEDUCT CASH FROM LOAN_RESERVES
            // ==========================================================================
            // This physically records the cash withdrawal from your vault reserves till [source: 2]
            /*$lastVaultReserveBalance = \DB::table('loan_reserves')->orderBy('id', 'desc')->value('balance') ?? 0;
            
            \DB::table('loan_reserves')->insert([
                'loan_id'          => null,
                'repayment_id'     => null,
                'type'             => 'drawdown', // Matches your outflows calculation parameters [source: 2]
                'transaction_code' => 'WELFARE-PAY-' . $claim->id . '-' . date('Ymd'),
                'description'      => "🔴 OPERATIONAL OUTFLOW: Disbursed approved welfare claim emergency social protection cash to member [" . ($claim->member ? $claim->member->firstname . ' ' . $claim->member->lastname : 'Member') . "].",
                'debit'            => $approvedAmount, // Outflow debit value amount
                'credit'           => 0,
                'balance'          => round($lastVaultReserveBalance - $approvedAmount, 2), // Drops real vault till reserves on disk [source: 2]
                'user_id'          => \Auth::id() ?? 1,
                'created_at'       => now(),
                'updated_at'       => now()
            ]);*/

            /* ⚖️ MASTER DOUBLE-ENTRY INTEGRATION: DEDUCT CASH FROM CENTRAL VAULT
            $lastCentralVaultBalance = round(
                \DB::table('loan_reserves')->where('vault', 'central_vault')->sum('credit')
                - \DB::table('loan_reserves')->where('vault', 'central_vault')->sum('debit'),
                2
            );
            
            \DB::table('loan_reserves')->insert([
                'vault'            => 'central_vault',
                'loan_id'          => null,
                'repayment_id'     => null,
                'type'             => 'drawdown',
                'transaction_code' => 'WELFARE-PAY-' . $claim->id . '-' . date('Ymd'),
                'description'      => "🔴 OPERATIONAL OUTFLOW: Disbursed approved welfare claim emergency social protection cash to member [" . ($claim->member ? $claim->member->firstname . ' ' . $claim->member->lastname : 'Member') . "].",
                'debit'            => $approvedAmount,
                'credit'           => 0,
                'balance'          => round($lastCentralVaultBalance - $approvedAmount, 2),
                'user_id'          => \Auth::id() ?? 1,
                'created_at'       => now(),
                'updated_at'       => now()
            ]);*/

            // ⚖️ MASTER DOUBLE-ENTRY INTEGRATION: DEDUCT CASH FROM CENTRAL VAULT
            $lastCentralVaultBalance = \DB::table('central_vault_ledgers')->orderBy('id', 'desc')->value('balance') ?? 0;
            
            \DB::table('central_vault_ledgers')->insert([
                'type'             => 'welfare_payout',
                'transaction_code' => 'WELFARE-PAY-' . $claim->id . '-' . date('Ymd'),
                'description'      => "🔴 WELFARE PAYOUT: Disbursed approved welfare claim to member [" . ($claim->member ? $claim->member->firstname . ' ' . $claim->member->lastname : 'Member') . "].",
                'debit'            => $approvedAmount,
                'credit'           => 0,
                'balance'          => round($lastCentralVaultBalance - $approvedAmount, 2),
                'user_id'          => \Auth::id() ?? 1,
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);

            // Determine if we should throw an alternative adjustment narrative description
            if ($isAdjusted) {
                /* 🔥 AUTOMATED AUDIT TRAIL ENTRY: Amount was adjusted by committee
                AuditLog::create([
                    'user_id'     => Auth::id(),
                    'action'      => 'welfare_adjusted',
                    'entity_type' => 'App\Models\WelfareClaim',
                    'entity_id'   => $claim->id,
                    'description' => "Approved welfare claim #" . $claim->id . " with variance modifications. Payout figure adjusted from requested KES " . number_format($claim->amount_requested, 2) . " down to approved KES " . number_format($approvedAmount, 2) . " for member " . ($claim->member ? $claim->member->firstname . ' ' . $claim->member->lastname : 'Member') . ".",
                    'ip_address'  => $request->ip()
                ]);
            } else {
                // Regular Approval record entry
                AuditLog::create([
                    'user_id'     => Auth::id(),
                    'action'      => 'welfare_approved',
                    'entity_type' => 'App\Models\WelfareClaim',
                    'entity_id'   => $claim->id,
                    'description' => "Approved welfare claim #{$claim->id} for " . ($claim->member ? $claim->member->firstname . ' ' . $claim->member->lastname : 'Member') . " amounting to KES " . number_format($approvedAmount, 2),
                    'ip_address'  => $request->ip()
                ]);*/
            }

            $statusMessage = 'Welfare claim has been successfully approved and logged to the ledger.';
        } else {
            $reason = $request->input('rejection_reason') ?? 'Declined by committee review.';

            $claim->update([
                'status'           => 'rejected',
                'amount_approved'  => 0.00,
                'rejection_reason' => $reason,
                'reviewed_by'      => Auth::id(),
                'reviewed_at'      => now(),
            ]);

            /*AuditLog::create([
                'user_id'     => Auth::id(),
                'action'      => 'welfare_rejected',
                'entity_type' => 'App\Models\WelfareClaim',
                'entity_id'   => $claim->id,
                'description' => "Rejected welfare claim #{$claim->id}. Reason: {$reason}",
                'ip_address'  => $request->ip()
            ]);*/

            $statusMessage = 'Welfare claim has been officially declined.';
        }

        return $request->has('status') 
            ? redirect()->route('welfare.index')->with('success', $statusMessage)
            : redirect()->back()->with('success', $statusMessage);
        }

    /*
     * Display historical security tracking logs of admin decisions.
     *
    public function auditLogs(Request $request)
    {
        if (!Auth::user()->hasRole('admin') && Auth::user()->email !== 'admin@chama.test') {
            abort(403, 'Unauthorized registry access.');
        }

        $logs = \DB::table('audit_logs')
            ->leftJoin('users', 'audit_logs.user_id', '=', 'users.id')
            ->select('audit_logs.*', 'users.name as admin_name', 'users.email as admin_email')
            ->whereIn('audit_logs.action', [
                'welfare_applied', 'welfare_approved', 'welfare_adjusted', 'welfare_rejected', 
                'loan_applied', 'loan_approved', 'loan_rejected', 'loan_disbursed',
                'contribution_logged', 'repayment_made',
                'user_login', 'user_logout'
            ])
            ->orderBy('audit_logs.created_at', 'desc')
            ->get();

        return view('welfare.audit_logs', compact('logs'));
    }*/


    /*
     * Display historical security tracking logs of admin decisions.
     *
    public function auditLogs(Request $request)
    {
        if (!Auth::user()->hasRole('admin') && Auth::user()->email !== 'admin@chama.test') {
            abort(403, 'Unauthorized registry access.');
        }

        $logs = \DB::table('audit_logs')
            ->leftJoin('users', 'audit_logs.user_id', '=', 'users.id')
            ->select('audit_logs.*', 'users.name as admin_name', 'users.email as admin_email')
            ->whereIn('audit_logs.action', [
                // Welfare Actions Lifecycle
                'welfare_applied', 'welfare_approved', 'welfare_adjusted', 'welfare_rejected', 
                
                // Credit Framework Lifecycle
                'loan_applied', 'loan_approved', 'loan_rejected', 'loan_disbursed', 'loan_application_amended', 'approved_loan_modified',
                
                // Capital Deposits & Recoveries
                'contribution_logged', 'contribution_entry_altered', 'contribution_entry_deleted', 'repayment_made',
                
                // 🔥 NEW SYSTEM SLUGS ADDED TO CLEAR INCONSISTENCIES:
                'user_operator_created', 'user_operator_updated', 'user_operator_deleted',
                'member_registered', 'member_particulars_updated', 'member_profile_deleted', 'member_register_pdf_downloaded',
                'database_backup_downloaded', 'general_ledger_spreadsheet_downloaded', 'general_ledger_pdf_downloaded',
                'savings_report_pdf_downloaded', 'report_exported',
                
                // Base Session Slugs
                'user_login', 'user_logout', 'rule_created', 'rule_updated'
            ])
            ->orderBy('audit_logs.created_at', 'desc')
            ->get();

        return view('welfare.audit_logs', compact('logs'));
    }*/

    /*
     * Display historical security tracking logs of admin decisions.
     *
    public function auditLogs(Request $request)
    {
        if (!Auth::user()->hasRole('admin') && Auth::user()->email !== 'admin@chama.test') {
            abort(403, 'Unauthorized registry access.');
        }

        $logs = \DB::table('audit_logs')
            ->leftJoin('users', 'audit_logs.user_id', '=', 'users.id')
            ->select('audit_logs.*', 'users.name as admin_name', 'users.email as admin_email')
            ->whereIn('audit_logs.action', [
                // Welfare Actions Lifecycle
                'welfare_applied', 'welfare_approved', 'welfare_adjusted', 'welfare_rejected', 
                
                // Credit Framework Lifecycle
                'loan_applied', 'loan_approved', 'loan_rejected', 'loan_disbursed', 'loan_application_amended', 'approved_loan_modified',
                
                // CAPITAL RESERVE LOGGING SLUGS INCLUDED HERE:
                'reserve_capital_injected', 'reserve_revenue_harvested',
                
                // Capital Deposits & Recoveries
                'contribution_logged', 'contribution_entry_altered', 'contribution_entry_deleted', 'repayment_made',
                
                // Base Session Slugs
                'user_login', 'user_logout', 'rule_created', 'rule_updated'
            ])
            ->orderBy('audit_logs.created_at', 'desc')
            ->get();

        return view('welfare.audit_logs', compact('logs'));
    }*/

  
    /**
    * Render printable paper voucher receipt invoice layout views.
    */
    public function receipt($id)
    {
        // Fetch claim along with its associated parent member profile records
        $claim = WelfareClaim::with('member', 'reviewer')->findOrFail($id);
    
        // Check admin permissions using Spatie role framework or direct email verification
        $isAdmin = Auth::user()->hasRole('admin') || Auth::user()->email === 'admin@chama.test';
    
        // If they aren't an admin, we check if they are the borrower linked to the claim
        // We can check if the logged-in user's email matches the borrower's email profile record
        if (!$isAdmin) {
            $userEmail = Auth::user()->email;
            $borrowerEmail = $claim->member ? $claim->member->email : null;

            if (!$borrowerEmail || $userEmail !== $borrowerEmail) {
                abort(403, 'Unauthorized access. You do not have permission to view this receipt.');
            }
        }

        return view('welfare.receipt', compact('claim'));
    }

    /*
    * Export Financial Audit Logs into your configured Excel format.
    *
    public function exportAuditExcel(Request $request)
    {
        // Build the query and grab active admin logs matching your trace schema
        /*$query = \App\Models\AuditLog::leftJoin('users', 'audit_logs.user_id', '=', 'users.id')
        ->select('audit_logs.*', 'users.name as admin_name', 'users.email as admin_email')
        ->whereIn('audit_logs.action', [
            'welfare_applied', 'welfare_approved', 'welfare_adjusted', 'welfare_rejected', 
            'loan_applied', 'loan_approved', 'loan_rejected', 'loan_disbursed', 
            'contribution_logged', 'repayment_made', 
            'user_login', 'user_logout', 'rule_created', 'rule_updated'
        ]);*/

        /* Build the query and grab active admin logs matching your trace schema
        $query = \App\Models\AuditLog::leftJoin('users', 'audit_logs.user_id', '=', 'users.id')
            ->select('audit_logs.*', 'users.name as admin_name', 'users.email as admin_email')
            ->whereIn('audit_logs.action', [
                'welfare_applied', 'welfare_approved', 'welfare_adjusted', 'welfare_rejected', 
                'loan_applied', 'loan_approved', 'loan_rejected', 'loan_disbursed', 'loan_application_amended', 'approved_loan_modified',
                'contribution_logged', 'contribution_entry_altered', 'contribution_entry_deleted', 'repayment_made',
                'user_operator_created', 'user_operator_updated', 'user_operator_deleted',
                'member_registered', 'member_particulars_updated', 'member_profile_deleted', 'member_register_pdf_downloaded',
                'database_backup_downloaded', 'general_ledger_spreadsheet_downloaded', 'general_ledger_pdf_downloaded',
                'savings_report_pdf_downloaded', 'report_exported',
                'user_login', 'user_logout', 'rule_created', 'rule_updated'
            ]);


        // Reapply your text filter parameters if active
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('audit_logs.description', 'like', "%{$search}%")
                ->orWhere('users.name', 'like', "%{$search}%");
            });
        }

        $logs = $query->orderBy('audit_logs.created_at', 'desc')->get();

        return response()->streamDownload(function () use ($logs) {
            echo view('financials.exports.audit_excel', compact('logs'))->render();
        }, 'Chama_Financial_Audit_Trail_' . date('Y-m-d') . '.xls', [
            'Content-Type' => 'application/vnd.ms-excel',
            'Cache-Control' => 'max-age=0'
        ]);
    }*/



    /*
    * Streams a dynamic, genuine .PDF file directly into your local Downloads folder.
    *
    public function downloadAuditPdf(Request $request)
    {
        // 1. Fetch your active logs dataset matching your database filters
        /*$query = \App\Models\AuditLog::leftJoin('users', 'audit_logs.user_id', '=', 'users.id')
            ->select('audit_logs.*', 'users.name as admin_name', 'users.email as admin_email')
            ->whereIn('audit_logs.action', [
                'welfare_applied', 'welfare_approved', 'welfare_adjusted', 'welfare_rejected', 
                'loan_applied', 'loan_approved', 'loan_rejected', 'loan_disbursed', 
                'contribution_logged', 'repayment_made', 
                'user_login', 'user_logout', 'rule_created', 'rule_updated'
            ]);*/
        /* 1. Fetch your active logs dataset matching your database filters
        $query = \App\Models\AuditLog::leftJoin('users', 'audit_logs.user_id', '=', 'users.id')
            ->select('audit_logs.*', 'users.name as admin_name', 'users.email as admin_email')
            ->whereIn('audit_logs.action', [
                'welfare_applied', 'welfare_approved', 'welfare_adjusted', 'welfare_rejected', 
                'loan_applied', 'loan_approved', 'loan_rejected', 'loan_disbursed', 'loan_application_amended', 'approved_loan_modified',
                'contribution_logged', 'contribution_entry_altered', 'contribution_entry_deleted', 'repayment_made',
                'user_operator_created', 'user_operator_updated', 'user_operator_deleted',
                'member_registered', 'member_particulars_updated', 'member_profile_deleted', 'member_register_pdf_downloaded',
                'database_backup_downloaded', 'general_ledger_spreadsheet_downloaded', 'general_ledger_pdf_downloaded',
                'savings_report_pdf_downloaded', 'report_exported',
                'user_login', 'user_logout', 'rule_created', 'rule_updated'
            ]);


        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('audit_logs.description', 'like', "%{$search}%")
                ->orWhere('users.name', 'like', "%{$search}%");
            });
        }

        $logs = $query->orderBy('audit_logs.created_at', 'desc')->get();

        // 2. Load the view directly into the background PDF compilation engine
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('financials.exports.audit_pdf_file', compact('logs'))
            ->setPaper('a4', 'landscape'); // Locked to professional landscape paper size

        // 3. Instant download drop straight to your local downloads directory
        return $pdf->download('Chama_Financial_Audit_Report_' . date('Y-m-d') . '.pdf');
    }*/

}

