<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Borrower;
use App\Models\Loan;
use App\Models\ShareLedger;
use App\Models\InsuranceLedger;
use App\Models\MemberExitSettlement;
use App\Models\AuditLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class MemberExitController extends Controller
{
    
    /*
     * 🔍 Method 1: Serves the initial balance preview statement block layout.
     *
    public function preview($id)
    {
        $member = Borrower::findOrFail($id);

        // 1. Calculate individual live positive asset balances (Floored at 0)
        $netSharesCalc = ShareLedger::where('borrower_id', $id)->sum('credit') 
                         - ShareLedger::where('borrower_id', $id)->sum('debit');
        $totalSharesWithdrawn = max(0, $netSharesCalc);

        $netInsuranceCalc = InsuranceLedger::where('borrower_id', $id)->sum('credit') 
                             - InsuranceLedger::where('borrower_id', $id)->sum('debit');
        $totalInsuranceWithdrawn = max(0, $netInsuranceCalc);

        // 2. Calculate outstanding liabilities
        $outstandingLoanOffset = Loan::where('borrower_id', $id)
            ->whereIn('loan_status', ['active', 'ongoing', 'overdue'])
            ->sum('balance');

        $unpaidPenaltiesOffset = Loan::where('borrower_id', $id)
            ->whereIn('loan_status', ['active', 'ongoing', 'overdue'])
            ->sum('penalty_amount');

        $totalDebts = $outstandingLoanOffset + $unpaidPenaltiesOffset;
        $grossAssets = $totalSharesWithdrawn + $totalInsuranceWithdrawn;
        
        // 3. Compute net cash refund amount
        $netCashRefunded = max(0, $grossAssets - $totalDebts);

        return view('financials.member_exit_preview', compact(
            'member', 'totalSharesWithdrawn', 'totalInsuranceWithdrawn',
            'outstandingLoanOffset', 'unpaidPenaltiesOffset', 'netCashRefunded'
        ));
    }*/

    /**
     * 🔍 Method 1: Serves the initial balance preview statement block layout (Insurance Non-Refundable).
     */
    public function preview($id)
    {
        $member = Borrower::findOrFail($id);

        $activeRule = \App\Services\RuleService::current();
        $refundPercentageFactor = $activeRule ? ((float) $activeRule->exit_refund_percentage / 100) : 0.70;

        // A. Calculate savings shares parameters according to your live percentage rules configuration
        $netSharesCalc = ShareLedger::where('borrower_id', $id)->sum('credit') 
                         - ShareLedger::where('borrower_id', $id)->sum('debit');
        $grossSharesAccumulated = max(0, $netSharesCalc);
        $totalSharesWithdrawn = round($grossSharesAccumulated * $refundPercentageFactor, 2);

        // B. 🚀 NEW RULE ADJUSTMENT: Insurance allocations pool is completely NON-REFUNDABLE (0% Payout)
        $grossInsuranceAccumulated = InsuranceLedger::where('borrower_id', $id)->sum('credit') 
                                   - InsuranceLedger::where('borrower_id', $id)->sum('debit');
        $grossInsuranceAccumulated = max(0, $grossInsuranceAccumulated);
        $totalInsuranceWithdrawn = 0.00; // Hard-coded cutoff to enforce group retention parameters

        // C. Calculate outstanding liabilities
        $outstandingLoanOffset = Loan::where('borrower_id', $id)
            ->whereIn('loan_status', ['active', 'ongoing', 'overdue'])
            ->sum('balance');

        $unpaidPenaltiesOffset = Loan::where('borrower_id', $id)
            ->whereIn('loan_status', ['active', 'ongoing', 'overdue'])
            ->sum('penalty_amount');

        $totalDebts = $outstandingLoanOffset + $unpaidPenaltiesOffset;
        $grossEligibleAssets = $totalSharesWithdrawn + $totalInsuranceWithdrawn; // Equates solely to 70% shares
        
        $netCashRefunded = max(0, $grossEligibleAssets - $totalDebts);
        $memberOwesDeficit = $totalDebts > $grossEligibleAssets ? ($totalDebts - $grossEligibleAssets) : 0;

        return view('financials.member_exit_preview', compact(
            'member', 'totalSharesWithdrawn', 'totalInsuranceWithdrawn', 'grossSharesAccumulated', 'grossInsuranceAccumulated',
            'outstandingLoanOffset', 'unpaidPenaltiesOffset', 'netCashRefunded', 'memberOwesDeficit'
        ));
    }



    /*
     * 📋 Method 2: Serves the comprehensive settlement liquidation voucher page layout.
     *
    public function voucher($id)
    {
        $member = Borrower::findOrFail($id);

        // 1. Calculate individual live positive asset balances (Floored at 0)
        $netSharesCalc = ShareLedger::where('borrower_id', $id)->sum('credit') 
                         - ShareLedger::where('borrower_id', $id)->sum('debit');
        $totalSharesWithdrawn = max(0, $netSharesCalc);

        $netInsuranceCalc = InsuranceLedger::where('borrower_id', $id)->sum('credit') 
                             - InsuranceLedger::where('borrower_id', $id)->sum('debit');
        $totalInsuranceWithdrawn = max(0, $netInsuranceCalc);

        // 2. Calculate outstanding liabilities
        $outstandingLoanOffset = Loan::where('borrower_id', $id)
            ->whereIn('loan_status', ['active', 'ongoing', 'overdue'])
            ->sum('balance');

        $unpaidPenaltiesOffset = Loan::where('borrower_id', $id)
            ->whereIn('loan_status', ['active', 'ongoing', 'overdue'])
            ->sum('penalty_amount');

        $totalDebts = $outstandingLoanOffset + $unpaidPenaltiesOffset;
        $grossAssets = $totalSharesWithdrawn + $totalInsuranceWithdrawn;
        $netCashRefunded = max(0, $grossAssets - $totalDebts);

        return view('financials.member_exit_voucher', compact(
            'member', 'totalSharesWithdrawn', 'totalInsuranceWithdrawn',
            'outstandingLoanOffset', 'unpaidPenaltiesOffset', 'netCashRefunded'
        ));
    }*/

        /**
     * 📋 Method 2: Serves the comprehensive settlement liquidation voucher page layout (Insurance Non-Refundable).
     */
    public function voucher($id)
    {
        $member = Borrower::findOrFail($id);

        $activeRule = \App\Services\RuleService::current();
        $refundPercentageFactor = $activeRule ? ((float) $activeRule->exit_refund_percentage / 100) : 0.70;

        $netSharesCalc = ShareLedger::where('borrower_id', $id)->sum('credit') 
                         - ShareLedger::where('borrower_id', $id)->sum('debit');
        $grossSharesAccumulated = max(0, $netSharesCalc);
        $totalSharesWithdrawn = round($grossSharesAccumulated * $refundPercentageFactor, 2);

        // 🚀 NEW RULE ADJUSTMENT: Enforce 0.00 cash payout allocation for insurance pools
        $grossInsuranceAccumulated = InsuranceLedger::where('borrower_id', $id)->sum('credit') 
                                   - InsuranceLedger::where('borrower_id', $id)->sum('debit');
        $grossInsuranceAccumulated = max(0, $grossInsuranceAccumulated);
        $totalInsuranceWithdrawn = 0.00;

        $outstandingLoanOffset = Loan::where('borrower_id', $id)
            ->whereIn('loan_status', ['active', 'ongoing', 'overdue'])
            ->sum('balance');

        $unpaidPenaltiesOffset = Loan::where('borrower_id', $id)
            ->whereIn('loan_status', ['active', 'ongoing', 'overdue'])
            ->sum('penalty_amount');

        $totalDebts = $outstandingLoanOffset + $unpaidPenaltiesOffset;
        $grossEligibleAssets = $totalSharesWithdrawn + $totalInsuranceWithdrawn;
        
        $netCashRefunded = max(0, $grossEligibleAssets - $totalDebts);
        $memberOwesDeficit = $totalDebts > $grossEligibleAssets ? ($totalDebts - $grossEligibleAssets) : 0;

        return view('financials.member_exit_voucher', compact(
            'member', 'totalSharesWithdrawn', 'totalInsuranceWithdrawn', 'grossSharesAccumulated', 'grossInsuranceAccumulated',
            'outstandingLoanOffset', 'unpaidPenaltiesOffset', 'netCashRefunded', 'memberOwesDeficit'
        ));
    }


    /*WORKING WELL
     * Execute the transaction-protected member exit liquidation sequence.
     *
    public function processExit(Request $request, $id)
    {
        $request->validate([
            'payout_channel'      => 'required|string',
            'transaction_code'    => 'required|string|max:100',
            'exit_reason_minutes' => 'required|string|min:10|max:1000'
        ]);

        $member = Borrower::findOrFail($id);

        /*return DB::transaction(function () use ($member, $request, $id) {
            
            // 1. RECALCULATE LIQUIDITY BASE
            $netSharesCalc = ShareLedger::where('borrower_id', $id)->sum('credit') - ShareLedger::where('borrower_id', $id)->sum('debit');
            $totalShares = max(0, $netSharesCalc);

            $netInsuranceCalc = InsuranceLedger::where('borrower_id', $id)->sum('credit') - InsuranceLedger::where('borrower_id', $id)->sum('debit');
            $totalInsurance = max(0, $netInsuranceCalc);*
            

        return DB::transaction(function () use ($member, $request, $id) {
            
            // Pull active policy parameters inside the transaction loop
            $activeRule = \App\Services\RuleService::current();
            $refundPercentageFactor = $activeRule ? ((float) $activeRule->exit_refund_percentage / 100) : 0.70;

            // 1. RECALCULATE LIQUIDITY BASE
            $netSharesCalc = ShareLedger::where('borrower_id', $id)->sum('credit') - ShareLedger::where('borrower_id', $id)->sum('debit');
            $grossSharesAccumulated = max(0, $netSharesCalc);
            $totalShares = round($grossSharesAccumulated * $refundPercentageFactor, 2);

            $netInsuranceCalc = InsuranceLedger::where('borrower_id', $id)->sum('credit') - InsuranceLedger::where('borrower_id', $id)->sum('debit');
            //$totalInsurance = max(0, $netInsuranceCalc);
            // 🚀 FIXED: Insurance pool contributions are 100% non-refundable on exit
            $totalInsurance = 0.00; 

            $activeLoans = Loan::where('borrower_id', $id)->whereIn('loan_status', ['active', 'ongoing', 'overdue'])->get();
            $outstandingLoanOffset = $activeLoans->sum('balance');
            $unpaidPenaltiesOffset = $activeLoans->sum('penalty_amount');
            
            $totalLiabilities = $outstandingLoanOffset + $unpaidPenaltiesOffset;
            $netCashRefunded = max(0, ($totalShares + $totalInsurance) - $totalLiabilities);


            // 2. LIQUIDITY FIREWALL GUARD
            $currentReserveBalance = DB::table('loan_reserves')->orderBy('id', 'desc')->value('balance') ?? 0;
            if ($netCashRefunded > $currentReserveBalance) {
                return redirect()->back()->with('error', '⚠️ Operation Aborted: The computed net cash refund exceeds current available Loan Funding Reserve cash liquidity.');
            }

            /* ==========================================================================
            // 🚀 STEP 3: SYSTEMATIC LIQUIDATION OF ACTIVE LOAN LIABILITIES
            // ==========================================================================
            foreach ($activeLoans as $loan) {
                $clearingAmount = $loan->balance + $loan->penalty_amount;

                // A. Populate an explicit checkout receipt entry row onto your 'repayments' table
                $receiptNo = 'RCPT-EXIT-' . date('YmdHis') . '-' . $loan->id;
                $referenceNo = 'PAY-EXIT-' . date('YmdHis') . '-' . rand(100, 999);
                
                DB::table('repayments')->insert([
                    'loan_id'          => $loan->id,
                    'amount'           => $clearingAmount,
                    'payment_date'     => now()->format('Y-m-d'),
                    'notes'            => "🎉 TERMINATION CLEARANCE: Active debt liability fully offset via accumulated equity savings components.",
                    'reference_number' => $referenceNo,
                    'payment_method'   => strtolower($request->payout_channel),
                    'payment_status'   => 'completed',
                    'received_by'      => Auth::id() ?? 1,
                    'receipt_number'   => $receiptNo,
                    'transaction_code' => strtoupper($request->transaction_code),
                    'created_at'       => now(),
                    'updated_at'       => now()
                ]);

                // ==========================================================================
                // B. AUTOMATIC REJECTION OF STALE PENDING LOAN APPLICATIONS
                // ==========================================================================
                // Clean up review and disbursement queues automatically on account termination
                DB::table('loans')
                    ->where('borrower_id', $id)
                    ->whereIn('application_status', ['pending', 'referred'])
                    ->orWhere(function($query) use ($id) {
                        $query->where('borrower_id', $id)
                            ->where('application_status', 'approved')
                            ->where('loan_status', 'not_disbursed');
                    })
                    ->update([
                        'application_status' => 'rejected',
                        'loan_status'         => 'cancelled',
                        'notes'               => trim(($loan->notes ?? '') . " | 🔒 Cancelled automatically via administrative member exit system cleanup workflows.")
                ]);

                // B. Reconcile and close out each child loop row inside your 'loan_schedules' table
                DB::table('loan_schedules') 
                    ->where('loan_id', $loan->id)
                    ->where('status', '!=', 'PAID')
                    ->update([
                        'balance_after' => 0.00,
                        'status'        => 'PAID',
                        'updated_at'    => now()
                    ]);

                // C. Write matching credit entries to restore capital inside your central 'loan_reserves' till table
                if ($clearingAmount > 0) {
                    $lastResBal = DB::table('loan_reserves')->orderBy('id', 'desc')->value('balance') ?? 0;
                    DB::table('loan_reserves')->insert([
                        'loan_id'          => $loan->id,
                        'repayment_id'     => null,
                        'type'             => 'repayment_collection',
                        'transaction_code' => strtoupper($request->transaction_code),
                        'description'      => "Liability offset clearance voucher recovered from internal shares equity for member [{$member->firstname} {$member->lastname}].",
                        'debit'            => 0,
                        'credit'           => $clearingAmount,
                        'balance'          => round($lastResBal + $clearingAmount, 2),
                        'user_id'          => Auth::id() ?? 1,
                        'created_at'       => now(),
                        'updated_at'       => now()
                    ]);
                }

                // D. Compile timeline log tracers
                \App\Services\LoanTimelineService::record(
                    $loan, 
                    'loan_offset_via_exit', 
                    "Account closed automatically via member exit structural liquidation. Total liability of KES " . number_format($clearingAmount, 2) . " cleared using member shares offset equity. Receipt: {$receiptNo}"
                );

                // E. Force update master loan model status variables
                $loan->update([
                    'balance'             => 0.00,
                    'outstanding_balance' => 0.00,
                    'penalty_amount'      => 0.00,
                    'loan_status'         => 'completed',
                    'completed_at'        => now()
                ]);
            }*

            // ==========================================================================
            // STEP 3: SYSTEMATIC LIQUIDATION OF ACTIVE LOAN LIABILITIES
            // ==========================================================================
            foreach ($activeLoans as $loan) {
                $clearingAmount = $loan->balance + $loan->penalty_amount;

                // A. Populate an explicit checkout receipt entry row onto your 'repayments' table
                $receiptNo = 'RCPT-EXIT-' . date('YmdHis') . '-' . $loan->id;
                $referenceNo = 'PAY-EXIT-' . date('YmdHis') . '-' . rand(100, 999);
                
                DB::table('repayments')->insert([
                    'loan_id'          => $loan->id,
                    'amount'           => $clearingAmount,
                    'payment_date'     => now()->format('Y-m-d'),
                    'notes'            => "🎉 TERMINATION CLEARANCE: Active debt liability fully offset via accumulated equity savings components.",
                    'reference_number' => $referenceNo,
                    'payment_method'   => strtolower($request->payout_channel),
                    'payment_status'   => 'completed',
                    'received_by'      => Auth::id() ?? 1,
                    'receipt_number'   => $receiptNo,
                    'transaction_code' => strtoupper($request->transaction_code),
                    'created_at'       => now(),
                    'updated_at'       => now()
                ]);

                // B. Reconcile and close out each child loop row inside your 'loan_schedules' table
                DB::table('loan_schedules') 
                    ->where('loan_id', $loan->id)
                    ->where('status', '!=', 'PAID')
                    ->update([
                        'balance_after' => 0.00,
                        'status'        => 'PAID',
                        'updated_at'    => now()
                    ]);

                // C. Write matching credit entries to restore capital inside your central 'loan_reserves' till table
                if ($clearingAmount > 0) {
                    $lastResBal = DB::table('loan_reserves')->orderBy('id', 'desc')->value('balance') ?? 0;
                    DB::table('loan_reserves')->insert([
                        'loan_id'          => $loan->id,
                        'repayment_id'     => null,
                        'type'             => 'repayment_collection',
                        'transaction_code' => strtoupper($request->transaction_code),
                        'description'      => "Liability offset clearance voucher recovered from internal shares equity for member [{$member->firstname} {$member->lastname}].",
                        'debit'            => 0,
                        'credit'           => $clearingAmount,
                        'balance'          => round($lastResBal + $clearingAmount, 2),
                        'user_id'          => Auth::id() ?? 1,
                        'created_at'       => now(),
                        'updated_at'       => now()
                    ]);
                }

                // D. Compile timeline log tracers
                \App\Services\LoanTimelineService::record(
                    $loan, 
                    'loan_offset_via_exit', 
                    "Account closed automatically via member exit structural liquidation. Total liability of KES " . number_format($clearingAmount, 2) . " cleared using member shares offset equity. Receipt: {$receiptNo}"
                );

                // E. Force update master loan model status variables
                $loan->update([
                    'balance'             => 0.00,
                    'outstanding_balance' => 0.00,
                    'penalty_amount'      => 0.00,
                    'loan_status'         => 'completed',
                    'completed_at'        => now()
                ]);
            } // THIS CLOSES THE FOREACH LOOP

            // ==========================================================================
            // STEP 3B: AUTOMATIC REJECTION OF STALE PENDING LOAN APPLICATIONS (OPTIMIZED OUTSIDE LOOP)
            // ==========================================================================
            // Clean up review and disbursement queues automatically on account termination (Even if they had no active loans)
            DB::table('loans')
                ->where('borrower_id', $id)
                ->whereIn('application_status', ['pending', 'referred'])
                ->orWhere(function($query) use ($id) {
                    $query->where('borrower_id', $id)
                        ->where('application_status', 'approved')
                        ->where('loan_status', 'not_disbursed');
                })
                ->update([
                    'application_status' => 'rejected',
                    'loan_status'         => 'cancelled',
                    'updated_at'          => now()
                ]);


            // ==========================================================================
            // STEP 4: SYSTEMATIC LIQUIDATION OF UNPAID CONTRIBUTION SCHEDULES
            // ==========================================================================
            DB::table('contribution_schedules')
                ->where('borrower_id', $id)
                ->whereIn('status', ['pending', 'partially_paid', 'overdue'])
                ->update([
                    'balance'    => 0.00,
                    'penalty'    => 0.00,
                    'status'     => 'exempted_exit',
                    'notes'      => "🔒 LOCKED: Pending allocations cancelled automatically due to formal membership termination contract closure.",
                    'updated_at' => now()
                ]);

            /* =========================================================================
            // 🚀 STEP 5: BALANCING DOUBLE-ENTRY REFUNDS (LEDGER BALANCING OUTFLOWS)
            // ==========================================================================
            if ($totalShares > 0) {
                $lastShareBalance = ShareLedger::where('borrower_id', $id)->orderBy('id', 'desc')->value('balance') ?? 0;
                ShareLedger::create([
                    'borrower_id'      => $id,
                    'transaction_type' => 'exit_liquidation',
                    'description'      => "🔴 MEMBER EXIT OUTFLOW: Full savings cash refund paid via " . strtoupper($request->payout_channel) . " [Ref: " . strtoupper($request->transaction_code) . "]",
                    'debit'            => $totalShares,
                    'credit'           => 0,
                    'balance'          => round($lastShareBalance - $totalShares, 2),
                    'transaction_date' => now()->format('Y-m-d')
                ]);
            }

            if ($totalInsurance > 0) {
                $lastInsBalance = InsuranceLedger::where('borrower_id', $id)->orderBy('id', 'desc')->value('balance') ?? 0;
                InsuranceLedger::create([
                    'borrower_id'      => $id,
                    'transaction_type' => 'exit_liquidation',
                    'description'      => "🔴 MEMBER EXIT OUTFLOW: Welfare pool premium fractions refunded on exit. [Ref: " . strtoupper($request->transaction_code) . "]",
                    'debit'            => $totalInsurance,
                    'credit'           => 0,
                    'balance'          => round($lastInsBalance - $totalInsurance, 2),
                    'transaction_date' => now()->format('Y-m-d')
                ]);
            }*/

            /* ==========================================================================
            // STEP 5: BALANCING DOUBLE-ENTRY REFUNDS (INSURANCE NON-REFUNDABLE)
            // ==========================================================================
            if ($totalShares > 0) {
                $lastShareBalance = ShareLedger::where('borrower_id', $id)->orderBy('id', 'desc')->value('balance') ?? 0;
                ShareLedger::create([
                    'borrower_id'      => $id,
                    'transaction_type' => 'exit_liquidation',
                    'description'      => "🔴 MEMBER EXIT OUTFLOW: " . ($refundPercentageFactor * 100) . "% Savings Share Refund paid out on termination. [Ref: " . strtoupper($request->transaction_code) . "]",
                    'debit'            => $totalShares,
                    'credit'           => 0,
                    'balance'          => round($lastShareBalance - $totalShares, 2),
                    'transaction_date' => now()->format('Y-m-d')
                ]);
            }

            $retainedSharesSurplus = max(0, $grossSharesAccumulated - $totalShares);
            if ($retainedSharesSurplus > 0) {
                $currentShareBal = ShareLedger::where('borrower_id', $id)->orderBy('id', 'desc')->value('balance') ?? 0;
                ShareLedger::create([
                    'borrower_id'      => $id,
                    'transaction_type' => 'retained_chama_equity',
                    'description'      => "🔒 RETAINED SURPLUS: " . (100 - ($refundPercentageFactor * 100)) . "% non-refundable savings share balance retained by the group per statutory rules.",
                    'debit'            => $retainedSharesSurplus,
                    'credit'           => 0,
                    'balance'          => round($currentShareBal - $retainedSharesSurplus, 2),
                    'transaction_date' => now()->format('Y-m-d')
                ]);
            }

            // INSURANCE LIQUIDATION LINE: Clear their active row down to 0.00 by routing it to group equity reserves
            $grossInsuranceAccumulated = InsuranceLedger::where('borrower_id', $id)->sum('credit') - InsuranceLedger::where('borrower_id', $id)->sum('debit');
            $grossInsuranceAccumulated = max(0, $grossInsuranceAccumulated);
            
            if ($grossInsuranceAccumulated > 0) {
                $lastInsBalance = InsuranceLedger::where('borrower_id', $id)->orderBy('id', 'desc')->value('balance') ?? 0;
                InsuranceLedger::create([
                    'borrower_id'      => $id,
                    'transaction_type' => 'retained_welfare_equity',
                    'description'      => "🔒 RETAINED WELFARE PREMIUMS: Individual social protection fractions retained by the central pool on file termination (Non-Refundable Policy Item).",
                    'debit'            => $grossInsuranceAccumulated,
                    'credit'           => 0,
                    'balance'          => round($lastInsBalance - $grossInsuranceAccumulated, 2), // Personal ledger hits exactly 0.00
                    'transaction_date' => now()->format('Y-m-d')
                ]);
            }*

            // ==========================================================================
            // 🚀 REFACTORED STEP 5: BALANCING DOUBLE-ENTRY REFUNDS & RETAINED EARNINGS
            // ==========================================================================
            // 1. Post the eligible savings refund debit entry onto the member's personal ledger row
            if ($totalShares > 0) {
                $lastShareBalance = ShareLedger::where('borrower_id', $id)->orderBy('id', 'desc')->value('balance') ?? 0;
                ShareLedger::create([
                    'borrower_id'      => $id,
                    'transaction_type' => 'exit_liquidation',
                    'description'      => "🔴 MEMBER EXIT OUTFLOW: " . ($refundPercentageFactor * 100) . "% Savings Share Refund paid out on termination. [Ref: " . strtoupper($request->transaction_code) . "]",
                    'debit'            => $totalShares,
                    'credit'           => 0,
                    'balance'          => round($lastShareBalance - $totalShares, 2),
                    'transaction_date' => now()->format('Y-m-d')
                ]);
            }

            // 2. Clear out their remaining non-refundable savings balance, transferring it to Retained Earnings
            $retainedSharesSurplus = max(0, $grossSharesAccumulated - $totalShares);
            if ($retainedSharesSurplus > 0) {
                $currentShareBal = ShareLedger::where('borrower_id', $id)->orderBy('id', 'desc')->value('balance') ?? 0;
                ShareLedger::create([
                    'borrower_id'      => $id,
                    'transaction_type' => 'retained_chama_equity',
                    'description'      => "🔒 RETAINED SURPLUS: " . (100 - ($refundPercentageFactor * 100)) . "% non-refundable savings share balance retained by the group per statutory rules.",
                    'debit'            => $retainedSharesSurplus,
                    'credit'           => 0,
                    'balance'          => round($currentShareBal - $retainedSharesSurplus, 2), // Hits exactly 0.00
                    'transaction_date' => now()->format('Y-m-d')
                ]);

                // 🚀 PROPOSAL 3 LINKAGE: Post a matching corporate credit row to the Retained Earnings Ledger
                $lastRetainedEarningsBalance = \App\Models\RetainedEarningsLedger::orderBy('id', 'desc')->value('running_balance') ?? 0;
                \App\Models\RetainedEarningsLedger::create([
                    'borrower_id'             => $id,
                    'transaction_type'        => 'exit_shares_retention',
                    'reference_code'          => strtoupper($request->transaction_code),
                    'amount'                  => $retainedSharesSurplus,
                    'description_particulars' => "🔒 SHARES EQUITY HARVEST: Retained " . (100 - ($refundPercentageFactor * 100)) . "% non-refundable savings from exit liquidation of member [{$member->firstname} {$member->lastname}].",
                    'running_balance'         => round($lastRetainedEarningsBalance + $retainedSharesSurplus, 2),
                    'logged_by_user_id'       => Auth::id() ?? 1
                ]);
            }

            // 3. Clear their active insurance row down to 0.00 by routing it to group welfare equity reserves
            $grossInsuranceAccumulated = InsuranceLedger::where('borrower_id', $id)->sum('credit') - InsuranceLedger::where('borrower_id', $id)->sum('debit');
            $grossInsuranceAccumulated = max(0, $grossInsuranceAccumulated);
            
            if ($grossInsuranceAccumulated > 0) {
                $lastInsBalance = InsuranceLedger::where('borrower_id', $id)->orderBy('id', 'desc')->value('balance') ?? 0;
                InsuranceLedger::create([
                    'borrower_id'      => $id,
                    'transaction_type' => 'retained_welfare_equity',
                    'description'      => "🔒 RETAINED WELFARE PREMIUMS: Individual social protection fractions retained by the central pool on file termination (Non-Refundable Policy Item).",
                    'debit'            => $grossInsuranceAccumulated,
                    'credit'           => 0,
                    'balance'          => round($lastInsBalance - $grossInsuranceAccumulated, 2), // Personal ledger hits exactly 0.00
                    'transaction_date' => now()->format('Y-m-d')
                ]);

                // 🚀 PROPOSAL 3 LINKAGE: Post a matching corporate credit row for the non-refundable insurance pool
                $lastRetainedEarningsBalance = \App\Models\RetainedEarningsLedger::orderBy('id', 'desc')->value('running_balance') ?? 0;
                \App\Models\RetainedEarningsLedger::create([
                    'borrower_id'             => $id,
                    'transaction_type'        => 'exit_insurance_retention',
                    'reference_code'          => strtoupper($request->transaction_code),
                    'amount'                  => $grossInsuranceAccumulated,
                    'description_particulars' => "🔒 WELFARE RESERVES HARVEST: Retained 100% non-refundable social fund premiums from exit liquidation of member [{$member->firstname} {$member->lastname}].",
                    'running_balance'         => round($lastRetainedEarningsBalance + $grossInsuranceAccumulated, 2),
                    'logged_by_user_id'       => Auth::id() ?? 1
                ]);
            }




            /* ==========================================================================
            // STEP 6: DRAWDOWN FINAL CHECKOUT CASH FROM CENTRAL RESERVES
            // ==========================================================================
            Intentionally deactivated to avoid double deduction during member exit
            if ($netCashRefunded > 0) {
                $currentReserveBalance = DB::table('loan_reserves')->orderBy('id', 'desc')->value('balance') ?? 0;
                DB::table('loan_reserves')->insert([
                    'type'             => 'drawdown',
                    'description'      => "Member Exit Liquidation Settlement payout issued for: {$member->firstname} {$member->lastname}.",
                    'debit'            => $netCashRefunded,
                    'credit'           => 0,
                    'balance'          => round($currentReserveBalance - $netCashRefunded, 2),
                    'user_id'          => Auth::id() ?? 1,
                    'created_at'       => now(),
                    'updated_at'       => now()
                ]);
            }*

            // ==========================================================================
            // 🚀 REFACTORED STEP 6: RECORD LIQUID CASH DISBURSEMENT OUTFLOW FROM RESERVES
            // ==========================================================================
            // FIXED: This records a single operational drawdown from the central cash vault 
            // for the net refund amount, updating the group's real-world wallet balance.
            if (isset($netCashRefunded) && $netCashRefunded > 0) {
                
                // Fetch the current live cash balance sitting inside your vault reserves till
                $currentReserveBalance = DB::table('loan_reserves')
                    ->orderBy('id', 'desc')
                    ->value('balance') ?? 0;

                DB::table('loan_reserves')->insert([
                    'loan_id'          => null,
                    'repayment_id'     => null,
                    'type'             => 'drawdown',
                    'transaction_code' => strtoupper($request->transaction_code),
                    'description'      => "🔴 LIQUIDATION PAYOUT OUTFLOW: Liquid cash checkout refund paid out on account termination closure to: {$member->firstname} {$member->lastname}. [Channel: " . strtoupper($request->payout_channel) . "]",
                    'debit'            => $netCashRefunded,
                    'credit'           => 0,
                    'balance'          => round($currentReserveBalance - $netCashRefunded, 2), // Natively drops vault balance
                    'user_id'          => Auth::id() ?? 1,
                    'created_at'       => now(),
                    'updated_at'       => now()
                ]);
            }


            // ==========================================================================
            // STEP 7: CLEANSE CACHED METRICS & LOCK LIFECYCLE PROFILE
            // ==========================================================================
            /* Force changes directly on table keys to clear cached index values
            $member->update([
                'borrower_status' => 'inactive'
            ]);

            // Save master snapshot voucher record
            MemberExitSettlement::create([
                'borrower_id'               => $id,
                'exit_date'                 => now()->format('Y-m-d'),
                'total_shares_withdrawn'    => $totalShares,
                'total_insurance_withdrawn' => $totalInsurance,
                'outstanding_loan_offset'   => $outstandingLoanOffset,
                'unpaid_penalties_offset'   => $unpaidPenaltiesOffset,
                'net_cash_refunded'         => $netCashRefunded,
                'transaction_code'          => strtoupper($request->transaction_code),
                'payout_channel'            => strtoupper($request->payout_channel),
                'exit_reason_minutes'       => $request->exit_reason_minutes,
                'authorized_by_user_id'     => Auth::id() ?? 1,
            ]);*

            // ==========================================================================
            // REFACTORED STEP 7: CLEANSE CACHED METRICS & LOCK LIFECYCLE PROFILE
            // ==========================================================================
            // Force changes directly on table keys to clear cached index values
            $member->update([
                'borrower_status' => 'inactive'
            ]);

            // 🚀 FIXED: Changed from static create() to updateOrCreate() to handle reactivated members safely
            \App\Models\MemberExitSettlement::updateOrCreate(
                ['borrower_id' => $id], // Unique search lookup criteria key
                [
                    'exit_date'                 => now()->format('Y-m-d'),
                    'total_shares_withdrawn'    => $totalShares,
                    'total_insurance_withdrawn' => $totalInsurance,
                    'outstanding_loan_offset'   => $outstandingLoanOffset,
                    'unpaid_penalties_offset'   => $unpaidPenaltiesOffset,
                    'net_cash_refunded'         => $netCashRefunded,
                    'transaction_code'          => strtoupper($request->transaction_code),
                    'payout_channel'            => strtoupper($request->payout_channel),
                    'exit_reason_minutes'       => $request->exit_reason_minutes,
                    'authorized_by_user_id'     => Auth::id() ?? 1,
                    'updated_at'                => now()
                ]
            );


            // Track to general security audit logs table
            AuditLog::create([
                'user_id'     => Auth::id() ?? 1,
                'action'      => 'member_permanently_exited',
                'entity_type' => 'App\Models\Borrower',
                'entity_id'   => $id,
                'description' => "Fintech Liquidation Closed: Permanent exit profile settled for member [{$member->firstname} {$member->lastname}]. Net cash checkout payout: KES " . number_format($netCashRefunded, 2) . " distributed via " . strtoupper($request->payout_channel) . " [Transaction Ref: " . strtoupper($request->transaction_code) . "].",
                'admin_name'  => Auth::user()->name ?? 'System Officer',
                'admin_email' => Auth::user()->email ?? 'admin@chama.test',
                'ip_address'  => $request->ip()
            ]);

            return redirect()->route('borrowers.master_register')
                ->with('success', "🚀 Membership successfully terminated. Accounts cleared and capital liquidations re-balanced safely on disk columns.");
        });
    } END OF WORKING WELL*/


    /**
     * Execute the transaction-protected member exit liquidation sequence.
     */
    public function processExit(Request $request, $id)
    {
        $request->validate([
            'payout_channel'      => 'required|string|in:MPESA,BANK_WIRE,CASH_VOUCHER',
            'transaction_code'    => 'required|string|max:100',
            'exit_reason_minutes' => 'required|string|min:10|max:1000'
        ]);

        $member = Borrower::findOrFail($id);

        // Hard stop blocker if the member profile is already processed out
        if (strtolower($member->borrower_status ?? 'active') === 'inactive') {
            return redirect()->back()
                ->with('error', "🛑 Operation Aborted: Member [{$member->firstname} {$member->lastname}] is already marked as INACTIVE.");
        }

        return DB::transaction(function () use ($member, $request, $id) {
            
            // 1. GATHER SYSTEM ACTIVE RULE PROFILE
            $activeRule = \App\Services\RuleService::current();
            $refundPercentageFactor = $activeRule ? ((float) $activeRule->exit_refund_percentage / 100) : 0.70;

            // 2. RECALCULATE ASSET BASE LIQUIDITY
            $netSharesCalc = ShareLedger::where('borrower_id', $id)->sum('credit') - ShareLedger::where('borrower_id', $id)->sum('debit');
            $grossSharesAccumulated = max(0, $netSharesCalc);
            
            // Compute the exact 70% (or current rule variable) eligible refund allocation base
            $totalSharesRefund = round($grossSharesAccumulated * $refundPercentageFactor, 2);

            // ENFORCE SECURITY POLICY: Insurance pool premium allocations are 100% non-refundable
            $grossInsuranceAccumulated = InsuranceLedger::where('borrower_id', $id)->sum('credit') - InsuranceLedger::where('borrower_id', $id)->sum('debit');
            $grossInsuranceAccumulated = max(0, $grossInsuranceAccumulated);
            $totalInsuranceRefund = 0.00; 

            // 3. RECALCULATE LIABILITIES BALANCE
            $activeLoans = Loan::where('borrower_id', $id)->whereIn('loan_status', ['active', 'ongoing', 'overdue'])->get();
            $outstandingLoanOffset = $activeLoans->sum('balance');
            $unpaidPenaltiesOffset = $activeLoans->sum('penalty_amount');
            $totalLiabilities = $outstandingLoanOffset + $unpaidPenaltiesOffset;

            // Calculate final net payout cash figure
            $netCashRefunded = max(0, ($totalSharesRefund + $totalInsuranceRefund) - $totalLiabilities);
            $memberOwesDeficit = $totalLiabilities > $totalSharesRefund ? ($totalLiabilities - $totalSharesRefund) : 0;

            // HARD ROADBLOCK A: Enforce recovery stop if member liabilities outweigh their eligible refund capital
            if ($memberOwesDeficit > 0) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', "🛑 Clearance Deficit Blocker: This member owes the Chama KES " . number_format($memberOwesDeficit, 2) . ". Outstanding debt must be cleared before account closure.");
            }

            // HARD ROADBLOCK B: Verify central vault funding liquidity bounds before releasing payout coins
            $currentReserveBalance = DB::table('loan_reserves')->orderBy('id', 'desc')->value('balance') ?? 0;
            if ($netCashRefunded > $currentReserveBalance) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', "⚠️ Liquidity Firewall: Payout of KES " . number_format($netCashRefunded, 2) . " exceeds current available Loan Reserve pool cash (KES " . number_format($currentReserveBalance, 2) . ").");
            }

            // ==========================================================================
            // STEP 3: SYSTEMATIC LIQUIDATION OF ACTIVE LOAN LIABILITIES
            // ==========================================================================
            foreach ($activeLoans as $loan) {
                $clearingAmount = $loan->balance + $loan->penalty_amount;
                $receiptNo = 'RCPT-EXIT-' . date('YmdHis') . '-' . $loan->id;
                $referenceNo = 'PAY-EXIT-' . date('YmdHis') . '-' . rand(100, 999);
                
                // Commit an explicit receipt settlement row onto repayments ledger table
                DB::table('repayments')->insert([
                    'loan_id'          => $loan->id,
                    'reference_number' => $referenceNo,
                    'amount'           => $clearingAmount,
                    'payment_method'   => strtolower($request->payout_channel),
                    'payment_status'   => 'completed',
                    'payment_date'     => now()->format('Y-m-d'),
                    'notes'            => "🎉 TERMINATION CLEARANCE: Active debt liability fully offset via accumulated equity savings components.",
                    'received_by'      => Auth::id() ?? 1,
                    'receipt_number'   => $receiptNo,
                    'transaction_code' => strtoupper($request->transaction_code),
                    'created_at'       => now(),
                    'updated_at'       => now()
                ]);

                // Synchronize and close out installment schedules child rows table
                DB::table('loan_schedules') 
                    ->where('loan_id', $loan->id)
                    ->where('status', '!=', 'paid')
                    ->update([
                        'balance_after' => 0.00,
                        'status'        => 'paid',
                        'updated_at'    => now()
                    ]);

                // Credit the cash volume back inside your core vault reserves journal records track
                if ($clearingAmount > 0) {
                    $lastResBal = DB::table('loan_reserves')->orderBy('id', 'desc')->value('balance') ?? 0;
                    DB::table('loan_reserves')->insert([
                        'loan_id'          => $loan->id,
                        'repayment_id'     => null,
                        'type'             => 'repayment_collection',
                        'transaction_code' => strtoupper($request->transaction_code),
                        'description'      => "Liability offset clearance voucher recovered from internal shares equity for member [{$member->firstname} {$member->lastname}].",
                        'debit'            => 0,
                        'credit'           => $clearingAmount,
                        'balance'          => round($lastResBal + $clearingAmount, 2),
                        'user_id'          => Auth::id() ?? 1,
                        'created_at'       => now(),
                        'updated_at'       => now()
                    ]);
                }

                // Write internal tracer logs to histories
                \App\Services\LoanTimelineService::record(
                    $loan, 
                    'loan_offset_via_exit', 
                    "Account closed automatically via member exit structural liquidation. Total liability of KES " . number_format($clearingAmount, 2) . " cleared using member shares offset equity."
                );

                // Update parent loan row flags model variables
                $loan->update([
                    'balance'             => 0.00,
                    'outstanding_balance' => 0.00,
                    'penalty_amount'      => 0.00,
                    'loan_status'         => 'completed',
                    'completed_at'        => now()
                ]);
            }

            // Cancel any stale un-disbursed pending applications queues records matching this member
            DB::table('loans')
                ->where('borrower_id', $id)
                ->whereIn('application_status', ['pending', 'under_review'])
                ->orWhere(function($query) use ($id) {
                    $query->where('borrower_id', $id)
                        ->where('application_status', 'approved')
                        ->where('loan_status', 'not_disbursed');
                })
                ->update([
                    'application_status' => 'rejected',
                    'loan_status'         => 'cancelled',
                    'updated_at'          => now()
                ]);

            // ==========================================================================
            // STEP 4: CANCEL UNPAID FUTURE CONTRIBUTION EXPECTATION SCHEDULES
            // ==========================================================================
            DB::table('contribution_schedules')
                ->where('borrower_id', $id)
                ->whereIn('status', ['pending', 'partial', 'overdue'])
                ->update([
                    'balance'    => 0.00,
                    'penalty'    => 0.00,
                    'status'     => 'exempted_exit',
                    'notes'      => "🔒 LOCKED: Pending allocations cancelled automatically due to formal membership termination contract closure.",
                    'updated_at' => now()
                ]);

            // ==========================================================================
            // STEP 5: BALANCING DOUBLE-ENTRY REFUNDS & RETAINED EARNINGS HARVESTS
            // ==========================================================================
            // A. Post eligible refund debit transaction entry onto member's personal shares ledger
            if ($totalSharesRefund > 0) {
                $lastShareBalance = ShareLedger::where('borrower_id', $id)->orderBy('id', 'desc')->value('balance') ?? 0;
                ShareLedger::create([
                    'borrower_id'      => $id,
                    'transaction_type' => 'exit_liquidation',
                    'description'      => "🔴 MEMBER EXIT OUTFLOW: " . ($refundPercentageFactor * 100) . "% Savings Share Refund paid out on termination. [Ref: " . strtoupper($request->transaction_code) . "]",
                    'debit'            => $totalSharesRefund,
                    'credit'           => 0,
                    'balance'          => round($lastShareBalance - $totalSharesRefund, 2),
                    'transaction_date' => now()->format('Y-m-d')
                ]);
            }

            // Mapped to look directly at your corporate RetainedEarningsLedger model structural scheme [source: 2]
            // B. Harvest non-refundable 30% shares surplus, routing it safely to permanent Group Equity Reserves
            $retainedSharesSurplus = max(0, $grossSharesAccumulated - $totalSharesRefund);
            if ($retainedSharesSurplus > 0) {
                $currentShareBal = ShareLedger::where('borrower_id', $id)->orderBy('id', 'desc')->value('balance') ?? 0;
                ShareLedger::create([
                    'borrower_id'      => $id,
                    'transaction_type' => 'retained_chama_equity',
                    'description'      => "🔒 RETAINED SURPLUS: " . (100 - ($refundPercentageFactor * 100)) . "% non-refundable savings share balance retained by the group per statutory rules.",
                    'debit'            => $retainedSharesSurplus,
                    'credit'           => 0,
                    'balance'          => round($currentShareBal - $retainedSharesSurplus, 2), // Personal ledger hits exactly 0.00
                    'transaction_date' => now()->format('Y-m-d')
                ]);

                $lastRetainedEarningsBalance = RetainedEarningsLedger::orderBy('id', 'desc')->value('running_balance') ?? 0;
                RetainedEarningsLedger::create([
                    'borrower_id'             => $id,
                    'transaction_type'        => 'exit_shares_retention',
                    'reference_code'          => strtoupper($request->transaction_code),
                    'amount'                  => $retainedSharesSurplus,
                    'description_particulars' => "🔒 SHARES EQUITY HARVEST: Retained " . (100 - ($refundPercentageFactor * 100)) . "% non-refundable savings from exit liquidation of member [{$member->firstname} {$member->lastname}].",
                    'running_balance'         => round($lastRetainedEarningsBalance + $retainedSharesSurplus, 2),
                    'logged_by_user_id'       => Auth::id() ?? 1
                ]);
            }

            // C. Harvest non-refundable 100% Welfare Premiums base, routing it to Retained Earnings
            if ($grossInsuranceAccumulated > 0) {
                $lastInsBalance = InsuranceLedger::where('borrower_id', $id)->orderBy('id', 'desc')->value('balance') ?? 0;
                InsuranceLedger::create([
                    'borrower_id'      => $id,
                    'transaction_type' => 'retained_welfare_equity',
                    'description'      => "🔒 RETAINED WELFARE PREMIUMS: Individual social protection fractions retained by the central pool on file termination (Non-Refundable Policy Item).",
                    'debit'            => $grossInsuranceAccumulated,
                    'credit'           => 0,
                    'balance'          => round($lastInsBalance - $grossInsuranceAccumulated, 2), // Personal ledger hits exactly 0.00
                    'transaction_date' => now()->format('Y-m-d')
                ]);

                $lastRetainedEarningsBalance = RetainedEarningsLedger::orderBy('id', 'desc')->value('running_balance') ?? 0;
                RetainedEarningsLedger::create([
                    'borrower_id'             => $id,
                    'transaction_type'        => 'exit_insurance_retention',
                    'reference_code'          => strtoupper($request->transaction_code),
                    'amount'                  => $grossInsuranceAccumulated,
                    'description_particulars' => "🔒 WELFARE RESERVES HARVEST: Retained 100% non-refundable social fund premiums from exit liquidation of member [{$member->firstname} {$member->lastname}].",
                    'running_balance'         => round($lastRetainedEarningsBalance + $grossInsuranceAccumulated, 2),
                    'logged_by_user_id'       => Auth::id() ?? 1
                ]);
            }

            // ==========================================================================
            // STEP 6: LIQUID CASH DISBURSEMENT OUTFLOW FROM MASTER RESERVES TILL
            // ==========================================================================
            if ($netCashRefunded > 0) {
                $liveReserveBal = DB::table('loan_reserves')->orderBy('id', 'desc')->value('balance') ?? 0;
                DB::table('loan_reserves')->insert([
                    'loan_id'          => null,
                    'repayment_id'     => null,
                    'type'             => 'drawdown',
                    'transaction_code' => strtoupper($request->transaction_code),
                    'description'      => "🔴 LIQUIDATION PAYOUT OUTFLOW: Liquid cash checkout refund paid out on account termination closure to: {$member->firstname} {$member->lastname}. [Channel: " . strtoupper($request->payout_channel) . "]",
                    'debit'            => $netCashRefunded,
                    'credit'           => 0,
                    'balance'          => round($liveReserveBal - $netCashRefunded, 2), 
                    'user_id'          => Auth::id() ?? 1,
                    'created_at'       => now(),
                    'updated_at'       => now()
                ]);
            }

            // ==========================================================================
            // STEP 7: COMMIT SNAPSHOT ENTRIES & INACTIVATE OPERATION LIFECYCLE
            // ==========================================================================
            $member->update(['borrower_status' => 'inactive']);

            MemberExitSettlement::updateOrCreate(
                ['borrower_id' => $id], 
                [
                    'exit_date'                 => now()->format('Y-m-d'),
                    'total_shares_withdrawn'    => $totalSharesRefund,
                    'total_insurance_withdrawn' => $totalInsuranceRefund, // Explicitly 0.00
                    'outstanding_loan_offset'   => $outstandingLoanOffset,
                    'unpaid_penalties_offset'   => $unpaidPenaltiesOffset,
                    'net_cash_refunded'         => $netCashRefunded,
                    'transaction_code'          => strtoupper($request->transaction_code),
                    'payout_channel'            => strtoupper($request->payout_channel),
                    'exit_reason_minutes'       => $request->exit_reason_minutes,
                    'authorized_by_user_id'     => Auth::id() ?? 1,
                    'updated_at'                => now()
                ]
            );

            // Audit Log security trace commit entry
            AuditLog::create([
                'user_id'     => Auth::id() ?? 1,
                'action'      => 'member_permanently_exited',
                'entity_type' => 'App\Models\Borrower',
                'entity_id'   => $id,
                'description' => "Fintech Liquidation Closed: Permanent exit profile settled for member [{$member->firstname} {$member->lastname}]. Net cash checkout payout: KES " . number_format($netCashRefunded, 2) . " distributed via " . strtoupper($request->payout_channel) . " [Transaction Ref: " . strtoupper($request->transaction_code) . "].",
                'admin_name'  => Auth::user()->name ?? 'System Security Room',
                'admin_email' => Auth::user()->email ?? 'admin@chama.internal',
                'ip_address'  => $request->ip()
            ]);

            return redirect()->route('borrowers.master_register')
                ->with('success', "🚀 Membership successfully terminated. Accounts cleared and capital liquidations re-balanced safely on disk columns.");
        });
    }



    /**
     * Compile and stream a clean, printable legal Clearance Certificate PDF statement.
     */
    public function downloadCertificatePdf($id)
    {
        $member = Borrower::findOrFail($id);

        $settlement = MemberExitSettlement::where('borrower_id', $id)->first();
        
        if (!$settlement) {
            return redirect()->back()->with('error', '🛑 Report Error: No finalized settlement entry logs found for this member profile.');
        }

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('financials.exports.member_clearance_pdf', compact('member', 'settlement'))
            ->setPaper('a4', 'portrait');

        return $pdf->download("Chama_Clearance_Certificate_{$member->firstname}_{$member->lastname}.pdf");
    }
} // 🚀 Final closing bracket of the MemberExitController class
