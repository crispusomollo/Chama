<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Borrower;
use App\Models\Deni;
use App\Models\Malipo;
use App\Models\SystemRule;
use App\Models\ShareLedger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class DeniController extends Controller
{
    /**
     * 📊 METHOD 1: Display the primary Deni Portal Control Workspace Index Register.
     */
    public function index()
    {
        $deniApplications = Deni::with('member')->latest()->paginate(10);
        
        // Calculate basic portfolio overview metrics for dashboard headers
        $totalActiveDebt = Deni::where('deni_status', 'active')->sum('outstanding_balance');
        $pendingApprovalsCount = Deni::where('approval_status', 'pending')->count();
        $vaultBalance = DB::table('loan_reserves')->orderBy('id', 'desc')->value('balance') ?? 0.00;

        return view('deni.index', compact('deniApplications', 'totalActiveDebt', 'pendingApprovalsCount', 'vaultBalance'));
    }

    /**
     * 📝 METHOD 2: Render the Loan Application Intake View Form.
     */
    public function create()
    {
        // Fetch active members to populate your form dropdown selector
        $members = Borrower::where('borrower_status', 'active')->get();
        
        // Calculate live max capacity limits for each member to map onto frontend data markers
        foreach ($members as $member) {
            $netShares = ShareLedger::where('borrower_id', $member->id)->sum('credit') 
                       - ShareLedger::where('borrower_id', $member->id)->sum('debit');
            $activeRule = SystemRule::where('active', true)->first();
            $multiplier = $activeRule ? (int)$activeRule->loan_multiplier : 3;
            $member->max_borrowing_limit = max(0, $netShares * $multiplier);
        }

        return view('deni.create', compact('members'));
    }

    /**
     * 💾 METHOD 3: Validate and record a newly drafted loan request application.
     */
    public function store(Request $request)
    {
        $request->validate([
            'borrower_id'             => 'required|exists:borrowers,id',
            'amount_requested'        => 'required|numeric|min:1',
            'repayment_period_months' => 'required|integer|min:1|max:12',
            'application_date'        => 'required|date',
            'credit_officer_notes'    => 'nullable|string|max:1000'
        ]);

        $borrower = Borrower::findOrFail($request->borrower_id);

        // 🛡️ RISK GUARDRAIL A: Block requests targeting inactive profiles
        if (strtolower($borrower->borrower_status ?? 'active') === 'inactive') {
            return redirect()->back()->withInput()->with('error', "🛑 Operational Risk Block: Member profile has been deactivated.");
        }

        // 🛡️ RISK GUARDRAIL B: Block if the member currently carries a running active loan liability
        $hasRunningDebt = Deni::where('borrower_id', $request->borrower_id)
            ->whereIn('deni_status', ['active', 'default_overdue'])
            ->exists();
        if ($hasRunningDebt) {
            return redirect()->back()->withInput()->with('error', "⚠️ Compliance Roadblock: Member already has an active running loan contract balance on file.");
        }

        // 🛡️ RISK GUARDRAIL C: Enforce strict 3x savings rule multiplier checks
        $netShares = ShareLedger::where('borrower_id', $request->borrower_id)->sum('credit') 
                   - ShareLedger::where('borrower_id', $request->borrower_id)->sum('debit');
        $activeRule = SystemRule::where('active', true)->first();
        $multiplier = $activeRule ? (int)$activeRule->loan_multiplier : 3;
        $maxLimit = $netShares * $multiplier;

        if ($request->amount_requested > $maxLimit) {
            return redirect()->back()->withInput()->with('error', "❌ Over-Limit Exception: Requested amount exceeds the member's borrowing capacity of KES " . number_format($maxLimit, 2) . " based on the 3x savings rule.");
        }

        Deni::create([
            'borrower_id'             => $request->borrower_id,
            'amount_requested'        => $request->amount_requested,
            'repayment_period_months' => $request->repayment_period_months,
            'approval_status'         => 'pending',
            'deni_status'             => 'not_disbursed',
            'application_date'        => $request->application_date,
            'credit_officer_notes'    => $request->credit_officer_notes
        ]);

        return redirect()->route('deni.index')->with('success', '✨ Loan application submitted for board review successfully.');
    }

    /**
     * 🏛️ METHOD 4: Authorize and approve a pending loan application.
     */
    public function approve($id)
    {
        $deni = Deni::findOrFail($id);
        $deni->update([
            'approval_status'       => 'approved',
            'authorized_by_user_id' => \Auth::id() ?? 1
        ]);

        return redirect()->route('deni.index')->with('success', '✅ Credit contract status successfully upgraded to APPROVED.');
    }

    /**
     * 💵 METHOD 5: Process cash payout disbursement (Master Central Vault Drawdown Outflow).
     */
    public function disburse(Request $request, $id)
    {
        $deni = Deni::findOrFail($id);
        
        if ($deni->approval_status !== 'approved' || $deni->deni_status !== 'not_disbursed') {
            return redirect()->back()->with('error', '🛑 Workflow Conflict: This contract cannot be disbursed.');
        }

        $vaultBalance = DB::table('loan_reserves')->orderBy('id', 'desc')->value('balance') ?? 0.00;
        if ($deni->amount_requested > $vaultBalance) {
            return redirect()->back()->with('error', '⚠️ Liquidity Shortage: Payout exceeds available funds inside the central cash reserve vault.');
        }

        return DB::transaction(function () use ($deni, $vaultBalance) {
            $interestRate = 8.00; // Foundational interest percentage parameter
            $interestAccrued = ($deni->amount_requested * $interestRate) / 100;
            $totalPayable = $deni->amount_requested + $interestAccrued;
            $monthlyInstallment = $totalPayable / $deni->repayment_period_months;
            
            $disbursedDate = Carbon::today();
            $maturityDate = Carbon::today()->addMonths($deni->repayment_period_months);

            // Update master Deni tracking variables
            $deni->update([
                'principal_disbursed' => $deni->amount_requested,
                'interest_accrued'    => $interestAccrued,
                'total_payable'       => $totalPayable,
                'outstanding_balance' => $totalPayable,
                'deni_status'         => 'active',
                'disbursed_at_date'   => $disbursedDate->format('Y-m-d'),
                'maturity_date'       => $maturityDate->format('Y-m-d'),
                'monthly_installment' => $monthlyInstallment
            ]);

            // 🚀 CO-INTEGRATION DEBIT OUTFLOW: Extract cash straight from the master loan reserve vault
            DB::table('loan_reserves')->insert([
                'loan_id'          => null,
                'repayment_id'     => null,
                'type'             => 'disbursement',
                'transaction_code' => 'DSB-DENI-' . $deni->id . '-' . rand(10, 99),
                'description'      => "🔴 CASH OUTFLOW: Disbursed approved loan principal capital out of reserves to member: [{$deni->member->firstname} {$deni->member->lastname}].",
                'debit'            => $deni->amount_requested,
                'credit'           => 0,
                'balance'          => round($vaultBalance - $deni->amount_requested, 2), // Decrements central liquidity metrics
                'user_id'          => \Auth::id() ?? 1,
                'created_at'       => now(),
                'updated_at'       => now()
            ]);

            return redirect()->route('deni.index')->with('success', '💵 Capital principal successfully wired out from central reserves. Contract status is now ACTIVE.');
        });
    }

    /**
     * 📥 METHOD 6: Render the Malipo Repayments Receipt Form Terminal.
     */
    public function createMalipo()
    {
        $activeLoans = Deni::with('member')->where('deni_status', 'active')->get();
        return view('deni.malipo', compact('activeLoans'));
    }

    /**
     * 🏛️ METHOD 7: Validate and record an incoming Malipo cash installment (Vault Revenue Collection Inflow).
     */
    public function storeMalipo(Request $request)
    {
        $request->validate([
            'deni_id'                    => 'required|exists:deni_applications,id',
            'amount_paid'                => 'required|numeric|min:1',
            'payment_date'               => 'required|date',
            'malipo_channel'             => 'required|string|in:mpesa,bank_wire,cash',
            'transaction_reference_code' => 'required|string|unique:malipo_records,transaction_reference_code',
            'particulars_notes'          => 'nullable|string|max:500'
        ]);

        $deni = Deni::findOrFail($request->deni_id);

        return DB::transaction(function () use ($request, $deni) {
            
            $malipo = Malipo::create([
                'deni_id'                    => $request->deni_id,
                'amount_paid'                => $request->amount_paid,
                'payment_date'               => $request->payment_date,
                'malipo_channel'             => $request->malipo_channel,
                'transaction_reference_code' => strtoupper($request->transaction_reference_code),
                'particulars_notes'          => $request->particulars_notes,
                'received_by_user_id'        => \Auth::id() ?? 1
            ]);

                        // Reduce remaining liability balances on disk rows
            $newBalance = max(0, $deni->outstanding_balance - $request->amount_paid);
            $newStatus = ($newBalance <= 0) ? 'settled' : $deni->deni_status;

            $deni->update([
                'outstanding_balance' => $newBalance,
                'deni_status'         => $newStatus
            ]);

            // 🚀 CO-INTEGRATION REVENUE INFLOW: Credit cash back straight to your central vault reserves
            $lastVaultBalance = DB::table('loan_reserves')->orderBy('id', 'desc')->value('balance') ?? 0.00;
            DB::table('loan_reserves')->insert([
                'loan_id'          => null,
                'repayment_id'     => null,
                'type'             => 'repayment_collection',
                'transaction_code' => strtoupper($request->transaction_reference_code),
                'description'      => "🟢 CASH INFLOW COLLECTION: Logged Malipo payment installment received from member [{$deni->member->firstname} {$deni->member->lastname}].",
                'debit'            => 0,
                'credit'           => $request->amount_paid,
                'balance'          => round($lastVaultBalance + $request->amount_paid, 2), // Increments central cash pool natively
                'user_id'          => \Auth::id() ?? 1,
                'created_at'       => now(),
                'updated_at'       => now()
            ]);

            return redirect()->route('deni.index')->with('success', '✨ Malipo transaction successfully committed. Central reserves cash books reconciled automatically.');
        });
    }
} // 🚀 Final closing bracket of DeniController

