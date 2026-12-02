<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Expense;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ExpenseController extends Controller
{
    /**
     * Display a paginated listing of group operational expenditures.
     */
    public function index(Request $request)
    {
        // Enforce strict administrative vetting clearance security gates
        $isAdmin = Auth::user()->hasRole('admin') || Auth::user()->email === 'admin@chama.test';
        if (!$isAdmin) { abort(403, 'Unauthorized registry access.'); }

        $query = Expense::with('recorder');

        // Optional filter parameters intercept
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        $expenses = $query->latest('expense_date')->paginate(10);

        // Fetch analytical totals grouped on disk columns for real-time KPI card tracking indicators
        $categoryTotals = Expense::selectRaw('category, SUM(amount) as total')
            ->groupBy('category')
            ->pluck('total', 'category')
            ->toArray();

        $grossExpensesTotal = Expense::sum('amount');

        /*$expensesVaultBalance = round(
            \DB::table('loan_reserves')->where('vault', 'expenses_vault')->sum('credit')
            - \DB::table('loan_reserves')->where('vault', 'expenses_vault')->sum('debit'),
            2
        );*/

        $expensesVaultBalance = round(
            \DB::table('expenses_vault_ledgers')->sum('credit')
            - \DB::table('expenses_vault_ledgers')->sum('debit'),
            2
        );

        $vaultMovements = \DB::table('expenses_vault_ledgers')
            ->leftJoin('users', 'expenses_vault_ledgers.user_id', '=', 'users.id')
            ->select('expenses_vault_ledgers.*', 'users.name as officer_name')
            ->orderBy('expenses_vault_ledgers.id', 'desc')
            ->limit(10)
            ->get();

        return view('financials.expenses', compact('expenses', 'categoryTotals', 'grossExpensesTotal', 'expensesVaultBalance', 'vaultMovements'));

        //$expensesVaultBalance = \DB::table('expenses_vault_ledgers')->orderBy('id', 'desc')->value('balance') ?? 0;

        //return view('financials.expenses', compact('expenses', 'categoryTotals', 'grossExpensesTotal', 'expensesVaultBalance'));

        //return view('financials.expenses', compact('expenses', 'categoryTotals', 'grossExpensesTotal', 'expensesVaultBalance'));

        //return view('financials.expenses', compact('expenses', 'categoryTotals', 'grossExpensesTotal'));
    }

    /*
     * Validate and commit a fresh administrative expenditure entry voucher on disk.
     *
    public function store(Request $request)
    {
        $isAdmin = Auth::user()->hasRole('admin') || Auth::user()->email === 'admin@chama.test';
        if (!$isAdmin) { abort(403, 'Unauthorized action.'); }

        $request->validate([
            'expense_date'     => 'required|date|before_or_equal:today',
            'category'         => 'required|string|in:stationery,transport,refreshments,statutory_fees,other',
            'amount'           => 'required|numeric|min:1',
            'payment_method'   => 'required|string|in:cash,bank_wire,mpesa',
            'reference_number' => 'nullable|string|max:100',
            'description'      => 'required|string|min:5|max:1000',
            'attachment'       => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120', // Limit file size bounds to 5MB
        ]);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('expense_vouchers', 'public');
        }

        $expense = Expense::create([
            'expense_date'        => $request->expense_date,
            'category'            => $request->category,
            'amount'              => $request->amount,
            'payment_method'      => $request->payment_method,
            'reference_number'    => strtoupper($request->reference_number),
            'description'         => $request->description,
            'recorded_by_user_id' => Auth::id() ?? 1,
            'attachment_path'     => $attachmentPath,
        ]);

        // AUTOMATED GENERAL AUDIT TRAILS ENTRY MAPPING
        AuditLog::create([
            'user_id'     => Auth::id() ?? 1,
            'action'      => 'expense_logged',
            'entity_type' => 'App\Models\Expense',
            'entity_id'   => $expense->id,
            'description' => "Operational Outlay Logged: Voucher #" . $expense->id . " processed under category [" . strtoupper($expense->category) . "] amounting to KES " . number_format($expense->amount, 2) . " via payment channel [" . strtoupper($expense->payment_method) . "].",
            'admin_name'  => Auth::user()->name ?? 'System Officer',
            'admin_email' => Auth::user()->email ?? 'admin@chama.test',
            'ip_address'  => $request->ip()
        ]);

        return redirect()->route('expenses.index')
            ->with('success', '✨ Operational expenditure transaction successfully logged and verified.');
    }*/

    /**
     * Validate and commit a fresh administrative expenditure entry voucher on disk.
     * 🚀 REFACTORED: Couples outlays directly to central loan reserves to protect cash base formulas.
     */
    public function store(Request $request)
    {
        $isAdmin = Auth::user()->hasRole('admin') || Auth::user()->email === 'admin@chama.test';
        if (!$isAdmin) { abort(403, 'Unauthorized action.'); }

        $request->validate([
            'expense_date'     => 'required|date|before_or_equal:today',
            'category'         => 'required|string|in:stationery,transport,refreshments,statutory_fees,other',
            'amount'           => 'required|numeric|min:1',
            'payment_method'   => 'required|string|in:cash,bank_wire,mpesa',
            'reference_number' => 'nullable|string|max:100',
            'description'      => 'required|string|min:5|max:1000',
            'attachment'       => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('expense_vouchers', 'public');
        }

        // Enforce Expenses Sub-Vault liquidity guardrail
        /*$expensesVaultBalance = round(
            \DB::table('loan_reserves')->where('vault', 'expenses_vault')->sum('credit')
            - \DB::table('loan_reserves')->where('vault', 'expenses_vault')->sum('debit'),
            2
        );

        if ((float) $request->amount > $expensesVaultBalance) {
            return redirect()->back()
                ->withInput()
                ->with('error', '⚠️ Insufficient Expenses Sub-Vault Balance (Available: KES ' . number_format($expensesVaultBalance, 2) . '). Please transfer funds from the Central Vault first.');
        }*/

        $expensesVaultBalance = \DB::table('expenses_vault_ledgers')->orderBy('id', 'desc')->value('balance') ?? 0;

        if ((float) $request->amount > $expensesVaultBalance) {
            return redirect()->back()
                ->withInput()
                ->with('error', '⚠️ Insufficient Expenses Sub-Vault Balance (Available: KES ' . number_format($expensesVaultBalance, 2) . '). Please transfer funds from the Central Vault first.');
        }


        // Execute database transaction block to ensure data consistency
        //return \DB::transaction(function () use ($request, $attachmentPath) {
        return \DB::transaction(function () use ($request, $attachmentPath, $expensesVaultBalance) {

            $expense = Expense::create([
                'expense_date'        => $request->expense_date,
                'category'            => $request->category,
                'amount'              => $request->amount,
                'payment_method'      => $request->payment_method,
                'reference_number'    => strtoupper($request->reference_number),
                'description'         => $request->description,
                'recorded_by_user_id' => Auth::id() ?? 1,
                'attachment_path'     => $attachmentPath,
            ]);

            // CO-INTEGRATION: Deduct cash out of the central group funding reserve till table
            $lastVaultBal = \DB::table('loan_reserves')->orderBy('id', 'desc')->value('balance') ?? 0;
            /*\DB::table('loan_reserves')->insert([
                'loan_id'          => null,
                'repayment_id'     => null,
                'type'             => 'drawdown',
                'transaction_code' => strtoupper($request->reference_number ?? 'EXP-VCHR-' . $expense->id),
                'description'      => "🔴 OPERATIONAL OUTFLOW: Settled Expense Voucher #{$expense->id} [Category: " . strtoupper($expense->category) . "] using central accumulated group interest profits.",
                'debit'            => $expense->amount,
                'credit'           => 0,
                'balance'          => round($lastVaultBal - $expense->amount, 2),
                'user_id'          => Auth::id() ?? 1,
                'created_at'       => now(),
                'updated_at'       => now()
            ]);*/

            // CO-INTEGRATION: Deduct cash out of the Expenses Sub-Vault
            /*\DB::table('loan_reserves')->insert([
                'vault'            => 'expenses_vault',
                'loan_id'          => null,
                'repayment_id'     => null,
                'type'             => 'drawdown',
                'transaction_code' => strtoupper($request->reference_number ?? 'EXP-VCHR-' . $expense->id),
                'description'      => "🔴 OPERATIONAL OUTFLOW: Settled Expense Voucher #{$expense->id} [Category: " . strtoupper($expense->category) . "] from Expenses Sub-Vault.",
                'debit'            => $expense->amount,
                'credit'           => 0,
                'balance'          => round($expensesVaultBalance - $expense->amount, 2),
                'user_id'          => Auth::id() ?? 1,
                'created_at'       => now(),
                'updated_at'       => now()
            ]);*/

            \DB::table('expenses_vault_ledgers')->insert([
                'type'             => 'expense_payout',
                'transaction_code' => strtoupper($request->reference_number ?? 'EXP-VCHR-' . $expense->id),
                'description'      => "🔴 OPERATIONAL OUTFLOW: Settled Expense Voucher #{$expense->id} [" . strtoupper($expense->category) . "].",
                'debit'            => $expense->amount,
                'credit'           => 0,
                'balance'          => round($expensesVaultBalance - $expense->amount, 2),
                'user_id'          => Auth::id() ?? 1,
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);


            /* AUTOMATED GENERAL AUDIT TRAILS ENTRY MAPPING
            AuditLog::create([
                'user_id'     => Auth::id() ?? 1,
                'action'      => 'expense_logged',
                'entity_type' => 'App\Models\Expense',
                'entity_id'   => $expense->id,
                'description' => "Operational Outlay Logged: Voucher #" . $expense->id . " processed under category [" . strtoupper($expense->category) . "] amounting to KES " . number_format($expense->amount, 2) . " via payment channel [" . strtoupper($expense->payment_method) . "].",
                'admin_name'  => Auth::user()->name ?? 'System Officer',
                'admin_email' => Auth::user()->email ?? 'admin@chama.test',
                'ip_address'  => $request->ip()
            ]);*/

            // ==========================================================================
            // 🏆 OVERHAULED INTEGRATION: CENTRALIZED SYSTEM AUDIT LOG ENTRY
            // ==========================================================================
            // Captures the expenditure voucher data state and routes it to the system stream [source: 2]
            \App\Services\AuditTrailService::log(
                'system', 
                'expense_logged', 
                "Operational Outlay Logged: Voucher #{$expense->id} processed under category [" . strtoupper($expense->category) . "] amounting to KES " . number_format($expense->amount, 2) . " via payment channel [" . strtoupper($expense->payment_method) . "].", 
                $expense, 
                null, 
                $expense->toArray()
            );


            return redirect()->route('expenses.index')
                ->with('success', '✨ Operational expenditure transaction successfully logged and verified.');
        });
    }


    /**
     * Erase an erroneous voucher record and wipe attached scan slips from storage disks safely.
     */
    /*public function destroy($id)
    {
        if (!Auth::user()->hasRole('admin')) { abort(403, 'Unauthorized structural erasure action.'); }

        $expense = Expense::findOrFail($id);

        if ($expense->attachment_path && Storage::disk('public')->exists($expense->attachment_path)) {
            Storage::disk('public')->delete($expense->attachment_path);
        }

        $expense->delete();

        return redirect()->route('expenses.index')
            ->with('success', '🗑️ Expenditure voucher record cleared and sub-ledger tracks re-balanced successfully.');
    }*/
    
    /**
     * Erase an erroneous voucher record and wipe attached scan slips from storage disks safely.
     */
    public function destroy($id)
    {
        if (!Auth::user()->hasRole('admin')) { abort(403, 'Unauthorized structural erasure action.'); }

        $expense = Expense::findOrFail($id);

        \DB::transaction(function () use ($expense) {
            $currentBal = round(
                \DB::table('expenses_vault_ledgers')->sum('credit')
                - \DB::table('expenses_vault_ledgers')->sum('debit'),
                2
            );

            /*\DB::table('expenses_vault_ledgers')->insert([
                'type'             => 'central_vault_allocation',
                'transaction_code' => 'REV-EXP-' . $expense->id,
                'description'      => "🔄 REVERSAL CREDIT: Restored deleted Expense Voucher #{$expense->id} to Expenses Sub-Vault.",
                'debit'            => 0,
                'credit'           => $expense->amount,
                'balance'          => round($currentBal + $expense->amount, 2),
                'user_id'          => Auth::id() ?? 1,
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);*/

            \DB::table('expenses_vault_ledgers')->insert([
                'type'             => 'expense_reversal',
                'transaction_code' => 'REV-EXP-' . $expense->id,
                'description'      => "🔄 REVERSAL CREDIT: Restored deleted Expense Voucher #{$expense->id} to Expenses Sub-Vault.",
                'debit'            => 0,
                'credit'           => $expense->amount,
                'balance'          => round($currentBal + $expense->amount, 2),
                'user_id'          => Auth::id() ?? 1,
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);

            if ($expense->attachment_path && Storage::disk('public')->exists($expense->attachment_path)) {
                Storage::disk('public')->delete($expense->attachment_path);
            }

            $expense->delete();
        });

        return redirect()->route('expenses.index')
            ->with('success', '🗑️ Expenditure voucher record cleared and Expenses Sub-Vault balance restored.');
    }


    /**
     * Compile and stream a comprehensive historical expenditure book straight to an Excel Spreadsheet file format.
     */
    public function exportExcel(Request $request)
    {
        $query = Expense::with('recorder');
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }
        $expenses = $query->latest('expense_date')->get();
        $grossExpensesTotal = $expenses->sum('amount');

        return response()->streamDownload(function () use ($expenses, $grossExpensesTotal) {
            echo view('financials.exports.expenses_excel', compact('expenses', 'grossExpensesTotal'))->render();
        }, 'Chama_Operational_Expenses_Report_' . date('Ymd') . '.xls', [
            'Content-Type' => 'application/vnd.ms-excel',
            'Cache-Control' => 'max-age=0'
        ]);
    }

    /**
     * Compile and stream an audited corporate operational expenditure book directly to an A4 landscape paper PDF matrix.
     */
    public function exportPdf(Request $request)
    {
        $query = Expense::with('recorder');
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }
        $expenses = $query->latest('expense_date')->get();
        $grossExpensesTotal = $expenses->sum('amount');

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('financials.exports.expenses_pdf', compact('expenses', 'grossExpensesTotal'))
            ->setPaper('a4', 'landscape'); // Landscape layout accommodates high column densities beautifully

        return $pdf->download('Chama_Operational_Expenses_Statement_' . date('Y-m-d') . '.pdf');
    }

}

