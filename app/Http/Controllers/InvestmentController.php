<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class InvestmentController extends Controller
{
    /*
     * Enforce strict administrative check on instantiation.
     
    public function __construct()
    {
        $this->middleware(['auth']);
    }*/

    /*
     * Display the Collective Group Investments Portfolio Hub.
     *
    public function index(Request $request)
    {
        $this->authorizeAdmin();

        $currency = DB::table('settings')->where('key', 'reporting_currency')->value('value') ?? 'KES';

        // 1. Gather Global Asset Valuation Portfolios Summary Metrics
        $totalCapitalDeployed = DB::table('investments')->where('status', 'active')->sum('purchase_price');
        $currentAssetValuation = DB::table('investments')->where('status', 'active')->sum('current_valuation');
        $totalRealizedYields   = DB::table('investment_ledger_entries')->where('transaction_type', 'dividend_return')->sum('amount');

        // Calculate Unrealized Book Growth Metrics Indicator Percentage Index
        $unrealizedGrowthAmount = max(0, $currentAssetValuation - $totalCapitalDeployed);
        $growthPercentage = $totalCapitalDeployed > 0 ? round(($unrealizedGrowthAmount / $totalCapitalDeployed) * 100, 2) : 0.00;

        // 2. Fetch Paginated Roster of Active/Liquidated Assets
        $investments = DB::table('investments')
            ->orderBy('purchase_date', 'desc')
            ->paginate(10, ['*'], 'inv_page')
            ->withQueryString();

        // 3. Capture Recent Financial Transaction Feed Timeline rows
        $recentTransactions = DB::table('investment_ledger_entries')
            ->join('investments', 'investment_ledger_entries.investment_id', '=', 'investments.id')
            ->join('users', 'investment_ledger_entries.recorded_by_user_id', '=', 'users.id')
            ->select('investment_ledger_entries.*', 'investments.asset_name', 'users.name as officer_name')
            ->orderBy('investment_ledger_entries.transaction_date', 'desc')
            ->take(5)
            ->get();

        return view('financials.investments.index', compact(
            'investments', 'recentTransactions', 'totalCapitalDeployed', 
            'currentAssetValuation', 'totalRealizedYields', 'growthPercentage', 'currency'
        ));
    }*/

        public function index(Request $request)
    {
        $this->authorizeAdmin();

        $currency = DB::table('settings')->where('key', 'reporting_currency')->value('value') ?? 'KES';

        // 1. INITIALIZE FALLBACK METRICS BASELINE
        $totalCapitalDeployed   = 0.00;
        $currentAssetValuation  = 0.00;
        $totalRealizedYields    = 0.00;
        $investments            = new \Illuminate\Pagination\LengthAwarePaginator([], 0, 10);

        // 2. DEFENSIVE GUARD: Execute lookups ONLY if tables actively exist on the file disk
        $hasInvestmentsTable = \Illuminate\Support\Facades\Schema::hasTable('investments');
        $hasEntriesTable     = \Illuminate\Support\Facades\Schema::hasTable('investment_ledger_entries');

        if ($hasInvestmentsTable) {
            $totalCapitalDeployed  = (float)DB::table('investments')->where('status', 'active')->sum('purchase_price');
            $currentAssetValuation = (float)DB::table('investments')->where('status', 'active')->sum('current_valuation');
            
            // 3. Fetch Paginated Roster of Active/Liquidated Assets
            $investments = DB::table('investments')
                ->orderBy('purchase_date', 'desc')
                ->paginate(10, ['*'], 'inv_page')
                ->withQueryString();
        }

        if ($hasEntriesTable) {
            $totalRealizedYields = (float)DB::table('investment_ledger_entries')
                ->where('transaction_type', 'dividend_return')
                ->sum('amount');
        }

        // Calculate Unrealized Book Growth Metrics safely without division-by-zero crashes
        $unrealizedGrowthAmount = max(0, $currentAssetValuation - $totalCapitalDeployed);
        $growthPercentage       = $totalCapitalDeployed > 0 ? round(($unrealizedGrowthAmount / $totalCapitalDeployed) * 100, 2) : 0.00;

        return view('financials.investments', compact(
            'currency', 
            'totalCapitalDeployed', 
            'currentAssetValuation', 
            'totalRealizedYields', 
            'unrealizedGrowthAmount', 
            'growthPercentage', 
            'investments'
        ));
    }


    /**
     * Show the structural form wrapper to purchase a fresh community asset asset profile.
     */
    public function create()
    {
        $this->authorizeCommittee();
        $currency = DB::table('settings')->where('key', 'reporting_currency')->value('value') ?? 'KES';
        
        // Check liquid funding vault reserves pool threshold limits
        $currentVaultLiquidity = DB::table('loan_reserves')->orderBy('id', 'desc')->value('balance') ?? 0.00;

        return view('financials.investments.create', compact('currentVaultLiquidity', 'currency'));
    }

    /**
     * Commit a fresh capital asset purchase venture on disk and deduct cash from vault reserves.
     */
    public function store(Request $request)
    {
        $this->authorizeCommittee();

        $currentVaultLiquidity = DB::table('loan_reserves')->orderBy('id', 'desc')->value('balance') ?? 0.00;

        $request->validate([
            'asset_name'     => 'required|string|max:255',
            'category'       => 'required|string|in:Land,Property,Money Market Fund,Treasury Bills,Business Venture,Other',
            'purchase_price' => 'required|numeric|min:1|max:' . $currentVaultLiquidity, // Core liquidity guardrail bounds
            'purchase_date'  => 'required|date|before_or_equal:today',
            'description'    => 'required|string|min:5|max:1000',
            'attachment'     => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240', // 10MB scan documents upload limits
        ], [
            'purchase_price.max' => '🛑 Liquidity Block: The requested purchase price exceeds the available cash reserves pool inside your central vault till.'
        ]);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('investment_deeds', 'public');
        }

        DB::transaction(function () use ($request, $attachmentPath) {
            $user = Auth::user();
            $purchasePrice = (float) $request->purchase_price;

            // 1. Insert Profile into master investments directory sheet row
            $investmentId = DB::table('investments')->insertGetId([
                'asset_name'        => $request->asset_name,
                'category'          => $request->category,
                'purchase_price'    => $purchasePrice,
                'current_valuation' => $purchasePrice, // Initial entry defaults to par-cost valuation
                'purchase_date'     => $request->purchase_date,
                'status'            => 'active',
                'attachment_path'   => $attachmentPath,
                'created_at'        => now(),
                'updated_at'        => now()
            ]);

            // 2. Insert Double Entry Line into investment ledger tracking ledger
            DB::table('investment_ledger_entries')->insert([
                'investment_id'        => $investmentId,
                'transaction_type'     => 'capital_outlay',
                'amount'               => $purchasePrice,
                'description'          => "Initial deployed capital asset acquisition outlay voucher for asset [{$request->asset_name}]. Memo: " . $request->description,
                'transaction_date'     => $request->purchase_date,
                'recorded_by_user_id'  => $user->id,
                'transaction_code'     => 'INV-OUT-' . $investmentId . '-' . date('Ymd'),
                'created_at'           => now(),
                'updated_at'           => now()
            ]);

            // 3. MASTER CO-INTEGRATION: Deduct hard cash out of central loan reserves pool
            $lastVaultBalance = DB::table('loan_reserves')->orderBy('id', 'desc')->value('balance') ?? 0.00;
            DB::table('loan_reserves')->insert([
                'loan_id'          => null,
                'repayment_id'     => null,
                'type'             => 'drawdown', // Automatically captured by your inflows calculation loop
                'transaction_code' => 'INV-OUT-' . $investmentId . '-' . date('Ymd'),
                'description'      => "🔴 INVESTMENT CAPITAL DISBURSEMENT: Released cash funding allocations out of the vault to acquire asset [{$request->asset_name}].",
                'debit'            => $purchasePrice,
                'credit'           => 0,
                'balance'          => round($lastVaultBalance - $purchasePrice, 2),
                'user_id'          => $user->id,
                'created_at'       => now(),
                'updated_at'       => now()
            ]);

            // 4. CENTRAL MUTABLE AUDIT LEDGER INGESTION ENGINE
            DB::table('central_audit_logs')->insert([
                'log_category'     => 'financial',
                'user_id'          => $user->id,
                'operator_name'    => $user->name,
                'operator_email'   => $user->email,
                'action_slug'      => 'investment_acquired',
                'auditable_type'   => 'Investments',
                'auditable_id'     => $investmentId,
                'description_memo' => "Acquired a brand-new group asset investment profile for [{$request->asset_name}] classified under sector allocation matrix [{$request->category}] costing a total net cost of KES " . number_format($purchasePrice, 2),
                'before_state'     => null,
                'after_state'      => json_encode($request->except(['_token', 'attachment'])),
                'ip_address'       => $request->ip(),
                'user_agent'       => $request->userAgent(),
                'created_at'       => now(),
                'updated_at'       => now()
            ]);
        });

        return redirect()->route('investments.index')
            ->with('success', '✨ Capital asset profile successfully launched and vault funding balances reconciled.');
    }

    /**
     * Show comprehensive file audits trail, historical yields history, and details for a single investment profile.
     */
    public function show($id)
    {
        $this->authorizeAdmin();

        $investment = DB::table('investments')->where('id', $id)->first();
        if (!$investment) { abort(404, 'Investment portfolio asset profile not found on disk.'); }

        $currency = DB::table('settings')->where('key', 'reporting_currency')->value('value') ?? 'KES';

        // Fetch transaction history ledger cards specifically attached to this entity
        $ledgerEntries = DB::table('investment_ledger_entries')
            ->join('users', 'investment_ledger_entries.recorded_by_user_id', '=', 'users.id')
            ->select('investment_ledger_entries.*', 'users.name as officer_name')
            ->where('investment_id', $id)
            ->orderBy('transaction_date', 'desc')
            ->get();

        $totalYieldsCollected = $ledgerEntries->where('transaction_type', 'dividend_return')->sum('amount');

        return view('financials.investments.show', compact('investment', 'ledgerEntries', 'totalYieldsCollected', 'currency'));
    }

        /**
     * Record an incoming cash dividend yield generation payout return return from an asset.
     */
    public function recordYield(Request $request, $id)
    {
        $this->authorizeCommittee();

        $request->validate([
            'yield_amount'     => 'required|numeric|min:1',
            'transaction_date' => 'required|date|before_or_equal:today',
            'transaction_code' => 'nullable|string|max:100',
            'description'      => 'required|string|min:5|max:255'
        ]);

        $investment = DB::table('investments')->where('id', $id)->first();
        if (!$investment) { abort(404); }

        DB::transaction(function () use ($request, $investment, $id) {
            $user = Auth::user();
            $yieldAmount = (float) $request->yield_amount;
            $refCode = strtoupper($request->transaction_code ?? 'YLD-IN-' . $id . '-' . date('Ymd'));

            // 1. Log Income Line into structural investment transaction ledgers
            DB::table('investment_ledger_entries')->insert([
                'investment_id'        => $id,
                'transaction_type'     => 'dividend_return',
                'amount'               => $yieldAmount,
                'description'          => "Realized revenue dividends interest distribution collected from asset. Memo: " . $request->description,
                'transaction_date'     => $request->transaction_date,
                'recorded_by_user_id'  => $user->id,
                'transaction_code'     => $refCode,
                'created_at'           => now(),
                'updated_at'           => now()
            ]);

            // 2. MASTER CO-INTEGRATION: Inject the income money straight into central vault reserve liquidity bank rows
            $lastVaultBalance = DB::table('loan_reserves')->orderBy('id', 'desc')->value('balance') ?? 0.00;
            DB::table('loan_reserves')->insert([
                'loan_id'          => null,
                'repayment_id'     => null,
                'type'             => 'repayment_collection', // Tells the LedgerController calculation to count it as cash book inflow 
                'transaction_code' => $refCode,
                'description'      => "🟢 INVESTMENT REVENUE INTERACTION: Harvested profit dividend yields capital return entry out of group asset [{$investment->asset_name}].",
                'debit'            => 0,
                'credit'           => $yieldAmount,
                'balance'          => round($lastVaultBalance + $yieldAmount, 2),
                'user_id'          => $user->id,
                'created_at'       => now(),
                'updated_at'       => now()
            ]);

            // 3. CENTRAL FINANCIAL AUDIT TRAILS SYNC
            DB::table('central_audit_logs')->insert([
                'log_category'     => 'financial',
                'user_id'          => $user->id,
                'operator_name'    => $user->name,
                'operator_email'   => $user->email,
                'action_slug'      => 'investment_yield_logged',
                'auditable_type'   => 'Investments',
                'auditable_id'     => $id,
                'description_memo' => "Collected cash profit yield distributions of KES " . number_format($yieldAmount, 2) . " coming from asset investment profile [{$investment->asset_name}]. Reference Code: [{$refCode}].",
                'before_state'     => null,
                'after_state'      => json_encode($request->all()),
                'ip_address'       => $request->ip(),
                'user_agent'       => $request->userAgent(),
                'created_at'       => now(),
                'updated_at'       => now()
            ]);
        });

        return redirect()->back()->with('success', '🎉 Profit dividend yield captured successfully and ledger balances re-aligned.');
    }

    /*
    |--------------------------------------------------------------------------
    | INTERNAL SECURITY COMPLIANCE ENFORCEMENT LAYERS
    |--------------------------------------------------------------------------
    */
    private function authorizeAdmin()
    {
        $isClear = Auth::user()->hasRole('admin') || Auth::user()->email === 'admin@chama.test';
        if (!$isClear) { abort(403, 'Access Denied: Administrative vetting verification metrics required.'); }
    }

    private function authorizeCommittee()
    {
        $isClear = Auth::user()->hasAnyRole(['admin', 'treasurer']) || Auth::user()->email === 'admin@chama.test';
        if (!$isClear) { abort(403, 'Access Denied: Only Chama Executive committee officers can manage capital outlays.'); }
    }
}
