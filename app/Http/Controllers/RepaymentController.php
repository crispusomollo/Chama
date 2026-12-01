<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Models\Repayment;
use Illuminate\Http\Request;
use App\Services\LoanTimelineService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class RepaymentController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | CREATE REPAYMENT FORM
    |--------------------------------------------------------------------------
    */
    public function create(Request $request)
    {
        $loan = Loan::with('borrower')->findOrFail($request->loan_id);

        if (!$loan->canRepay()) {
            return redirect()
                ->route('loans.index')
                ->with('error', 'This loan cannot receive repayments.');
        }

        return view('repayments.create', compact('loan'));
    }

    /*
    |--------------------------------------------------------------------------
    | STORE REPAYMENT WITH SINGLE VAULT INFLOW ENTRY RECONCILIATION
    |--------------------------------------------------------------------------
    */
    /*public function store(Request $request)
    {
        $request->validate([
            'loan_id'          => 'required|exists:loans,id',
            'amount'           => 'required|numeric|min:1',
            'payment_method'   => 'required|string|in:cash,mpesa,bank',
            'payment_date'     => 'required|date',
            'transaction_code' => 'nullable|string|max:100',
            'notes'            => 'nullable|string|max:1000',
        ]);

        $loan = Loan::with('borrower')->findOrFail($request->loan_id);

        if (!$loan->canRepay()) {
            return back()->with('error', 'This loan is not eligible for repayment.');
        }

        if ($request->amount > $loan->balance) {
            return back()->with('error', 'Repayment amount exceeds outstanding loan balance.');
        }

        if ($loan->isCompleted()) {
            return back()->with('error', 'This loan has already been fully repaid.');
        }

        // Run transaction block to ensure absolute bookkeeping integrity
        DB::transaction(function () use ($request, $loan) {
            
            $cashCollected = (float) $request->amount;

            // 1. Clear unpaid Fines / Penalties first
            $unpaidFines = max(0, round(($loan->penalty_amount ?? 0) - ($loan->penalties_paid ?? 0), 2));
            $finesPaidNow = min($cashCollected, $unpaidFines);
            $afterFines = round($cashCollected - $finesPaidNow, 2);

            // 2. Clear remaining Loan Interest portion next
            $unpaidInterest = max(0, round(($loan->interest_amount ?? 0) - ($loan->interest_paid ?? 0), 2));
            $interestPaidNow = min($afterFines, $unpaidInterest);

            // 3. Remaining amount recovers Principal Capital
            $principalPaidNow = round($afterFines - $interestPaidNow, 2);

            // 1. Create the master ledger receipt collection record journal entry row
            $repayment = Repayment::create([
                'loan_id'          => $loan->id,
                'amount'           => $request->amount,
                'principal_paid' => $principalPaidNow, 
                'interest_paid' => $interestPaidNow,
                'fines_paid' => $finesPaidNow,
                'payment_method'   => $request->payment_method,
                'transaction_code' => strtoupper($request->transaction_code),
                'payment_status'   => 'completed',
                'status'           => 'completed',
                'payment_date'     => $request->payment_date,
                'notes'            => $request->notes,
                'received_by'      => Auth::id() ?? 1,
            ]);

            // 2. Distribute the cash chronologically across individual installment schedule slices
            $remainingCash = (float) $request->amount;

            $schedules = $loan->schedules()
                ->whereIn('status', ['pending', 'overdue', 'partial'])
                ->orderBy('installment_number', 'asc')
                ->get();

            foreach ($schedules as $schedule) {
                if ($remainingCash <= 0) { break; }

                $targetInstallmentAmount = $schedule->installment_amount ?? ($schedule->principal_amount + $schedule->interest_amount);
                $alreadyPaid = $schedule->paid_amount ?? 0;
                $currentDueBalance = round($targetInstallmentAmount - $alreadyPaid, 2);

                if ($currentDueBalance <= 0) { continue; }

                if ($remainingCash >= $currentDueBalance) {
                    $schedule->update([
                        'paid_amount'   => $targetInstallmentAmount,
                        'balance_after' => 0,
                        'status'        => 'paid'
                    ]);
                    $remainingCash = round($remainingCash - $currentDueBalance, 2);
                } else {
                    $newPaidTotal = round($alreadyPaid + $remainingCash, 2);
                    $schedule->update([
                        'paid_amount'   => $newPaidTotal,
                        'balance_after' => max(round($targetInstallmentAmount - $newPaidTotal, 2), 0),
                        'status'        => 'partial'
                    ]);
                    $remainingCash = 0;
                }
            }

            // ==========================================================================
            // 🚀 FIXED CO-INTEGRATION: SINGULAR CASH BOOK RESERVES UPDATE
            // ==========================================================================
            // Pulled completely outside the loop. Records exactly ONE single credit transaction row
            // for the exact incoming cash value collected, avoiding database inflation [source: 2].
            $lastReserveBalance = DB::table('loan_reserves')->orderBy('id', 'desc')->value('balance') ?? 0;
            $newReserveBalance = round($lastReserveBalance + $request->amount, 2);

            $reserveId = DB::table('loan_reserves')->insertGetId([
                'loan_id'          => $loan->id,
                'repayment_id'     => $repayment->id,
                'type'             => 'repayment_collection',
                'transaction_code' => strtoupper($request->transaction_code ?? 'RPY-RECON-' . $repayment->id),
                'description'      => "🟢 CASH INFLOW: Collected loan repayment installment of KES " . number_format($request->amount, 2) . " from member [{$loan->borrower->full_name}] via payment channel [" . strtoupper($request->payment_method) . "].",
                'debit'            => 0,
                'credit'           => $request->amount, // Credits exact single face value amount
                'balance'          => $newReserveBalance,
                'user_id'          => Auth::id() ?? 1,
                'created_at'       => now(),
                'updated_at'       => now()
            ]);

            /* 📜 SECURITY AUDIT TRAIL TIMELINE MANAGEMENT INSERTS
            \App\Models\AuditLog::create([
                'user_id'     => Auth::id() ?? 1,
                'action'      => 'reserve_revenue_harvested',
                'entity_type' => 'App\Models\LoanReserve',
                'entity_id'   => $reserveId,
                'description' => "Treasury Sync: Credited KES " . number_format($request->amount, 2) . " back into the loan reserve vault pool following successful installment payment verification for member {$loan->borrower->full_name}.",
                'admin_name'  => Auth::user()->name ?? 'System Officer',
                'admin_email' => Auth::user()->email ?? 'admin@chama.test',
                'ip_address'  => $request->ip()
            ]);*/

            // ==========================================================================
            // 🏆 OVERHAULED INTEGRATION: CENTRALIZED FINANCIAL AUDIT LOG ENTRY
            // ==========================================================================
            /* Captures the transaction data state and routes it to the financial stream [source: 2]
            \App\Services\AuditTrailService::log(
                'financial', 
                'repayment_collected', 
                "Treasury Sync: Collected installment repayment of KES " . number_format($request->amount, 2) . " from member [{$loan->borrower->full_name}] via payment channel [" . strtoupper($request->payment_method) . "].", 
                $repayment, 
                null, 
                ['amount' => $request->amount, 'payment_method' => $request->payment_method, 'transaction_code' => $request->transaction_code]
            );


            // 3. Trigger your model's running balance reconciliation engine
            $loan->recalculateLoan();

            // 4. Log the audit activity trail timeline
            LoanTimelineService::record(
                $loan,
                'repayment_received',
                'Repayment of KES ' . number_format($repayment->amount, 2) . ' received',
                [
                    'amount'           => $repayment->amount,
                    'receipt_number'   => $repayment->id,
                    'payment_method'   => $repayment->payment_method
                ]
            );
        });

        return redirect()
            ->route('repayments.show', $loan->id)
            ->with('success', '✨ Repayment recorded and central cash book vault records synchronized successfully.');
    }*/

    public function store(Request $request)
    {
        $request->validate([
            'loan_id'          => 'required|exists:loans,id',
            'amount'           => 'required|numeric|min:1',
            'payment_method'   => 'required|string|in:cash,mpesa,bank',
            'payment_date'     => 'required|date',
            'transaction_code' => 'nullable|string|max:100',
            'notes'            => 'nullable|string|max:1000',
        ]);

        $loan = Loan::with('borrower')->findOrFail($request->loan_id);

        if (!$loan->canRepay()) {
            return back()->with('error', 'This loan is not eligible for repayment.');
        }

        if ($request->amount > $loan->balance) {
            return back()->with('error', 'Repayment amount exceeds outstanding loan balance.');
        }

        if ($loan->isCompleted()) {
            return back()->with('error', 'This loan has already been fully repaid.');
        }

        DB::transaction(function () use ($request, $loan) {
            $cashCollected = (float) $request->amount;

            // 1. Clear unpaid Fines / Penalties first
            $unpaidFines = max(0, round(($loan->penalty_amount ?? 0) - ($loan->penalties_paid ?? 0), 2));
            $finesPaidNow = min($cashCollected, $unpaidFines);
            $afterFines = round($cashCollected - $finesPaidNow, 2);

            // 2. Clear remaining Loan Interest portion next
            $unpaidInterest = max(0, round(($loan->interest_amount ?? 0) - ($loan->interest_paid ?? 0), 2));
            $interestPaidNow = min($afterFines, $unpaidInterest);

            // 3. Remaining amount recovers Principal Capital
            $principalPaidNow = round($afterFines - $interestPaidNow, 2);

            // 4. Create the Repayment receipt record with itemized split
            $repayment = Repayment::create([
                'loan_id'          => $loan->id,
                'amount'           => $cashCollected,
                'principal_paid'   => $principalPaidNow,
                'interest_paid'    => $interestPaidNow,
                'fines_paid'       => $finesPaidNow,
                'payment_method'   => $request->payment_method,
                'transaction_code' => strtoupper($request->transaction_code),
                'payment_status'   => 'completed',
                'status'           => 'completed',
                'payment_date'     => $request->payment_date,
                'notes'            => $request->notes,
                'received_by'      => Auth::id() ?? 1,
            ]);

            // 5. Distribute cash across installment schedule slices
            $remainingCash = $cashCollected;
            $schedules = $loan->schedules()
                ->whereIn('status', ['pending', 'overdue', 'partial'])
                ->orderBy('installment_number', 'asc')
                ->get();

            foreach ($schedules as $schedule) {
                if ($remainingCash <= 0) { break; }
                $targetInstallmentAmount = $schedule->installment_amount ?? ($schedule->principal_amount + $schedule->interest_amount);
                $alreadyPaid = $schedule->paid_amount ?? 0;
                $currentDueBalance = round($targetInstallmentAmount - $alreadyPaid, 2);
                if ($currentDueBalance <= 0) { continue; }

                if ($remainingCash >= $currentDueBalance) {
                    $schedule->update(['paid_amount' => $targetInstallmentAmount, 'balance_after' => 0, 'status' => 'paid']);
                    $remainingCash = round($remainingCash - $currentDueBalance, 2);
                } else {
                    $newPaidTotal = round($alreadyPaid + $remainingCash, 2);
                    $schedule->update(['paid_amount' => $newPaidTotal, 'balance_after' => max(round($targetInstallmentAmount - $newPaidTotal, 2), 0), 'status' => 'partial']);
                    $remainingCash = 0;
                }
            }

            // 6. Track paid fines & interest on the loan and credit Loan Funding Reserve
            $loan->increment('penalties_paid', $finesPaidNow);
            $loan->increment('interest_paid', $interestPaidNow);

            $lastReserveBalance = round(DB::table('loan_reserves')->sum('credit') - DB::table('loan_reserves')->sum('debit'), 2);
            $newReserveBalance = round($lastReserveBalance + $cashCollected, 2);

            DB::table('loan_reserves')->insert([
                'loan_id'             => $loan->id,
                'repayment_id'        => $repayment->id,
                'type'                => 'repayment_collection',
                'transaction_code'    => strtoupper($request->transaction_code ?? 'RPY-RECON-' . $repayment->id),
                'description'         => "🟢 LOAN REPAYMENT: Collected KES " . number_format($cashCollected, 2) . " from [{$loan->borrower->full_name}] (Principal: KES " . number_format($principalPaidNow, 2) . " | Interest: KES " . number_format($interestPaidNow, 2) . " | Fines: KES " . number_format($finesPaidNow, 2) . ").",
                'debit'               => 0,
                'credit'              => $cashCollected,
                'principal_component' => $principalPaidNow,
                'interest_component'  => $interestPaidNow,
                'fines_component'     => $finesPaidNow,
                'balance'             => $newReserveBalance,
                'user_id'             => Auth::id() ?? 1,
                'created_at'          => now(),
                'updated_at'          => now()
            ]);

            \App\Services\AuditTrailService::log(
                'financial',
                'repayment_collected',
                "Treasury Sync: Collected repayment of KES " . number_format($cashCollected, 2) . " from [{$loan->borrower->full_name}] (Principal: {$principalPaidNow}, Interest: {$interestPaidNow}, Fines: {$finesPaidNow}).",
                $repayment,
                null,
                ['amount' => $cashCollected, 'principal_paid' => $principalPaidNow, 'interest_paid' => $interestPaidNow, 'fines_paid' => $finesPaidNow]
            );

            $loan->recalculateLoan();

            LoanTimelineService::record(
                $loan,
                'repayment_received',
                'Repayment of KES ' . number_format($repayment->amount, 2) . ' received',
                ['amount' => $repayment->amount, 'receipt_number' => $repayment->id, 'payment_method' => $repayment->payment_method]
            );
        });

        return redirect()
            ->route('repayments.show', $loan->id)
            ->with('success', '✨ Repayment recorded and Loan Funding Reserve synchronized successfully.');
    }

    /*
    |--------------------------------------------------------------------------
    | REPAYMENT LEDGER LIST DETAIL VIEW
    |--------------------------------------------------------------------------
    */
    public function show($id)
    {
        $loan = Loan::with([
            'borrower', 'repayments', 'schedules' => function($query) { $query->orderBy('installment_number', 'asc'); }
        ])->findOrFail($id);

        $repayments = Repayment::where('loan_id', $loan->id)->latest()->paginate(10);

        $totalPaid = $loan->totalRepaid();
        $outstanding = $loan->balance;
        $totalTransactions = $repayments->total();

        $latestPayment = Repayment::where('loan_id', $loan->id)->latest('payment_date')->first();

        $completionRate = ($loan->total_payable > 0) ? ($totalPaid / $loan->total_payable) * 100 : 0;
        $loanSchedules = $loan->schedules;

        return view('repayments.show', compact('loan', 'repayments', 'totalPaid', 'outstanding', 'totalTransactions', 'latestPayment', 'completionRate', 'loanSchedules'));
    }

    public function receipt($id)
    {
        $repayment = Repayment::with(['loan.borrower'])->findOrFail($id);
        return view('repayments.receipt', compact('repayment'));
    }

    public function masterReceipt($id)
    {
        $repayment = Repayment::with('loan.borrower')->findOrFail($id);
        $breakdowns = \App\Models\LoanSchedule::where('loan_id', $repayment->loan_id)->orderBy('due_date', 'asc')->get();
        $currencyBase = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';

        return view('repayments.master_receipt', compact('repayment', 'breakdowns', 'currencyBase'));
    }

    public function loanScheduleTimeline($loanId)
    {
        $loan = Loan::with('borrower')->findOrFail($loanId);
        $schedules = \App\Models\LoanSchedule::where('loan_id', $loanId)->orderBy('due_date', 'asc')->get();
        $currencyBase = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';

        return view('loans.schedule_view', compact('loan', 'schedules', 'currencyBase'));
    }
}
