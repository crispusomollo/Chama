@extends('layouts.erp')

@section('title', 'Financials Operations Center')

@section('content')
<div class="space-y-6">

    <!-- 🏆 HEADING RIBBON BANNER -->
    <div class="bg-white p-4 rounded-xl shadow border border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-gray-800">Financials Control Center Hub</h2>
            <p class="text-xs text-gray-500 mt-0.5">Central workspace for double-entry ledger balancing, community insurance pools, and system audit log tracing.</p>
        </div>
        <div class="text-xs font-bold text-gray-400 font-mono bg-gray-50 border border-gray-100 p-2 rounded-lg">
            Fiscal Period: {{ now()->format('Y') }} / CORE POOLS
        </div>
    </div>

    <!-- 🚨 CENTRALIZED CASH BOOK & VAULT RECONCILIATION AUDIT BOARD -->
    <div class="bg-white rounded-xl shadow border {{ $reconciliationVarianceDelta == 0 ? 'border-gray-100' : 'border-red-200 animate-fadeIn' }} overflow-hidden">
        <div class="p-4 bg-slate-900 text-white flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="font-black text-white text-xs uppercase tracking-wider flex items-center gap-1.5">
                    🛡️ Centralized Cash Book & Vault Reconciliation Control Desk
                </h3>
                <p class="text-[10px] text-slate-400 mt-0.5 font-medium">Natively reconciling sub-ledger transaction logs against your central cash funding reserve vault balances on disk.</p>
            </div>
            <span class="text-[9px] font-mono font-bold uppercase px-2 py-0.5 rounded border {{ $reconciliationVarianceDelta == 0 ? 'bg-slate-800 text-green-400 border-slate-700' : 'bg-red-950 text-red-400 border-red-900' }}">
                Status: {{ $reconciliationVarianceDelta == 0 ? '🏆 Balanced & Verified' : '⚠️ Audit Discrepancy Flagged' }}
            </span>
        </div>

        <!-- 🚀 SINGLE-SOURCE POWERED METRICS GRID REGISTER ROW -->
        <div class="p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 border-b border-gray-50 text-xs font-semibold text-gray-500">
            
            <!-- 1. Gross Inflows -->
            <div>
                <span class="text-[10px] font-bold text-gray-400 block uppercase tracking-wide">Gross System Inflows Pool</span>
                <span class="font-mono text-gray-900 text-sm font-black mt-1 block">
                    + KES {{ number_format($grossInflowsPool, 2) }}
                </span>
                <p class="text-[9px] font-normal text-gray-400 mt-0.5">Board Seed + Member Savings + Repayments</p>
            </div>

            <!-- 2. Gross Outflows -->
            <div>
                <span class="text-[10px] font-bold text-gray-400 block uppercase tracking-wide">Gross System Outflows Pool</span>
                <span class="font-mono text-red-600 text-sm font-black mt-1 block">
                    - KES {{ number_format($grossOutflowsPool, 2) }}
                </span>
                <p class="text-[9px] font-normal text-gray-400 mt-0.5">Disbursements + Expenses + Claims Payouts</p>
            </div>

            <!-- 3. Accumulated Corporate Equity -->
            <div>
                <span class="text-[10px] font-bold text-blue-900 block uppercase tracking-wide">Total Corporate Equity</span>
                <span class="font-mono text-blue-700 text-sm font-black mt-1 block">
                    KES {{ number_format($totalRetainedGroupEarnings, 2) }}
                </span>
                <p class="text-[9px] font-medium text-blue-500 mt-0.5">Permanent un-refundable group capital assets</p>
            </div>

            <!-- 4. Calculated Cash Book Balance -->
            <div>
                <span class="text-[10px] font-bold text-slate-900 block uppercase tracking-wide">Calc. Cash Book Balance</span>
                <span class="font-mono text-slate-900 text-sm font-black mt-1 block">
                    KES {{ number_format($computedSystemCashBookBase, 2) }}
                </span>
                <p class="text-[9px] font-normal text-gray-400 mt-0.5">Expected net liquid asset pool capital</p>
            </div>

            <!-- 5. Live Central Vault Reserve -->
            <div>
                <span class="text-[10px] font-bold text-blue-600 block uppercase tracking-wide">Live Central Vault Reserve</span>
                <span class="font-mono text-blue-600 text-sm font-black mt-1 block">
                    KES {{ number_format($currentVaultReserveBalance, 2) }}
                </span>
                <p class="text-[9px] font-normal text-gray-400 mt-0.5">Actual running fund cash inside reserves till</p>
            </div>
            
        </div>


        <!-- 🏁 CONDITION VARIANCE ALERTS NOTIFICATION BANNER STRIP -->
        @if($reconciliationVarianceDelta != 0)
            <div class="p-3.5 bg-red-50 border-t border-red-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-[11px] font-medium text-red-800 leading-normal">
                <div>
                    <strong>⚠️ CORE BALANCING MISMATCH DELTA DETECTED:</strong><br>
                    Your expected mathematical cash book calculation varies from the physical vault reserve on disk by an index delta margin of <strong class="font-mono text-red-700 bg-red-100 px-1 py-0.5 rounded">KES {{ number_format($reconciliationVarianceDelta, 2) }}</strong>. Please check recent manual adjustment logs to trace human entry omissions.
                </div>
                <button onclick="window.print()" class="bg-white hover:bg-red-100/50 text-red-700 font-bold border border-red-200 px-2.5 py-1 rounded text-[10px] font-sans transition print:hidden shadow-3xs shrink-0">
                    🖨️ Print Auditing Discrepancy Statement
                </button>
            </div>
        @else
            <div class="p-3 bg-green-50/50 border-t border-green-100 text-[11px] font-bold text-green-700 uppercase tracking-wide text-center">
                🎉 Financial Statement Reconciliation Complete: Expected cash assets match live system reserves perfectly.
            </div>
        @endif
    </div>

    <!-- 🏦 SUB-VAULT LIQUIDITY PARTITIONS & INTERNAL TRANSFER DESK -->
    <div class="bg-white rounded-xl shadow border border-gray-100 p-5 space-y-4">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-2 border-b border-gray-100 pb-3">
            <div>
                <h3 class="font-bold text-gray-800 text-sm">🏦 Chama Vault Partitions & Internal Capital Allocation</h3>
                <p class="text-[11px] text-gray-500">Allocate funds from the Central Collections Vault into the Loan Reserve or Expenses Sub-Vault.</p>
            </div>
            <span class="text-[10px] font-mono font-bold text-slate-600 bg-slate-100 px-2.5 py-1 rounded-lg">
                Total Physical Cash: KES {{ number_format($currentVaultReserveBalance, 2) }}
            </span>
        </div>

        <!-- 3 Sub-Vault Balance Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="p-3.5 rounded-xl bg-blue-50/50 border border-blue-100">
                <span class="text-[10px] font-bold text-blue-700 uppercase">1. Central Collections Vault</span>
                <div class="font-mono text-base font-black text-blue-900 mt-1">KES {{ number_format($centralVaultBalance, 2) }}</div>
                <p class="text-[10px] text-blue-600/80 mt-0.5">Member contributions & welfare pool</p>
            </div>
            <div class="p-3.5 rounded-xl bg-emerald-50/50 border border-emerald-100">
                <span class="text-[10px] font-bold text-emerald-700 uppercase">2. Loan Funding Reserve</span>
                <div class="font-mono text-base font-black text-emerald-900 mt-1">KES {{ number_format($loanReserveBalance, 2) }}</div>
                <p class="text-[10px] text-emerald-600/80 mt-0.5">Dedicated lending & repayment vault</p>
            </div>
            <div class="p-3.5 rounded-xl bg-amber-50/50 border border-amber-100">
                <span class="text-[10px] font-bold text-amber-700 uppercase">3. Expenses Sub-Vault</span>
                <div class="font-mono text-base font-black text-amber-900 mt-1">KES {{ number_format($expensesVaultBalance, 2) }}</div>
                <p class="text-[10px] text-amber-600/80 mt-0.5">Allocated operational budget till</p>
            </div>
        </div>

        <!-- Internal Transfer Form -->
        <form method="POST" action="{{ route('financials.vault_transfer') }}" class="grid grid-cols-1 md:grid-cols-5 gap-3 items-end pt-2 border-t border-gray-100 text-xs">
            @csrf
            <div>
                <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Destination Sub-Vault *</label>
                <select name="destination_vault" required class="w-full border border-gray-300 rounded-lg p-2 text-xs font-semibold text-gray-700">
                    <option value="loan_reserve">💰 Loan Funding Reserve</option>
                    <option value="expenses_vault">💸 Expenses Sub-Vault</option>
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Amount (KES) *</label>
                <input type="number" step="0.01" min="1" max="{{ $centralVaultBalance }}" name="amount" required placeholder="e.g. 20000" class="w-full border border-gray-300 rounded-lg p-2 text-xs font-mono">
            </div>
            <div>
                <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Ref Code (Optional)</label>
                <input type="text" name="transaction_code" placeholder="e.g. ALLOC-001" class="w-full border border-gray-300 rounded-lg p-2 text-xs font-mono">
            </div>
            <div>
                <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Allocation Memo *</label>
                <input type="text" name="description" required placeholder="e.g. Q4 operational float" class="w-full border border-gray-300 rounded-lg p-2 text-xs">
            </div>
            <div>
                <button type="submit" class="w-full bg-slate-900 hover:bg-black text-white font-bold text-xs p-2.5 rounded-lg transition shadow-xs">
                    🔄 Transfer From Central Vault
                </button>
            </div>
        </form>
    </div>


    <!-- 🔥 REFACTORED WORKSPACE SECTOR MATRIX (9-Sector Symmetrical Grid Layout) -->
    <div class="grid grid-cols-1 md:grid-cols-3 xl:grid-cols-3 gap-6">

        <!-- 💰 SECTOR 1: LOAN RESERVE POOL -->
        <a href="{{ route('ledger.loan_reserve') }}" class="bg-white p-6 rounded-xl shadow border border-gray-100 hover:shadow-md hover:border-blue-200 transition flex flex-col justify-between group animate-fadeIn">
            <div>
                <div class="w-12 h-12 bg-gray-50 rounded-xl flex items-center justify-center border border-gray-100 text-2xl group-hover:bg-blue-50 transition">💰</div>
                <h3 class="font-bold text-gray-800 group-hover:text-blue-600 text-sm mt-4 transition">Loan Funding Reserve</h3>
                <p class="text-xs text-gray-400 mt-1.5 leading-relaxed">Monitor separate group capital liquidity accounts, audit automated revenue split harvesting, and post board seed money injections.</p>
            </div>
            <div class="text-blue-600 font-bold text-[11px] mt-6 flex items-center gap-1 group-hover:underline">Manage Reserve Pool →</div>
        </a>

        <!-- 📈 SECTOR 2: MASTER LOANS AUDIT LEDGER -->
        <a href="{{ route('loans.master_ledger_report') }}" class="bg-white p-6 rounded-xl shadow border border-gray-100 hover:shadow-md hover:border-blue-200 transition flex flex-col justify-between group animate-fadeIn">
            <div>
                <div class="w-12 h-12 bg-gray-50 rounded-xl flex items-center justify-center border border-gray-100 text-2xl group-hover:bg-blue-50 transition">📈</div>
                <h3 class="font-bold text-gray-800 group-hover:text-blue-600 text-sm mt-4 transition">Master Loans Ledger</h3>
                <p class="text-xs text-gray-400 mt-1.5 leading-relaxed">Access advanced multi-filter statements tracking all group credit transactions, configure column sorting parameters, and extract CSV/PDF statements.</p>
            </div>
            <div class="text-blue-600 font-bold text-[11px] mt-6 flex items-center gap-1 group-hover:underline">Open Master Report Ledger →</div>
        </a>

        <!-- 📋 SECTOR 3: MASTER CONTRIBUTIONS AUDIT LEDGER -->
        <a href="{{ route('contributions.master_ledger_report') }}" class="bg-white p-6 rounded-xl shadow border border-gray-100 hover:shadow-md hover:border-blue-200 transition flex flex-col justify-between group animate-fadeIn">
            <div>
                <div class="w-12 h-12 bg-gray-50 rounded-xl flex items-center justify-center border border-gray-100 text-2xl group-hover:bg-blue-50 transition">📋</div>
                <h3 class="font-bold text-gray-800 group-hover:text-blue-600 text-sm mt-4 transition">Master Contributions Ledger</h3>
                <p class="text-xs text-gray-400 mt-1.5 leading-relaxed">Access the complete double-entry historical directory tracking all member share deposits, welfare collections, and transaction receipt registries.</p>
            </div>
            <div class="text-blue-600 font-bold text-[11px] mt-6 flex items-center gap-1 group-hover:underline">Open Contributions Ledger →</div>
        </a>

        <!-- 🕒 SECTOR 4: MEMBER LIFETIME SUMMARY DIRECTORY -->
        <a href="{{ route('contributions.yearly_summary') }}" class="bg-white p-6 rounded-xl shadow border border-gray-100 hover:shadow-md hover:border-blue-200 transition flex flex-col justify-between group animate-fadeIn">
            <div>
                <div class="w-12 h-12 bg-gray-50 rounded-xl flex items-center justify-center border border-gray-100 text-2xl group-hover:bg-blue-50 transition">🕒</div>
                <h3 class="font-bold text-gray-800 group-hover:text-blue-600 text-sm mt-4 transition">Lifetime Summary Directory</h3>
                <p class="text-xs text-gray-400 mt-1.5 leading-relaxed">Review continuous long-term historical member financial statements tracking multi-year sub-totals and cumulative share metrics.</p>
            </div>
            <div class="text-blue-600 font-bold text-[11px] mt-6 flex items-center gap-1 group-hover:underline">Open Lifetime Directory →</div>
        </a>

                <!-- 🏛️ SECTOR 5: LEDGER BALANCING HUB -->
        <a href="{{ route('ledger.index') }}" class="bg-white p-6 rounded-xl shadow border border-gray-100 hover:shadow-md hover:border-blue-200 transition flex flex-col justify-between group">
            <div>
                <div class="w-12 h-12 bg-gray-50 rounded-xl flex items-center justify-center border border-gray-100 text-2xl group-hover:bg-blue-50 transition">🏛️</div>
                <h3 class="font-bold text-gray-800 group-hover:text-blue-600 text-sm mt-4 transition">Ledger Balancing Hub</h3>
                <p class="text-xs text-gray-400 mt-1.5 leading-relaxed">View full general ledger double-entry balances across your capital pool lines including individual share accounts and insurance pool balances.</p>
            </div>
            <div class="text-blue-600 font-bold text-[11px] mt-6 flex items-center gap-1 group-hover:underline">Open Ledger Balancing →</div>
        </a>

        <!-- 🤝 SECTOR 6: SOCIAL EMERGENCY WELFARE DEVIATION -->
        <a href="{{ route('welfare.index') }}" class="bg-white p-6 rounded-xl shadow border border-gray-100 hover:shadow-md hover:border-blue-200 transition flex flex-col justify-between group">
            <div>
                <div class="w-12 h-12 bg-gray-50 rounded-xl flex items-center justify-center border border-gray-100 text-2xl group-hover:bg-blue-50 transition">🤝</div>
                <h3 class="font-bold text-gray-800 group-hover:text-blue-600 text-sm mt-4 transition">Welfare Payout Claims</h3>
                <p class="text-xs text-gray-400 mt-1.5 leading-relaxed">Log new milestone allocations, process incoming welfare category token requests, adjust disbursement figures, and compile print receipts.</p>
            </div>
            <div class="text-blue-600 font-bold text-[11px] mt-6 flex items-center gap-1 group-hover:underline">Open Welfare Desk →</div>
        </a>

        <!-- 🚀 SECTOR 7: AUTOMATED DIVIDEND DISTRIBUTION DESK -->
        <a href="{{ route('dividends.index') }}" class="bg-white p-6 rounded-xl shadow border border-gray-100 hover:shadow-md hover:border-blue-200 transition flex flex-col justify-between group animate-fadeIn">
            <div>
                <div class="w-12 h-12 bg-gray-50 rounded-xl flex items-center justify-center border border-gray-100 text-2xl group-hover:bg-blue-50 transition">🚀</div>
                <h3 class="font-bold text-gray-800 group-hover:text-blue-600 text-sm mt-4 transition">Dividend Distribution</h3>
                <p class="text-xs text-gray-400 mt-1.5 leading-relaxed">Calculate real-time member savings percentage ownership weights, declare surplus profit pools, and automatically inject proportional dividend payouts.</p>
            </div>
            <div class="text-blue-600 font-bold text-[11px] mt-6 flex items-center gap-1 group-hover:underline">Open Dividend Scheduler →</div>
        </a>

        <!-- 💸 SECTOR 8: OPERATIONAL EXPENSES LOG TRACKER -->
        <a href="{{ route('expenses.index') }}" class="bg-white p-6 rounded-xl shadow border border-gray-100 hover:shadow-md hover:border-blue-200 transition flex flex-col justify-between group animate-fadeIn">
            <div>
                <div class="w-12 h-12 bg-gray-50 rounded-xl flex items-center justify-center border border-gray-100 text-2xl group-hover:bg-blue-50 transition">💸</div>
                <h3 class="font-bold text-gray-800 group-hover:text-blue-600 text-sm mt-4 transition">Operational Expenditure</h3>
                <p class="text-xs text-gray-400 mt-1.5 leading-relaxed">Register administrative outlays, classify corporate expenditures categories codes, attach digital receipts vouchers, and audit overhead balances.</p>
            </div>
            <div class="text-blue-600 font-bold text-[11px] mt-6 flex items-center gap-1 group-hover:underline">Open Expense Tracker →</div>
        </a>

        <!-- 📊 NEW SECTOR: GROUP INVESTMENT PORTFOLIO HUB -->
<a href="{{ route('investments.index') }}" class="bg-white p-6 rounded-xl shadow border border-gray-100 hover:shadow-md hover:border-blue-200 transition flex flex-col justify-between group animate-fadeIn">
    <div>
        <div class="w-12 h-12 bg-gray-50 rounded-xl flex items-center justify-center border border-gray-100 text-2xl group-hover:bg-blue-50 transition">📊</div>
        <h3 class="font-bold text-gray-800 group-hover:text-blue-600 text-sm mt-4 transition">Investment Portfolio</h3>
        <p class="text-xs text-gray-400 mt-1.5 leading-relaxed">Track collective group capital assets growth benchmarks, check fund interest generation, and log land ownership title certificates.</p>
    </div>
    <div class="text-blue-600 font-bold text-[11px] mt-6 flex items-center gap-1 group-hover:underline">Open Group Assets View →</div>
</a>



        <!-- 📜 SECTOR 9: FINANCIAL AUDIT TRAILS -->
        <a href="{{ route('audit.logs') }}" class="bg-white p-6 rounded-xl shadow border border-gray-100 hover:shadow-md hover:border-blue-200 transition flex flex-col justify-between group">
            <div>
                <div class="w-12 h-12 bg-gray-50 rounded-xl flex items-center justify-center border border-gray-100 text-2xl group-hover:bg-blue-50 transition">📜</div>
                <h3 class="font-bold text-gray-800 group-hover:text-blue-600 text-sm mt-4 transition">Financial Audit Logs</h3>
                <p class="text-xs text-gray-400 mt-1.5 leading-relaxed">Review uneditable security activity timelines tracking all administrative workflow decisions, collection entries, and user authentication events.</p>
            </div>
            <div class="text-blue-600 font-bold text-[11px] mt-6 flex items-center gap-1 group-hover:underline">Open Logs View →</div>
        </a>


    </div>

</div>
@endsection
