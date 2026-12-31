<?php

namespace App\Http\Controllers;

use App\Models\ShareLedger;
use App\Models\InsuranceLedger;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;

class LedgerController extends Controller
{
    /**
     * Display the primary Financials Operations Hub with an error-free Bank Reconciliation Board.
     * 🏁 RESOLVES DISCREPANCY: Pulls straight from master journals and factor in investment outlays/yields.
     */
    public function financialsIndex(Request $request)
    {
        // Enforce strict administrative clearance gates
        $isAdmin = auth()->user()->hasRole('admin') || auth()->user()->email === 'admin@chama.test';
        if (!$isAdmin) { abort(403, 'Unauthorized registry access.'); }

        // Isolate the root internal system vault account to prevent double-counting loops
        $vaultProfileId = DB::table('borrowers')
            ->where('tax_id', 'PIN-CHAMA-VAULT')
            ->value('id') ?? 0;

        // ==========================================================================
        // 📊 GATHER SUB-LEDGER METRICS (FOR INFO DISPLAY CARDS ONLY)
        // ==========================================================================
        $grossSharesCredited = DB::table('share_ledgers')->where('borrower_id', '!=', $vaultProfileId)->sum('credit');
        $grossSharesDebited  = DB::table('share_ledgers')->where('borrower_id', '!=', $vaultProfileId)->sum('debit');
        $netSharesInPool     = max(0, $grossSharesCredited - $grossSharesDebited);

        $grossInsCredited    = DB::table('insurance_ledgers')->where('borrower_id', '!=', $vaultProfileId)->sum('credit');
        $grossInsDebited     = DB::table('insurance_ledgers')->where('borrower_id', '!=', $vaultProfileId)->sum('debit');
        $netInsuranceInPool  = max(0, $grossInsCredited - $grossInsDebited);

        // ==========================================================================
        // 🧮 UNIFIED INFLOWS MATRIX LOGIC (PURE MASTER LEDGER ENTRIES)
        // ==========================================================================
        /*$boardSeedCapitalInjection = DB::table('loan_reserves')->where('type', 'injection')->sum('credit');
        $totalContributionsInVault = DB::table('loan_reserves')->where('type', 'contribution_deposit')->sum('credit');
        $totalRepaymentsCollected  = DB::table('loan_reserves')->where('type', 'repayment_collection')->sum('credit');
        
        // Comprehensive Gross Inflow Pool Aggregate
        $grossInflowsPool = $boardSeedCapitalInjection + $totalContributionsInVault + $totalRepaymentsCollected;

        // ==========================================================================
        // 🧮 UNIFIED OUTFLOWS MATRIX LOGIC (PURE MASTER LEDGER DEBITS)
        // =================───────────────────======================================
        $totalLoansDisbursedOut    = DB::table('loan_reserves')->where('type', 'disbursement')->sum('debit');
        $totalDrawdownsIssued      = DB::table('loan_reserves')->where('type', 'drawdown')->sum('debit');
        
        // Comprehensive Gross Outflow Pool Aggregate
        $grossOutflowsPool = $totalLoansDisbursedOut + $totalDrawdownsIssued;

        // ==========================================================================
        // 🚀 INJECTED INVESTMENT PARAMETERS WORKSPACE
        /* ==========================================================================
        // Query deployed investment cash outlays out of your new ledger tracking table (Your KES 50,000)
        $totalInvestmentOutlays = DB::table('investment_ledger_entries')
            ->where('transaction_type', 'capital_outlay')
            ->sum('amount');

        // Query realized dividend returns / asset interest yielded back to the chama
        $totalInvestmentReturns = DB::table('investment_ledger_entries')
            ->where('transaction_type', 'dividend_return')
            ->sum('amount');*/
        
        // 🚀 INJECTED INVESTMENT PARAMETERS WORKSPACE (DEFENSIVE SCHEMA CHECK)
        // ==========================================================================
        /*$totalInvestmentOutlays = 0.00;
        $totalInvestmentReturns = 0.00;

        // Verify if your investment migration file has actively mounted the table structure on disk
        if (\Illuminate\Support\Facades\Schema::hasTable('investment_ledger_entries')) {
            $totalInvestmentOutlays = DB::table('investment_ledger_entries')
                ->where('transaction_type', 'capital_outlay')
                ->sum('amount');

            $totalInvestmentReturns = DB::table('investment_ledger_entries')
                ->where('transaction_type', 'dividend_return')
                ->sum('amount');
        }


        /* ==========================================================================
        // ⚖️ THE SOLID REFINED BANK RECONCILIATION BALANCING EQUATION
        // ==========================================================================
        // Expected Cash Book: Inflows (Vault + Invest Yields) minus Outflows (Vault)
        $computedSystemCashBookBase = round(
            ($grossInflowsPool + $totalInvestmentReturns) - ($grossOutflowsPool), 
            2
        );

        // Fetch your live running central vault reserve wallet balance row from disk
        $currentVaultReserveBalance = DB::table('loan_reserves')->orderBy('id', 'desc')->value('balance') ?? 0;
        
        // Mismatch delta variance scales perfectly to 0.00, restoring the green banner status!
        $reconciliationVarianceDelta = round($computedSystemCashBookBase - $currentVaultReserveBalance, 2);*/

        // ==========================================================================
        // ⚖️ THE SOLID REFINED BANK RECONCILIATION BALANCING EQUATION (RECONCILED)
        // ==========================================================================
        // FIXED: Remove the duplicate investment yield parameter wrapper.
        // Because $grossInflowsPool already tracks the investment returns via loan_reserves,
        // adding it here creates an artificial 5,000 KES duplication delta mismatch.
        /*$computedSystemCashBookBase = round(
            $grossInflowsPool - $grossOutflowsPool, 
            2
        );

        // Fetch your live running central vault reserve wallet balance row from disk
        $currentVaultReserveBalance = DB::table('loan_reserves')->orderBy('id', 'desc')->value('balance') ?? 0;
        
        // Mismatch delta variance scales perfectly to 0.00, keeping your control desk clean!
        $reconciliationVarianceDelta = round($computedSystemCashBookBase - $currentVaultReserveBalance, 2);


        // Query cumulative permanent corporate equity from your exits extraction ledger
        $totalRetainedGroupEarnings = DB::table('retained_earnings_ledger')->orderBy('id', 'desc')->value('running_balance') ?? 0.00;

        return view('financials.index', compact(
            'grossSharesCredited', 'grossSharesDebited', 'netSharesInPool',
            'grossInsCredited', 'grossInsDebited', 'netInsuranceInPool',
            'computedSystemCashBookBase', 'currentVaultReserveBalance', 'reconciliationVarianceDelta',
            'totalRetainedGroupEarnings', 'boardSeedCapitalInjection', 'grossInflowsPool', 'grossOutflowsPool',
            'totalInvestmentOutlays', 'totalInvestmentReturns'
        ));*/

        // ==========================================================================
        // 🧮 UNIFIED INFLOWS & OUTFLOWS MATRIX (PURE CASH BASIS ACROSS ALL VAULTS)
        // ==========================================================================
        /*$boardSeedCapitalInjection = DB::table('loan_reserves')->where('type', 'injection')->sum('credit');
        $totalContributionsInVault = DB::table('loan_reserves')->where('type', 'contribution_deposit')->sum('credit');
        $totalRepaymentsCollected  = DB::table('loan_reserves')->where('type', 'repayment_collection')->sum('credit');
        $grossInflowsPool = round($boardSeedCapitalInjection + $totalContributionsInVault + $totalRepaymentsCollected, 2);

        // Gross Outflows = Net Loan Disbursements + Expenses + Welfare Claims Payouts
        $totalLoansDisbursedOut = DB::table('loan_reserves')->where('type', 'disbursement')->sum('debit');
        $totalDrawdownsIssued   = DB::table('loan_reserves')->where('type', 'drawdown')->sum('debit');
        $grossOutflowsPool = round($totalLoansDisbursedOut + $totalDrawdownsIssued, 2);

        // Live Individual Sub-Vault Liquidity Balances
        $centralVaultBalance = round(
            DB::table('loan_reserves')->where('vault', 'central_vault')->sum('credit')
            - DB::table('loan_reserves')->where('vault', 'central_vault')->sum('debit'),
            2
        );
        $loanReserveBalance = round(
            DB::table('loan_reserves')->where('vault', 'loan_reserve')->sum('credit')
            - DB::table('loan_reserves')->where('vault', 'loan_reserve')->sum('debit'),
            2
        );
        $expensesVaultBalance = round(
            DB::table('loan_reserves')->where('vault', 'expenses_vault')->sum('credit')
            - DB::table('loan_reserves')->where('vault', 'expenses_vault')->sum('debit'),
            2
        );

        $currentVaultReserveBalance = round($centralVaultBalance + $loanReserveBalance + $expensesVaultBalance, 2);
        $computedSystemCashBookBase = round($grossInflowsPool - $grossOutflowsPool, 2);
        $reconciliationVarianceDelta = round($computedSystemCashBookBase - $currentVaultReserveBalance, 2);

        $totalInvestmentOutlays = 0.00;
        $totalInvestmentReturns = 0.00;
        if (\Illuminate\Support\Facades\Schema::hasTable('investment_ledger_entries')) {
            $totalInvestmentOutlays = DB::table('investment_ledger_entries')->where('transaction_type', 'capital_outlay')->sum('amount');
            $totalInvestmentReturns = DB::table('investment_ledger_entries')->where('transaction_type', 'dividend_return')->sum('amount');
        }

        $totalRetainedGroupEarnings = DB::table('retained_earnings_ledger')->orderBy('id', 'desc')->value('running_balance') ?? 0.00;

        return view('financials.index', compact(
            'grossSharesCredited', 'grossSharesDebited', 'netSharesInPool',
            'grossInsCredited', 'grossInsDebited', 'netInsuranceInPool',
            'computedSystemCashBookBase', 'currentVaultReserveBalance', 'reconciliationVarianceDelta',
            'centralVaultBalance', 'loanReserveBalance', 'expensesVaultBalance',
            'totalRetainedGroupEarnings', 'boardSeedCapitalInjection', 'grossInflowsPool', 'grossOutflowsPool',
            'totalInvestmentOutlays', 'totalInvestmentReturns'
        ));*/

        // 1. GROSS SYSTEM INFLOWS POOL (Member Contributions + External Board Injections + Loan Repayments)
        //$totalContributionsInVault = DB::table('central_vault_ledgers')->where('type', 'contribution_deposit')->sum('credit');
        /*$totalContributionsInVault = round(
            DB::table('central_vault_ledgers')->where('type', 'contribution_deposit')->sum('credit')
            - DB::table('central_vault_ledgers')->where('type', 'contribution_reversal')->sum('debit'),
            2
        );*/
        $totalContributionsInVault = round(
            DB::table('central_vault_ledgers')->whereIn('type', ['contribution_deposit', 'contribution_penalty'])->sum('credit')
            - DB::table('central_vault_ledgers')->where('type', 'contribution_reversal')->sum('debit'),
            2
        );
        $boardSeedCapitalInjection = DB::table('loan_reserves')->where('type', 'injection')->sum('credit');
        $totalRepaymentsCollected  = DB::table('loan_reserves')->where('type', 'repayment_collection')->sum('credit');
        $grossInflowsPool = round($boardSeedCapitalInjection + $totalContributionsInVault + $totalRepaymentsCollected, 2);

        // 2. GROSS SYSTEM OUTFLOWS POOL (Net Loan Disbursements + Expenses Paid + Welfare Claims Paid)
        /*
        $totalLoansDisbursedOut = DB::table('loan_reserves')->where('type', 'disbursement')->sum('debit');
        $totalLoanDrawdowns     = DB::table('loan_reserves')->where('type', 'drawdown')->sum('debit');
        //$totalExpensesPaidOut   = DB::table('expenses_vault_ledgers')->where('type', 'expense_payout')->sum('debit');
        $totalExpensesPaidOut = round(
            DB::table('expenses_vault_ledgers')->where('type', 'expense_payout')->sum('debit')
            - DB::table('expenses_vault_ledgers')->where('type', 'expense_reversal')->sum('credit'),
            2
        );
        $totalWelfarePaidOut    = DB::table('central_vault_ledgers')->where('type', 'welfare_payout')->sum('debit');
        $grossOutflowsPool = round($totalLoansDisbursedOut + $totalLoanDrawdowns + $totalExpensesPaidOut + $totalWelfarePaidOut, 2);
        */

        // 2. GROSS SYSTEM OUTFLOWS POOL (Net Loan Disbursements + Expenses Paid + Welfare Claims Paid)
        $totalLoansDisbursedOut = round(
            DB::table('loan_reserves')->where('type', 'disbursement')->sum('debit')
            - DB::table('loan_reserves')->where('type', 'loan_reversal')->sum('credit'),
            2
        );
        $totalLoanDrawdowns     = DB::table('loan_reserves')->where('type', 'drawdown')->sum('debit');
        $totalExpensesPaidOut = round(
            DB::table('expenses_vault_ledgers')->where('type', 'expense_payout')->sum('debit')
            - DB::table('expenses_vault_ledgers')->where('type', 'expense_reversal')->sum('credit'),
            2
        );
        $totalWelfarePaidOut    = DB::table('central_vault_ledgers')->where('type', 'welfare_payout')->sum('debit');
        $grossOutflowsPool = round($totalLoansDisbursedOut + $totalLoanDrawdowns + $totalExpensesPaidOut + $totalWelfarePaidOut, 2);

        // 3. INDIVIDUAL DEDICATED VAULT BALANCES
        $centralVaultBalance  = round(DB::table('central_vault_ledgers')->sum('credit') - DB::table('central_vault_ledgers')->sum('debit'), 2);
        $loanReserveBalance   = round(DB::table('loan_reserves')->sum('credit') - DB::table('loan_reserves')->sum('debit'), 2);
        $expensesVaultBalance = round(DB::table('expenses_vault_ledgers')->sum('credit') - DB::table('expenses_vault_ledgers')->sum('debit'), 2);

        $currentVaultReserveBalance  = round($centralVaultBalance + $loanReserveBalance + $expensesVaultBalance, 2);
        $computedSystemCashBookBase  = round($grossInflowsPool - $grossOutflowsPool, 2);
        $reconciliationVarianceDelta = round($computedSystemCashBookBase - $currentVaultReserveBalance, 2);

        $totalInvestmentOutlays = 0.00;
        $totalInvestmentReturns = 0.00;
        if (\Illuminate\Support\Facades\Schema::hasTable('investment_ledger_entries')) {
            $totalInvestmentOutlays = DB::table('investment_ledger_entries')->where('transaction_type', 'capital_outlay')->sum('amount');
            $totalInvestmentReturns = DB::table('investment_ledger_entries')->where('transaction_type', 'dividend_return')->sum('amount');
        }

        $totalRetainedGroupEarnings = DB::table('retained_earnings_ledger')->orderBy('id', 'desc')->value('running_balance') ?? 0.00;

        return view('financials.index', compact(
            'grossSharesCredited', 'grossSharesDebited', 'netSharesInPool',
            'grossInsCredited', 'grossInsDebited', 'netInsuranceInPool',
            'computedSystemCashBookBase', 'currentVaultReserveBalance', 'reconciliationVarianceDelta',
            'centralVaultBalance', 'loanReserveBalance', 'expensesVaultBalance',
            'totalRetainedGroupEarnings', 'boardSeedCapitalInjection', 'grossInflowsPool', 'grossOutflowsPool',
            'totalInvestmentOutlays', 'totalInvestmentReturns'
        ));

    }

    
    /*
    public function exportReconciliationPdf()
    {
        //$totalContributionsInVault = DB::table('central_vault_ledgers')->where('type', 'contribution_deposit')->sum('credit');
        /*$totalContributionsInVault = round(
            DB::table('central_vault_ledgers')->where('type', 'contribution_deposit')->sum('credit')
            - DB::table('central_vault_ledgers')->where('type', 'contribution_reversal')->sum('debit'),
            2
        );*/
        
        /*$totalContributionsInVault = round(
            DB::table('central_vault_ledgers')->whereIn('type', ['contribution_deposit', 'contribution_penalty'])->sum('credit')
            - DB::table('central_vault_ledgers')->where('type', 'contribution_reversal')->sum('debit'),
            2
        );
        $boardSeedCapitalInjection = DB::table('loan_reserves')->where('type', 'injection')->sum('credit');
        $totalRepaymentsCollected  = DB::table('loan_reserves')->where('type', 'repayment_collection')->sum('credit');
        $grossInflowsPool          = round($boardSeedCapitalInjection + $totalContributionsInVault + $totalRepaymentsCollected, 2);
        *

        $totalLoansDisbursedOut = round(
            DB::table('loan_reserves')->where('type', 'disbursement')->sum('debit')
            - DB::table('loan_reserves')->where('type', 'loan_reversal')->sum('credit'),
            2
        );
        $totalLoanDrawdowns     = DB::table('loan_reserves')->where('type', 'drawdown')->sum('debit');
        $totalExpensesPaidOut   = round(
            DB::table('expenses_vault_ledgers')->where('type', 'expense_payout')->sum('debit')
            - DB::table('expenses_vault_ledgers')->where('type', 'expense_reversal')->sum('credit'),
            2
        );
        $totalWelfarePaidOut = DB::table('central_vault_ledgers')->where('type', 'welfare_payout')->sum('debit');
        $grossOutflowsPool   = round($totalLoansDisbursedOut + $totalLoanDrawdowns + $totalExpensesPaidOut + $totalWelfarePaidOut, 2);

        $totalLoansDisbursedOut = DB::table('loan_reserves')->where('type', 'disbursement')->sum('debit');
        $totalLoanDrawdowns     = DB::table('loan_reserves')->where('type', 'drawdown')->sum('debit');
        $totalExpensesPaidOut   = round(
            DB::table('expenses_vault_ledgers')->where('type', 'expense_payout')->sum('debit')
            - DB::table('expenses_vault_ledgers')->where('type', 'expense_reversal')->sum('credit'),
            2
        );
        $totalWelfarePaidOut = DB::table('central_vault_ledgers')->where('type', 'welfare_payout')->sum('debit');
        $grossOutflowsPool   = round($totalLoansDisbursedOut + $totalLoanDrawdowns + $totalExpensesPaidOut + $totalWelfarePaidOut, 2);

        $centralVaultBalance  = round(DB::table('central_vault_ledgers')->sum('credit') - DB::table('central_vault_ledgers')->sum('debit'), 2);
        $loanReserveBalance   = round(DB::table('loan_reserves')->sum('credit') - DB::table('loan_reserves')->sum('debit'), 2);
        $expensesVaultBalance = round(DB::table('expenses_vault_ledgers')->sum('credit') - DB::table('expenses_vault_ledgers')->sum('debit'), 2);

        $currentVaultReserveBalance  = round($centralVaultBalance + $loanReserveBalance + $expensesVaultBalance, 2);
        $computedSystemCashBookBase  = round($grossInflowsPool - $grossOutflowsPool, 2);
        $reconciliationVarianceDelta = round($computedSystemCashBookBase - $currentVaultReserveBalance, 2);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('financials.exports.reconciliation_pdf', compact(
            'totalContributionsInVault', 'boardSeedCapitalInjection', 'totalRepaymentsCollected', 'grossInflowsPool',
            'totalLoansDisbursedOut', 'totalLoanDrawdowns', 'totalExpensesPaidOut', 'totalWelfarePaidOut', 'grossOutflowsPool',
            'centralVaultBalance', 'loanReserveBalance', 'expensesVaultBalance',
            'currentVaultReserveBalance', 'computedSystemCashBookBase', 'reconciliationVarianceDelta'
        ))->setPaper('a4', 'portrait');

        return $pdf->download('Chama_Vault_Reconciliation_' . date('Y-m-d') . '.pdf');
    }*/

    public function exportReconciliationPdf()
    {
        $totalContributionsInVault = round(
            DB::table('central_vault_ledgers')->whereIn('type', ['contribution_deposit', 'contribution_penalty'])->sum('credit')
            - DB::table('central_vault_ledgers')->where('type', 'contribution_reversal')->sum('debit'),
            2
        );
        $boardSeedCapitalInjection = DB::table('loan_reserves')->where('type', 'injection')->sum('credit');
        $totalRepaymentsCollected  = DB::table('loan_reserves')->where('type', 'repayment_collection')->sum('credit');
        $grossInflowsPool          = round($boardSeedCapitalInjection + $totalContributionsInVault + $totalRepaymentsCollected, 2);

        $totalLoansDisbursedOut = round(
            DB::table('loan_reserves')->where('type', 'disbursement')->sum('debit')
            - DB::table('loan_reserves')->where('type', 'loan_reversal')->sum('credit'),
            2
        );
        $totalLoanDrawdowns     = DB::table('loan_reserves')->where('type', 'drawdown')->sum('debit');
        $totalExpensesPaidOut   = round(
            DB::table('expenses_vault_ledgers')->where('type', 'expense_payout')->sum('debit')
            - DB::table('expenses_vault_ledgers')->where('type', 'expense_reversal')->sum('credit'),
            2
        );
        $totalWelfarePaidOut = DB::table('central_vault_ledgers')->where('type', 'welfare_payout')->sum('debit');
        $grossOutflowsPool   = round($totalLoansDisbursedOut + $totalLoanDrawdowns + $totalExpensesPaidOut + $totalWelfarePaidOut, 2);

        $centralVaultBalance  = round(DB::table('central_vault_ledgers')->sum('credit') - DB::table('central_vault_ledgers')->sum('debit'), 2);
        $loanReserveBalance   = round(DB::table('loan_reserves')->sum('credit') - DB::table('loan_reserves')->sum('debit'), 2);
        $expensesVaultBalance = round(DB::table('expenses_vault_ledgers')->sum('credit') - DB::table('expenses_vault_ledgers')->sum('debit'), 2);

        $currentVaultReserveBalance  = round($centralVaultBalance + $loanReserveBalance + $expensesVaultBalance, 2);
        $computedSystemCashBookBase  = round($grossInflowsPool - $grossOutflowsPool, 2);
        $reconciliationVarianceDelta = round($computedSystemCashBookBase - $currentVaultReserveBalance, 2);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('financials.exports.reconciliation_pdf', compact(
            'totalContributionsInVault', 'boardSeedCapitalInjection', 'totalRepaymentsCollected', 'grossInflowsPool',
            'totalLoansDisbursedOut', 'totalLoanDrawdowns', 'totalExpensesPaidOut', 'totalWelfarePaidOut', 'grossOutflowsPool',
            'centralVaultBalance', 'loanReserveBalance', 'expensesVaultBalance',
            'currentVaultReserveBalance', 'computedSystemCashBookBase', 'reconciliationVarianceDelta'
        ))->setPaper('a4', 'portrait');

        return $pdf->download('Chama_Vault_Reconciliation_' . date('Y-m-d') . '.pdf');
    }



    /**
     * Dedicated Vault Management & Inter-Vault Movement Tracing Desk.
     */
    public function vaultManagementIndex(Request $request)
    {
        $centralVaultBalance  = round(DB::table('central_vault_ledgers')->sum('credit') - DB::table('central_vault_ledgers')->sum('debit'), 2);
        $loanReserveBalance   = round(DB::table('loan_reserves')->sum('credit') - DB::table('loan_reserves')->sum('debit'), 2);
        $expensesVaultBalance = round(DB::table('expenses_vault_ledgers')->sum('credit') - DB::table('expenses_vault_ledgers')->sum('debit'), 2);
        $totalPhysicalCash    = round($centralVaultBalance + $loanReserveBalance + $expensesVaultBalance, 2);

        $totalCentralInflows  = round(DB::table('central_vault_ledgers')->sum('credit'), 2);
        $totalCentralOutflows = round(DB::table('central_vault_ledgers')->sum('debit'), 2);

        // Build Central Vault Audit Trail (showing exact running balance after every inflow/outflow)
        $centralQuery = DB::table('central_vault_ledgers')
            ->leftJoin('users', 'central_vault_ledgers.user_id', '=', 'users.id')
            ->select('central_vault_ledgers.*', 'users.name as officer_name');

        if ($request->filled('type')) {
            $centralQuery->where('central_vault_ledgers.type', $request->type);
        }
        if ($request->filled('search')) {
            $s = $request->search;
            $centralQuery->where(fn($q) => $q->where('central_vault_ledgers.transaction_code', 'like', "%{$s}%")
                ->orWhere('central_vault_ledgers.description', 'like', "%{$s}%"));
        }

        $centralTransactions = $centralQuery->orderBy('central_vault_ledgers.id', 'desc')->paginate(10)->withQueryString();

        // Recent Inter-Vault Transfers & Expenses Sub-Vault Movements
        $expensesTransactions = DB::table('expenses_vault_ledgers')
            ->leftJoin('users', 'expenses_vault_ledgers.user_id', '=', 'users.id')
            ->select('expenses_vault_ledgers.*', 'users.name as officer_name')
            ->orderBy('expenses_vault_ledgers.id', 'desc')
            ->limit(10)
            ->get();

        return view('financials.vault_management', compact(
            'centralVaultBalance', 'loanReserveBalance', 'expensesVaultBalance',
            'totalPhysicalCash', 'totalCentralInflows', 'totalCentralOutflows',
            'centralTransactions', 'expensesTransactions'
        ));
    }


    /**
     * Transfer liquidity internally from Central Vault to Loan Reserve or Expenses Sub-Vault.
     */
    /*public function transferVaultFunds(Request $request)
    {
        $data = $request->validate([
            'destination_vault' => 'required|in:loan_reserve,expenses_vault',
            'amount'            => 'required|numeric|min:1',
            'transaction_code'  => 'nullable|string|max:50',
            'description'       => 'required|string|min:4|max:255',
        ]);

        $centralAvailable = round(
            DB::table('loan_reserves')->where('vault', 'central_vault')->sum('credit')
            - DB::table('loan_reserves')->where('vault', 'central_vault')->sum('debit'),
            2
        );

        if ((float) $data['amount'] > $centralAvailable) {
            return back()->with('error', '⚠️ Insufficient Central Vault funds. Available: KES ' . number_format($centralAvailable, 2));
        }

        DB::transaction(function () use ($data, $centralAvailable) {
            $refCode = strtoupper($data['transaction_code'] ?? ('TRF-' . date('YmdHis')));
            $destLabel = $data['destination_vault'] === 'loan_reserve' ? 'Loan Funding Reserve' : 'Expenses Sub-Vault';

            DB::table('loan_reserves')->insert([
                'vault'            => 'central_vault',
                'type'             => 'vault_transfer_out',
                'transaction_code' => $refCode,
                'description'      => "Internal Vault Transfer Out -> [{$destLabel}]: " . $data['description'],
                'debit'            => $data['amount'],
                'credit'           => 0,
                'balance'          => round($centralAvailable - $data['amount'], 2),
                'user_id'          => auth()->id(),
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);

            $destAvailable = round(
                DB::table('loan_reserves')->where('vault', $data['destination_vault'])->sum('credit')
                - DB::table('loan_reserves')->where('vault', $data['destination_vault'])->sum('debit'),
                2
            );

            DB::table('loan_reserves')->insert([
                'vault'            => $data['destination_vault'],
                'type'             => 'vault_transfer_in',
                'transaction_code' => $refCode,
                'description'      => "Internal Vault Allocation <- [Central Vault]: " . $data['description'],
                'debit'            => 0,
                'credit'           => $data['amount'],
                'balance'          => round($destAvailable + $data['amount'], 2),
                'user_id'          => auth()->id(),
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);
        });

        return back()->with('success', '✅ Internal vault transfer of KES ' . number_format($data['amount'], 2) . ' completed successfully.');
    }*/

    public function transferVaultFunds(Request $request)
    {
        $data = $request->validate([
            'destination_vault' => 'required|in:loan_reserve,expenses_vault',
            'amount'            => 'required|numeric|min:1',
            'transaction_code'  => 'nullable|string|max:50',
            'description'       => 'required|string|min:4|max:255',
        ]);

        $centralAvailable = round(DB::table('central_vault_ledgers')->sum('credit') - DB::table('central_vault_ledgers')->sum('debit'), 2);

        if ((float) $data['amount'] > $centralAvailable) {
            return back()->with('error', '⚠️ Insufficient Central Vault funds. Available: KES ' . number_format($centralAvailable, 2));
        }

        DB::transaction(function () use ($data, $centralAvailable) {
            $refCode = strtoupper($data['transaction_code'] ?? ('TRF-' . date('YmdHis')));
            $isLoan = $data['destination_vault'] === 'loan_reserve';
            $destLabel = $isLoan ? 'Loan Funding Reserve' : 'Expenses Sub-Vault';

            // 1. Debit Central Vault Ledger
            DB::table('central_vault_ledgers')->insert([
                'type'             => $isLoan ? 'transfer_to_loan_reserve' : 'transfer_to_expenses_vault',
                'transaction_code' => $refCode,
                'description'      => "Internal Transfer Out -> [{$destLabel}]: " . $data['description'],
                'debit'            => $data['amount'],
                'credit'           => 0,
                'balance'          => round($centralAvailable - $data['amount'], 2),
                'user_id'          => auth()->id(),
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);

            // 2. Credit Destination Dedicated Ledger Table
            $targetTable = $isLoan ? 'loan_reserves' : 'expenses_vault_ledgers';
            $destAvailable = round(DB::table($targetTable)->sum('credit') - DB::table($targetTable)->sum('debit'), 2);

            DB::table($targetTable)->insert([
                'type'             => 'central_vault_allocation',
                'transaction_code' => $refCode,
                'description'      => "Internal Allocation <- [Central Vault]: " . $data['description'],
                'debit'            => 0,
                'credit'           => $data['amount'],
                'balance'          => round($destAvailable + $data['amount'], 2),
                'user_id'          => auth()->id(),
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);
        });

        return back()->with('success', '✅ Internal vault transfer of KES ' . number_format($data['amount'], 2) . ' completed successfully.');
    }



    /**
     * Display the primary Ledger Hub with integrated KPI counts and an advanced unified table.
     */
    public function index(Request $request)
    {
        $totalShares = ShareLedger::sum('credit') - ShareLedger::sum('debit');
        $shareTransactions = ShareLedger::count();

        $totalInsurance = InsuranceLedger::sum('credit') - InsuranceLedger::sum('debit');
        $insuranceTransactions = InsuranceLedger::count();

        $totalLedgerValue = $totalShares + $totalInsurance;
        $currency = Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';

        $search = $request->input('search');
        $selectedPool = $request->input('pool_type'); 

        $sharesQuery = ShareLedger::with('borrower')->orderBy('id', 'asc');
        if ($search) {
            $sharesQuery->whereHas('borrower', function($q) use ($search) {
                $q->where('firstname', 'like', "%{$search}%")->orWhere('lastname', 'like', "%{$search}%");
            });
        }

        $insuranceQuery = InsuranceLedger::with('borrower')->orderBy('id', 'asc');
        if ($search) {
            $insuranceQuery->whereHas('borrower', function($q) use ($search) {
                $q->where('firstname', 'like', "%{$search}%")->orWhere('lastname', 'like', "%{$search}%");
            });
        }

        $allTransactions = collect();

        if (!$selectedPool || $selectedPool === 'shares') {
            foreach ($sharesQuery->get() as $row) {
                $allTransactions->push((object)[
                    'id'          => $row->id,
                    'timestamp'   => $row->created_at ? $row->created_at->timestamp : strtotime($row->transaction_date),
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
                $allTransactions->push((object)[
                    'id'          => $row->id,
                    'timestamp'   => $row->created_at ? $row->created_at->timestamp : strtotime($row->transaction_date),
                    'date'        => $row->transaction_date ?? $row->created_at->format('Y-m-d'),
                    'member_name' => $row->borrower ? ($row->borrower->firstname . ' ' . $row->borrower->lastname) : 'Welfare Reserve',
                    'pool_type'   => 'insurance',
                    'description' => $row->description ?? 'Welfare Fund Contribution',
                    'debit'       => (float)($row->debit ?? 0),
                    'credit'      => (float)($row->credit ?? 0),
                ]);
            }
        }

        $chronologicalEntries = $allTransactions->sortBy('timestamp')->values();
        
        $runningAccumulator = 0;
        foreach ($chronologicalEntries as $tx) {
            $runningAccumulator += ($tx->credit - $tx->debit);
            $tx->running_balance = $runningAccumulator;
        }

        $newestOnTopTransactions = $chronologicalEntries->reverse()->values();

        $page = $request->input('page', 1);
        $perPage = 10;
        
        $ledgerRows = new \Illuminate\Pagination\LengthAwarePaginator(
            $newestOnTopTransactions->forPage($page, $perPage),
            $newestOnTopTransactions->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('financials.ledger_hub', compact(
            'totalShares', 'shareTransactions', 'totalInsurance', 
            'insuranceTransactions', 'totalLedgerValue', 'ledgerRows', 'currency'
        ));
    }

    /**
     * Display the Loan Funding Reserve Dashboard Pool Analytics.
     */
    /*public function loanReserveIndex(Request $request)
    {
        $currentBalance = DB::table('loan_reserves')->orderBy('id', 'desc')->value('balance') ?? 0;
        $totalInjected = DB::table('loan_reserves')->where('type', 'injection')->sum('credit');
        $totalDisbursed = DB::table('loan_reserves')->where('type', 'disbursement')->sum('debit');
        $totalRevenueHarvested = DB::table('loan_reserves')->where('type', 'repayment_collection')->sum('credit');

        $query = DB::table('loan_reserves')
            ->leftJoin('loans', 'loan_reserves.loan_id', '=', 'loans.id')
            ->leftJoin('borrowers', 'loans.borrower_id', '=', 'borrowers.id')
            ->leftJoin('users', 'loan_reserves.user_id', '=', 'users.id')
            ->select('loan_reserves.*', 'borrowers.firstname', 'borrowers.lastname', 'users.name as officer_name');

        if ($request->filled('type')) { $query->where('loan_reserves.type', $request->type); }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('loan_reserves.transaction_code', 'like', "%{$search}%")
                  ->orWhere('loan_reserves.description', 'like', "%{$search}%");
            });
        }

        $sortDirection = ($request->input('sort') === 'asc') ? 'asc' : 'desc';
        $transactions = $query->orderBy('loan_reserves.id', $sortDirection)->paginate(5)->withQueryString();

        return view('financials.loan_reserve', compact(
            'currentBalance', 'totalInjected', 'totalDisbursed', 'totalRevenueHarvested', 'transactions'
        ));
    }

    /**
     * Post a manual administrative capital injection deposit.
     *
    public function injectReserveCapital(Request $request)
    {
        $data = $request->validate([
            'amount'           => 'required|numeric|min:1',
            'transaction_code' => 'nullable|string|max:50',
            'description'      => 'required|string|min:5|max:255'
        ]);

        DB::transaction(function() use ($data) {
            $lastBalance = DB::table('loan_reserves')->orderBy('id', 'desc')->value('balance') ?? 0;
            
            DB::table('loan_reserves')->insert([
                'type'             => 'injection',
                'transaction_code' => $data['transaction_code'] ?? null,
                'description'      => 'Board Capital Injection: ' . $data['description'],
                'debit'            => 0,
                'credit'           => $data['amount'],
                'balance'          => round($lastBalance + $data['amount'], 2),
                'user_id'          => auth()->id(),
                'created_at'       => now(),
                'updated_at'       => now()
            ]);
        });

        return back()->with('success', 'Capital funds injection processed successfully!');
    }*/

    public function loanReserveIndex(Request $request)
    {
        $centralVaultAvailable = round(DB::table('central_vault_ledgers')->sum('credit') - DB::table('central_vault_ledgers')->sum('debit'), 2);
        $currentBalance = round(DB::table('loan_reserves')->sum('credit') - DB::table('loan_reserves')->sum('debit'), 2);

        //$totalInjected = DB::table('loan_reserves')->whereIn('type', ['injection', 'central_vault_allocation'])->sum('credit');
        $totalInjected = DB::table('loan_reserves')->whereIn('type', ['injection', 'central_vault_allocation'])->sum('credit');
        //$totalDisbursed = DB::table('loan_reserves')->where('type', 'disbursement')->sum('debit');
        $totalDisbursed = round(
            DB::table('loan_reserves')->where('type', 'disbursement')->sum('debit')
            - DB::table('loan_reserves')->where('type', 'loan_reversal')->sum('credit'),
            2
        );

        /*$totalPrincipalRecovered = DB::table('loan_reserves')->sum('principal_component');
        $totalInterestHarvested  = DB::table('loan_reserves')->sum('interest_component');
        $totalFinesHarvested     = DB::table('loan_reserves')->sum('fines_component');
        $totalRevenueHarvested   = round($totalInterestHarvested + $totalFinesHarvested, 2);
        */
        $totalPrincipalRecovered = DB::table('loan_reserves')->where('type', 'repayment_collection')->sum('principal_component');
        $totalInterestHarvested  = DB::table('loan_reserves')->where('type', 'repayment_collection')->sum('interest_component');
        $totalFinesHarvested     = DB::table('loan_reserves')->where('type', 'repayment_collection')->sum('fines_component');
        $totalRevenueHarvested   = round($totalInterestHarvested + $totalFinesHarvested, 2);

        $activeRule = \App\Models\SystemRule::where('active', true)->orderByDesc('effective_from')->first();
        $policyInterestRate = $activeRule ? (float) ($activeRule->interest_rate ?? 8.0) : 8.0;

        $rateDecimal = $policyInterestRate / 100;
        $projectedLoanFaceValue = ($rateDecimal > 0 && $rateDecimal < 1) ? round($currentBalance / (1 - $rateDecimal), 2) : $currentBalance;
        $projectedCollectibleInterest = round($projectedLoanFaceValue - $currentBalance, 2);

        $query = DB::table('loan_reserves')
            ->leftJoin('loans', 'loan_reserves.loan_id', '=', 'loans.id')
            ->leftJoin('borrowers', 'loans.borrower_id', '=', 'borrowers.id')
            ->leftJoin('users', 'loan_reserves.user_id', '=', 'users.id')
            ->select('loan_reserves.*', 'borrowers.firstname', 'borrowers.lastname', 'users.name as officer_name');

        if ($request->filled('type')) { $query->where('loan_reserves.type', $request->type); }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(fn ($q) => $q->where('loan_reserves.transaction_code', 'like', "%{$search}%")->orWhere('loan_reserves.description', 'like', "%{$search}%"));
        }

        $sortDirection = ($request->input('sort') === 'asc') ? 'asc' : 'desc';
        $transactions = $query->orderBy('loan_reserves.id', $sortDirection)->paginate(8)->withQueryString();

        return view('financials.loan_reserve', compact(
            'currentBalance', 'centralVaultAvailable', 'totalInjected', 'totalDisbursed',
            'totalPrincipalRecovered', 'totalInterestHarvested', 'totalFinesHarvested',
            'totalRevenueHarvested', 'policyInterestRate', 'projectedLoanFaceValue',
            'projectedCollectibleInterest', 'transactions'
        ));
    }

    public function injectReserveCapital(Request $request)
    {
        $data = $request->validate([
            'funding_source'   => 'required|in:central_vault,board_injection',
            'amount'           => 'required|numeric|min:1',
            'transaction_code' => 'nullable|string|max:50',
            'description'      => 'required|string|min:4|max:255',
        ]);

        $centralAvailable = round(DB::table('central_vault_ledgers')->sum('credit') - DB::table('central_vault_ledgers')->sum('debit'), 2);

        if ($data['funding_source'] === 'central_vault' && (float) $data['amount'] > $centralAvailable) {
            return back()->with('error', '⚠️ Insufficient Central Vault funds (Available: KES ' . number_format($centralAvailable, 2) . ').');
        }

        DB::transaction(function () use ($data, $centralAvailable) {
            $lastReserveBalance = round(DB::table('loan_reserves')->sum('credit') - DB::table('loan_reserves')->sum('debit'), 2);
            $refCode = strtoupper($data['transaction_code'] ?? ('RES-' . date('YmdHis')));

            if ($data['funding_source'] === 'central_vault') {
                DB::table('central_vault_ledgers')->insert([
                    'type' => 'transfer_to_loan_reserve', 'transaction_code' => $refCode,
                    'description' => 'Allocated to Loan Funding Reserve: ' . $data['description'],
                    'debit' => $data['amount'], 'credit' => 0, 'balance' => round($centralAvailable - $data['amount'], 2),
                    'user_id' => auth()->id(), 'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('loan_reserves')->insert([
                    'type' => 'central_vault_allocation', 'transaction_code' => $refCode,
                    'description' => 'Central Vault Allocation: ' . $data['description'],
                    'debit' => 0, 'credit' => $data['amount'], 'balance' => round($lastReserveBalance + $data['amount'], 2),
                    'user_id' => auth()->id(), 'created_at' => now(), 'updated_at' => now(),
                ]);
            } else {
                DB::table('loan_reserves')->insert([
                    'type' => 'injection', 'transaction_code' => $refCode,
                    'description' => 'Board Capital Injection: ' . $data['description'],
                    'debit' => 0, 'credit' => $data['amount'], 'balance' => round($lastReserveBalance + $data['amount'], 2),
                    'user_id' => auth()->id(), 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        });

        return back()->with('success', '✅ Loan Reserve funding processed successfully!');
    }

    /**
     * Export the filtered loan reserve transaction logs into an Excel CSV sheet format.
     */
    /*public function exportReserveExcel(Request $request)
    {
        $query = DB::table('loan_reserves')
            ->leftJoin('loans', 'loan_reserves.loan_id', '=', 'loans.id')
            ->leftJoin('borrowers', 'loans.borrower_id', '=', 'borrowers.id')
            ->leftJoin('users', 'loan_reserves.user_id', '=', 'users.id')
            ->select('loan_reserves.*', 'borrowers.firstname', 'borrowers.lastname', 'users.name as officer_name');

        if ($request->filled('type')) { $query->where('loan_reserves.type', $request->type); }
        $records = $query->orderBy('loan_reserves.id', 'desc')->get();

        $csvLines = ["\"CHAMA LOAN FUNDING RESERVE ACCOUNT REPORT\"", "\"Extracted: " . date('Y-m-d H:i') . "\"", ""];
        $csvLines[] = "Transaction Date,Description Detail,Category Stream,Reference Code,Debit Outflow (-),Credit Inflow (+),Running Balance (KES)";

        foreach ($records as $row) {
            $csvLines[] = [$row->created_at, '"' . $row->description . '"', strtoupper($row->type), '"' . $row->transaction_code . '"', $row->debit, $row->credit, $row->balance];
        }

        $csvText = implode("\n", array_map(function($line) { return is_array($line) ? implode(",", $line) : $line; }, $csvLines));

        return response()->streamDownload(function () use ($csvText) { echo $csvText; }, 'Loan_Reserve_Report.csv');
    }*/

        public function exportReserveExcel(Request $request)
    {
        $query = DB::table('loan_reserves')
            ->leftJoin('users', 'loan_reserves.user_id', '=', 'users.id')
            ->select('loan_reserves.*', 'users.name as officer_name')
            ->orderBy('loan_reserves.id', 'asc');

        if ($request->filled('type')) { $query->where('loan_reserves.type', $request->type); }
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(fn($q) => $q->where('loan_reserves.transaction_code', 'like', "%{$s}%")->orWhere('loan_reserves.description', 'like', "%{$s}%"));
        }

        $transactions = $query->get();
        $currency = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';

        return response()->streamDownload(function () use ($transactions, $currency) {
            echo view('financials.exports.reserve_excel', compact('transactions', 'currency'))->render();
        }, 'Chama_Loan_Reserve_Statement_' . date('Ymd') . '.xls', [
            'Content-Type' => 'application/vnd.ms-excel',
        ]);
    }

        private function getFilteredCentralVaultRows(Request $request)
    {
        $query = DB::table('central_vault_ledgers')
            ->leftJoin('users', 'central_vault_ledgers.user_id', '=', 'users.id')
            ->select('central_vault_ledgers.*', 'users.name as officer_name');

        if ($request->filled('type')) {
            $query->where('central_vault_ledgers.type', $request->type);
        }
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(fn($q) => $q->where('central_vault_ledgers.transaction_code', 'like', "%{$s}%")
                ->orWhere('central_vault_ledgers.description', 'like', "%{$s}%"));
        }

        return $query->orderBy('central_vault_ledgers.id', 'asc')->get();
    }

    public function exportVaultManagementPdf(Request $request)
    {
        $centralTransactions  = $this->getFilteredCentralVaultRows($request);
        $centralVaultBalance  = round(DB::table('central_vault_ledgers')->sum('credit') - DB::table('central_vault_ledgers')->sum('debit'), 2);
        $loanReserveBalance   = round(DB::table('loan_reserves')->sum('credit') - DB::table('loan_reserves')->sum('debit'), 2);
        $expensesVaultBalance = round(DB::table('expenses_vault_ledgers')->sum('credit') - DB::table('expenses_vault_ledgers')->sum('debit'), 2);
        $currency             = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('financials.exports.vault_management_pdf', compact(
            'centralTransactions', 'centralVaultBalance', 'loanReserveBalance', 'expensesVaultBalance', 'currency'
        ))->setPaper('a4', 'landscape');

        return $pdf->download('Chama_Vault_Movements_' . date('Ymd') . '.pdf');
    }

    public function exportVaultManagementExcel(Request $request)
    {
        $centralTransactions  = $this->getFilteredCentralVaultRows($request);
        $centralVaultBalance  = round(DB::table('central_vault_ledgers')->sum('credit') - DB::table('central_vault_ledgers')->sum('debit'), 2);
        $loanReserveBalance   = round(DB::table('loan_reserves')->sum('credit') - DB::table('loan_reserves')->sum('debit'), 2);
        $expensesVaultBalance = round(DB::table('expenses_vault_ledgers')->sum('credit') - DB::table('expenses_vault_ledgers')->sum('debit'), 2);
        $currency             = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';

        return response()->streamDownload(function () use ($centralTransactions, $centralVaultBalance, $loanReserveBalance, $expensesVaultBalance, $currency) {
            echo view('financials.exports.vault_management_excel', compact(
                'centralTransactions', 'centralVaultBalance', 'loanReserveBalance', 'expensesVaultBalance', 'currency'
            ))->render();
        }, 'Chama_Vault_Movements_' . date('Ymd') . '.xls', [
            'Content-Type' => 'application/vnd.ms-excel',
        ]);
    }


    /**
     * Stream an uneditable landscape A4 financial statement for reserve capital transactions.
     */
    public function exportReservePdf(Request $request)
    {
        $transactions = DB::table('loan_reserves')->orderBy('id', 'desc')->get();
        $currency = Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('financials.exports.reserve_pdf', compact('transactions', 'currency'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('Loan_Reserve_Statement.pdf');
    }

    public function exportLoanReserve(Request $request)
    {
        return $request->input('format') === 'pdf' ? $this->exportReservePdf($request) : $this->exportReserveExcel($request);
    }

    public function reserveDrawdownForm()
    {
        $currentReserveLiquidity = DB::table('loan_reserves')->sum('credit') - DB::table('loan_reserves')->sum('debit');
        $currency = Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';
        return view('financials.loan_reserve_drawdown', compact('currentReserveLiquidity', 'currency'));
    }

    public function storeReserveDrawdown(Request $request)
    {
        $currentReserveLiquidity = DB::table('loan_reserves')->sum('credit') - DB::table('loan_reserves')->sum('debit');
        $request->validate(['amount' => 'required|numeric|min:1|max:' . $currentReserveLiquidity, 'drawdown_target' => 'required|string|max:255', 'expense_notes' => 'required|string|min:5|max:255']);

        DB::transaction(function () use ($request, $currentReserveLiquidity) {
            DB::table('loan_reserves')->insert([
                'type'             => 'drawdown',
                'description'      => "🔴 RESERVE DRAWDOWN OUTFLOW: Disbursed capital to fund [" . strtoupper($request->drawdown_target) . "].",
                'credit'           => 0,
                'debit'            => $request->amount,
                'balance'          => round($currentReserveLiquidity - $request->amount, 2),
                'user_id'          => auth()->id(),
                'created_at'       => now(),
                'updated_at'       => now()
            ]);
        });

        return redirect()->route('ledger.loan_reserve')->with('success', 'Drawdown completed successfully.');
    }

    /**
     * EXPORT LEDGER HUB STREAM AS EXCEL COMPATIBLE CSV SPREADSHEET
     */
    public function exportLedgerExcel(Request $request)
    {
        $fileName = 'Chama_Ledger_Hub_Extract_' . date('Y-m-d_His') . '.csv';
        
        // 1. Setup raw streaming header rules forcing instant download
        $headers = [
            "Content-type"        => "text/csv; charset=UTF-8",
            "Content-Disposition" => "attachment; filename={$fileName}",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        // 2. Fetch active entries mirroring your ledger view table scope records exactly
        $contributions = \App\Models\Contribution::where('status', 'paid')
            ->orderBy('period', 'desc')
            ->get();

        $callback = function() use ($contributions) {
            $file = fopen('php://output', 'w');
            
            // Add UTF-8 Byte Order Mark (BOM) to force proper Excel alignment mapping
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));

            // Write Spreadsheet Headers
            fputcsv($file, [
                'Posting Date', 
                'Member Profile Details', 
                'Account Fund Partition', 
                'Description Memo Remarks', 
                'Debit Outflow (-)', 
                'Credit Inflow (+)'
            ]);

            // Loop and stream database entries out as uniform rows matrix lines
            foreach ($contributions as $item) {
                $period = $item->period ?? 'N/A';
                $rcpt = $item->receipt_no ?? 'N/A';
                $name = $item->borrower ? ($item->borrower->firstname . ' ' . $item->borrower->lastname) : 'N/A';

                // Row Line 1: Shares Pool Breakdown
                if ((float)$item->shares_amount > 0) {
                    fputcsv($file, [
                        $item->created_at ? $item->created_at->format('d M Y') : 'N/A',
                        $name,
                        'INVESTMENT SHARES',
                        "Monthly shares contribution for period: {$period}. Receipt: #{$rcpt}",
                        '0.00',
                        number_format($item->shares_amount, 2, '.', '')
                    ]);
                }

                // Row Line 2: Insurance Pool Breakdown
                if ((float)$item->insurance_amount > 0) {
                    fputcsv($file, [
                        $item->created_at ? $item->created_at->format('d M Y') : 'N/A',
                        $name,
                        'WELFARE POOL',
                        "Welfare pool insurance asset fraction for period: {$period}. Receipt: #{$rcpt}",
                        '0.00',
                        number_format($item->insurance_amount, 2, '.', '')
                    ]);
                }
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * GENERATE PRINT-READY GLOBAL LEDGER HUB SUMMARY STATEMENT
     */
    public function exportLedgerPdf(Request $request)
    {
        $currency = \App\Models\Setting::where('key', 'reporting_currency')->value('value') ?? 'KES';
        $brandingTitle = \App\Models\Setting::where('key', 'statement_branding_title')->value('value') ?? 'CHAMA GENERAL FINANCIAL STATEMENT';
        
        $totalSharesPool = (float)\App\Models\Contribution::where('status', 'paid')->sum('shares_amount');
        $totalInsurancePool = (float)\App\Models\Contribution::where('status', 'paid')->sum('insurance_amount');
        $totalCombinedValue = $totalSharesPool + $totalInsurancePool;

        // Fetch all verified paid contributions across the entire group
        $contributions = \App\Models\Contribution::where('status', 'paid')
            ->orderBy('period', 'desc')
            ->get();

        // 🟢 FIXED: Points to a unique, dedicated global report file layout
        return view('financials.print_ledger_hub', compact(
            'currency', 'brandingTitle', 'totalSharesPool', 'totalInsurancePool', 'totalCombinedValue', 'contributions'
        ));
    }



}
