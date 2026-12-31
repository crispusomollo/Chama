@extends('layouts.erp')

@section('title', 'Loan Funding Reserve Desk')

@section('content')
<div class="space-y-6">

    <!-- 🧭 TOP CONTROLS NAVIGATION HEADER ROW -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-4 rounded-xl shadow-sm border border-gray-100 print:hidden">
        <div>
            <h2 class="text-xl font-bold text-gray-800">Loan Funding Reserve Pool</h2>
            <p class="text-xs text-gray-500 mt-0.5">Manage separate group asset allocations, monitor liquidity gates, and audit harvested interest revenues.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <!-- 📥 EXCEL EXPORT BUTTON -->
            <a href="{{ route('ledger.loan_reserve.export', array_merge(request()->all(), ['format' => 'csv'])) }}" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs px-3.5 py-2.5 rounded-xl transition shadow-2xs flex items-center gap-1.5">
                📥 Export CSV
            </a>
            <!-- 🖨️ PDF EXPORT BUTTON -->
            <a href="{{ route('ledger.loan_reserve.export', array_merge(request()->all(), ['format' => 'pdf'])) }}" target="_blank" class="bg-gray-800 hover:bg-gray-900 text-white font-bold text-xs px-3.5 py-2.5 rounded-xl transition shadow-2xs flex items-center gap-1.5">
                🖨️ Print PDF
            </a>
            <a href="{{ route('financials.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl border border-gray-300 transition shadow-2xs">
                ← Back Hub
            </a>
        </div>
    </div>

    <!-- 📊 REVENUE POOL METRICS BANNER GRID -->
        <!-- 📊 LOAN RESERVE METRICS & REVENUE SPLIT GRID -->
    <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-6 gap-4">
        <div class="bg-white p-4 rounded-xl shadow-xs border-l-4 border-blue-600">
            <p class="text-[10px] font-bold text-gray-400 uppercase">Available Loan Liquidity</p>
            <h3 class="text-sm font-black text-gray-800 mt-0.5">KES {{ number_format($currentBalance, 2) }}</h3>
        </div>
        <div class="bg-white p-4 rounded-xl shadow-xs border-l-4 border-slate-700">
            <p class="text-[10px] font-bold text-gray-400 uppercase">Capital Allocated / Injected</p>
            <h3 class="text-sm font-black text-gray-700 mt-0.5">KES {{ number_format($totalInjected, 2) }}</h3>
        </div>
        <div class="bg-white p-4 rounded-xl shadow-xs border-l-4 border-indigo-500">
            <p class="text-[10px] font-bold text-gray-400 uppercase">Net Disbursed Out</p>
            <h3 class="text-sm font-black text-indigo-600 mt-0.5">KES {{ number_format($totalDisbursed, 2) }}</h3>
        </div>
        <div class="bg-white p-4 rounded-xl shadow-xs border-l-4 border-teal-500">
            <p class="text-[10px] font-bold text-gray-400 uppercase">Principal Recovered</p>
            <h3 class="text-sm font-black text-teal-700 mt-0.5">KES {{ number_format($totalPrincipalRecovered, 2) }}</h3>
        </div>
        <div class="bg-white p-4 rounded-xl shadow-xs border-l-4 border-emerald-500">
            <p class="text-[10px] font-bold text-gray-400 uppercase">Interest Harvested</p>
            <h3 class="text-sm font-black text-emerald-600 mt-0.5">KES {{ number_format($totalInterestHarvested, 2) }}</h3>
        </div>
        <div class="bg-white p-4 rounded-xl shadow-xs border-l-4 border-amber-500">
            <p class="text-[10px] font-bold text-gray-400 uppercase">Fines / Penalties Collected</p>
            <h3 class="text-sm font-black text-amber-600 mt-0.5">KES {{ number_format($totalFinesHarvested, 2) }}</h3>
        </div>
    </div>

    <!-- 💡 PROJECTED COLLECTION & INTEREST YIELD ESTIMATOR -->
    <div class="bg-blue-50/70 border border-blue-200 rounded-xl p-4 flex flex-col md:flex-row md:items-center justify-between gap-3 text-xs">
        <div>
            <span class="font-black text-blue-900 uppercase tracking-wide">📈 Loan Reserve Yield & Collection Projection ({{ $policyInterestRate }}% Upfront Rate)</span>
            <p class="text-[11px] text-blue-700 mt-0.5">
                Deploying current liquidity of <strong>KES {{ number_format($currentBalance, 2) }}</strong> supports <strong>KES {{ number_format($projectedLoanFaceValue, 2) }}</strong> in total loan face value, generating <strong>KES {{ number_format($projectedCollectibleInterest, 2) }}</strong> in collectible upfront interest.
            </p>
        </div>
        <span class="font-mono font-bold text-blue-800 bg-white px-3 py-1.5 rounded-lg border border-blue-200 shrink-0">
            Central Vault Available: KES {{ number_format($centralVaultAvailable, 2) }}
        </span>
    </div>


    <!-- 🔍 SEARCH, SORT, AND FILTERING BAR CONTROL MATRICES -->
    <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 print:hidden">
        <form method="GET" action="{{ route('ledger.loan_reserve') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
            <div>
                <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1 tracking-wider">Keyword Search</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search description or ref code..." class="w-full border border-gray-300 rounded-lg p-2 text-xs focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1 tracking-wider">Stream Category</label>
                <select name="type" onchange="this.form.submit()" class="w-full border border-gray-300 rounded-lg p-2 text-xs text-gray-700 focus:ring-blue-500">
                    <option value="">-- All Categories --</option>
                    <option value="central_vault_allocation" {{ request('type') == 'central_vault_allocation' ? 'selected' : '' }}>Central Vault Allocations</option>
                    <option value="injection" {{ request('type') == 'injection' ? 'selected' : '' }}>Board Capital Injections</option>
                    <option value="disbursement" {{ request('type') == 'disbursement' ? 'selected' : '' }}>Loan Capital Payouts</option>
                    <option value="repayment_collection" {{ request('type') == 'repayment_collection' ? 'selected' : '' }}>Repayment Collections</option>
                    <option value="loan_reversal" {{ request('type') == 'loan_reversal' ? 'selected' : '' }}>Loan Reversal Inflows</option>
                    <option value="drawdown" {{ request('type') == 'drawdown' ? 'selected' : '' }}>Reserve Drawdowns</option>
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1 tracking-wider">Sort Direction Order</label>
                <select name="sort" onchange="this.form.submit()" class="w-full border border-gray-300 rounded-lg p-2 text-xs text-gray-700 focus:ring-blue-500">
                    <option value="desc" {{ request('sort') !== 'asc' ? 'selected' : '' }}>Newest Entries First</option>
                    <option value="asc" {{ request('sort') === 'asc' ? 'selected' : '' }}>Oldest Entries First</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="w-full bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs p-2 rounded-lg shadow-xs transition">Apply Filters</button>
                @if(request()->anyFilled(['search', 'type', 'sort']))
                    <a href="{{ route('ledger.loan_reserve') }}" class="w-full bg-gray-100 hover:bg-gray-200 text-gray-700 text-center font-bold text-xs p-2 rounded-lg border transition">Clear</a>
                @endif
            </div>
        </form>
    </div>

    

    <!-- MAIN ACTIVE ACTIONS SPLIT GRID WORKSPACE -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start mt-4">
        
        <!-- 📝 LEFT COLUMN: BOARD CAPITAL INJECTION FORM -->
        <div class="lg:col-span-1 bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-4 bg-gray-50/80 border-b">
                <h3 class="font-bold text-gray-800 text-sm">Inject Reserve Capital</h3>
                <p class="text-[11px] text-gray-500 mt-0.5">Deposit new bank seed money, grant capital, or equity funds straight to the loan pool.</p>
            </div>

                        <form method="POST" action="{{ route('ledger.loan_reserve.inject') }}" class="p-5 space-y-4"
                  x-data="{ submitting: false, source: 'central_vault', amount: 0, centralMax: {{ $centralVaultAvailable }} }"
                  @submit="submitting = true">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Funding Source *</label>
                    <select name="funding_source" x-model="source" class="w-full border border-gray-300 rounded-lg p-2.5 text-xs font-semibold text-gray-700">
                        <option value="central_vault">🏦 Pull from Central Vault (Avail: KES {{ number_format($centralVaultAvailable, 2) }})</option>
                        <option value="board_injection">💼 External Board / Seed Capital Injection</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Allocation / Injection Amount (KES) *</label>
                    <input name="amount" type="number" step="0.01" min="1" x-model.number="amount" required placeholder="e.g. 25000" class="w-full border border-gray-300 rounded-lg p-2.5 text-xs font-mono">
                    <p x-show="source === 'central_vault'" class="text-[10px] mt-1 font-mono" :class="amount > centralMax ? 'text-red-600 font-bold' : 'text-blue-600'">
                        <span x-text="amount > centralMax ? '⚠️ Exceeds Central Vault available cash!' : 'Remaining Central Vault after transfer: KES ' + Math.max(0, centralMax - (amount || 0)).toLocaleString('en-US', {minimumFractionDigits: 2})"></span>
                    </p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Transaction / Reference Code (Optional)</label>
                    <input name="transaction_code" type="text" placeholder="e.g. TRF-002 or MPESA-REF" class="w-full border border-gray-300 rounded-lg p-2.5 text-xs">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Board Memo / Rationale *</label>
                    <textarea name="description" rows="2" required placeholder="Describe allocation or board resolution..." class="w-full text-xs p-2 border border-gray-300 rounded-lg"></textarea>
                </div>
                
                <div class="border-t pt-4 flex justify-end">
                    <button type="submit" :disabled="submitting || (source === 'central_vault' && amount > centralMax)" class="bg-blue-600 hover:bg-blue-700 disabled:opacity-40 text-white font-bold text-xs px-5 py-2.5 rounded-xl shadow-xs transition">
                        <span x-text="submitting ? 'Processing...' : '💸 Confirm Reserve Funding'"></span>
                    </button>
                </div>
            </form>


            <!-- 🚀 NEW ACTION TRIGGER BACK-LINK IN THE RESERVES TOP ROW BAR -->
            @hasanyrole('admin|treasurer')
            <a href="{{ route('ledger.loan_reserve.drawdown') }}" 
                class="bg-slate-400 hover:bg-black text-white font-bold text-xs px-2 py-1.5 rounded-xl shadow transition flex items-center gap-1.5">
            </a>
            @endhasanyrole

        </div>

        <!-- 🗂️ RIGHT COLUMN: REFACTORED CHRONOLOGICAL AUDIT STATEMENT LOGS -->
        <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-4 bg-gray-50/80 border-b">
                <h3 class="font-bold text-gray-800 text-sm">Reserve Capital Audit Registry</h3>
                <p class="text-[11px] text-gray-500 mt-0.5">Uneditable history tracking inflows, payouts, system revenue harvests, and responsible officers.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead class="bg-gray-100 text-gray-600 border-b">
                        <tr>
                            <th class="px-4 py-3 text-left">Transaction Details</th>
                            <th class="px-4 py-3 text-left">Ref Code</th>
                            <th class="px-4 py-3 text-right">Debit (-)</th>
                            <th class="px-4 py-3 text-right">Credit (+)</th>
                            <th class="px-4 py-3 text-right">Pool Balance</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($transactions as $tx)
                            <tr class="hover:bg-gray-50/50 transition">
                                <td class="px-4 py-3.5">
                                    <div class="font-medium text-gray-800">{{ $tx->description }}</div>
                                    <div class="flex flex-wrap items-center gap-2 mt-1 text-[10px] text-gray-400">
                                        <span>📅 {{ \Carbon\Carbon::parse($tx->created_at)->format('d M Y H:i') }}</span>
                                        <!-- 🚀 RESPONSIBLE OFFICER TRACKING BADGE -->
                                        <span class="bg-gray-100 text-gray-600 font-semibold px-1.5 py-0.5 rounded">
                                            💼 Admin: {{ $tx->officer_name ?? 'System Automated' }}
                                        </span>

                                        @if($tx->type === 'central_vault_allocation')
                                            <span class="bg-blue-50 text-blue-700 border border-blue-200 font-bold px-1.5 py-0.5 rounded">🏦 From Central Vault</span>
                                        @elseif($tx->type === 'injection')
                                            <span class="bg-purple-50 text-purple-700 border border-purple-200 font-bold px-1.5 py-0.5 rounded">💼 Board Injection</span>
                                        @elseif($tx->type === 'loan_reversal')
                                            <span class="bg-red-50 text-red-700 border border-red-200 font-bold px-1.5 py-0.5 rounded">🔄 Loan Reversal</span>
                                        @endif

                                        @if($tx->type === 'repayment_collection' && (($tx->principal_component ?? 0) > 0 || ($tx->interest_component ?? 0) > 0 || ($tx->fines_component ?? 0) > 0))
                                            <span class="bg-teal-50 text-teal-700 font-mono font-bold px-1.5 py-0.5 rounded">Principal: KES {{ number_format($tx->principal_component, 2) }}</span>
                                            <span class="bg-emerald-50 text-emerald-700 font-mono font-bold px-1.5 py-0.5 rounded">Interest: KES {{ number_format($tx->interest_component, 2) }}</span>
                                            <span class="bg-amber-50 text-amber-700 font-mono font-bold px-1.5 py-0.5 rounded">Fines: KES {{ number_format($tx->fines_component, 2) }}</span>
                                        @endif


                                    </div>
                                </td>
                                <!-- REFERENCE CODE CELL -->
                                <td class="px-4 py-3.5 font-mono text-gray-500 font-semibold">
                                    {{ $tx->transaction_code ?? 'N/A' }}
                                </td>
                                <td class="px-4 py-3.5 text-right font-semibold text-red-600">
                                    {{ $tx->debit > 0 ? 'KES ' . number_format($tx->debit, 2) : '-' }}
                                </td>
                                <td class="px-4 py-3.5 text-right font-semibold text-green-600">
                                    {{ $tx->credit > 0 ? 'KES ' . number_format($tx->credit, 2) : '-' }}
                                </td>
                                <td class="px-4 py-3.5 text-right font-black text-slate-800 bg-gray-50/30">
                                    KES {{ number_format($tx->balance, 2) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-gray-400 italic">No reserve transactions logged.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if(isset($transactions) && $transactions->hasPages())
                <div class="p-3 border-t bg-gray-50/50 flex justify-between items-center print:hidden">
                    <div class="text-xs text-gray-500 font-medium">
                        Showing {{ $transactions->firstItem() }} to {{ $transactions->lastItem() }} of {{ $transactions->total() }} entries
                    </div>
                    <div class="text-xs pagination-wrapper">
                        {{ $transactions->links() }}
                    </div>
                </div>
            @endif
        </div>

    </div>
</div>
@endsection
