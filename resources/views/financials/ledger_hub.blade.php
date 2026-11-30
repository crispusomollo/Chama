@extends('layouts.erp')

@section('title', 'Ledger Hub')

@section('content')

<div class="space-y-6">

    {{-- HEADER CONTROLS ROW --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-4 rounded-xl shadow border border-gray-100 print:hidden">
        <div>
            <h2 class="text-xl font-bold text-gray-800">Ledger Hub</h2>
            <p class="text-xs text-gray-500 mt-0.5">Central access point to all financial account ledgers.</p>
        </div>
        <a href="{{ route('financials.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl border border-gray-300 transition shadow-xs">
            ← Back to Financials Hub
        </a>
    </div>

    {{-- REFACTORED KPI CARDS --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

        <div class="bg-white p-5 rounded-xl shadow border border-gray-100">
            <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Total Shares Pool</p>
            <h2 class="text-2xl font-black text-green-600 mt-1">
                {{ $currency }} {{ number_format($totalShares, 2) }}
            </h2>
            <p class="text-[10px] text-gray-400 font-medium mt-1 font-mono">
                📜 {{ $shareTransactions }} transactions logged
            </p>
        </div>

        <div class="bg-white p-5 rounded-xl shadow border border-gray-100">
            <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Total Insurance Fund</p>
            <h2 class="text-2xl font-black text-blue-600 mt-1">
                {{ $currency }} {{ number_format($totalInsurance, 2) }}
            </h2>
            <p class="text-[10px] text-gray-400 font-medium mt-1 font-mono">
                🛡️ {{ $insuranceTransactions }} transactions logged
            </p>
        </div>

        <div class="bg-white p-5 rounded-xl shadow border border-indigo-100 bg-indigo-50/5">
            <p class="text-xs font-bold text-indigo-400 uppercase tracking-wider">Total Combined Ledger Value</p>
            <h2 class="text-2xl font-black text-indigo-700 mt-1">
                {{ $currency }} {{ number_format($totalLedgerValue, 2) }}
            </h2>
            <p class="text-[10px] text-indigo-400 font-medium mt-1">
                ✓ Combined group asset position
            </p>
        </div>

    </div>

    {{-- REFACTORED SECTOR NAVIGATION CARDS --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

        {{-- SHARES LINK CARD --}}
        <a href="{{ route('shares.ledger') }}" class="bg-white p-6 rounded-xl shadow border border-gray-100 hover:shadow-md hover:border-green-200 transition flex flex-col justify-between group">
            <div>
                <h3 class="font-bold text-green-700 group-hover:text-green-600 text-base transition">
                    📈 Shares Ledger Workspace
                </h3>
                <p class="text-xs text-gray-400 mt-2 leading-relaxed">
                    View individual member share allocations, review historical deposit entries, and track running capital pool aggregates.
                </p>
            </div>
            <div class="text-green-600 font-bold text-xs mt-4 flex items-center gap-1 group-hover:underline">
                Open Shares Registry →
            </div>
        </a>

        {{-- INSURANCE LINK CARD --}}
        <a href="{{ route('insurance.ledger') }}" class="bg-white p-6 rounded-xl shadow border border-gray-100 hover:shadow-md hover:border-blue-200 transition flex flex-col justify-between group">
            <div>
                <h3 class="font-bold text-blue-700 group-hover:text-blue-600 text-base transition">
                    🛡️ Insurance Ledger Workspace
                </h3>
                <p class="text-xs text-gray-400 mt-2 leading-relaxed">
                    Track social community insurance collections, audit relief contributions, and monitor active pool premium levels.
                </p>
            </div>
            <div class="text-blue-600 font-bold text-xs mt-4 flex items-center gap-1 group-hover:underline">
                Open Insurance Registry →
            </div>
        </a>

    </div>

    {{-- 🔥 SEARCH FILTERS BAR WITH EMBEDDED DOWNLOAD BUTTONS RIGHT ON TOP OF THE TABLE --}}
    <div class="bg-white p-4 rounded-xl shadow border border-gray-100 print:hidden space-y-4">
        
    {{-- BUTTONS STRIP DIRECTLY ABOVE SEARCH CONTROLS --}}
    <!-- ========================================== -->
    <!-- 🧭 UNIFIED LEDGER CONTROL ROOM FORM ROW -->
    <!-- ========================================== -->
    <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 print:hidden mt-4">
        <form method="GET" action="{{ route('ledger.index') }}" class="flex flex-col md:flex-row items-center justify-between gap-4">
            
            <!-- Left Fields Container: Combines Search & Selection Inputs -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 w-full md:w-auto flex-1">
                <div>
                    <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Search Member Profiles</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="🔍 Type name to filter..." class="w-full border border-gray-300 rounded-lg px-3 py-1.5 text-xs font-semibold focus:ring-1 focus:ring-blue-500 bg-gray-50 text-gray-700">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Filter Account Pool Type</label>
                    <select name="pool_type" onchange="this.form.submit()" class="w-full border border-gray-300 rounded-lg p-1.5 text-xs focus:ring-blue-500 text-gray-700 font-semibold bg-gray-50">
                        <option value="">-- View All Unified Pools --</option>
                        <option value="shares" {{ request('pool_type') === 'shares' ? 'selected' : '' }}>Investment Shares Ledger</option>
                        <option value="insurance" {{ request('pool_type') === 'insurance' ? 'selected' : '' }}>Welfare Insurance Ledger</option>
                    </select>
                </div>
            </div>

            <!-- Right Buttons Container: Action Download Anchors -->
            <div class="flex items-center gap-2 w-full md:w-auto justify-end pt-4 md:pt-0">
                <button type="submit" class="bg-slate-800 hover:bg-black text-white font-bold text-xs px-4 py-2 rounded-lg transition h-8 flex items-center justify-center">
                    🔍 Apply Filter
                </button>
                <a href="{{ route('ledger.export.excel', request()->query()) }}" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs px-3 py-2 rounded-lg transition h-8 flex items-center justify-center shadow-3xs" title="Export Spreadsheet">
                    📥 CSV Excel
                </a>
                <a href="{{ route('ledger.export.pdf', request()->query()) }}" target="_blank" class="bg-red-600 hover:bg-red-700 text-white font-bold text-xs px-3 py-2 rounded-lg transition h-8 flex items-center justify-center shadow-3xs" title="Download Statement">
                    🖨️ PDF Report
                </a>
                @if(request()->anyFilled(['search', 'pool_type']))
                    <a href="{{ route('ledger.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 border font-bold text-xs px-3 py-2 rounded-lg transition h-8 flex items-center justify-center" title="Clear Filters">
                        🔄
                    </a>
                @endif
            </div>

        </form>
    </div>


    {{-- COMPREHENSIVE REFACTORED DATATABLE PANEL --}}
    <div class="bg-white rounded-xl shadow border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-gray-100 text-gray-600 border-b">
                    <tr>
                        <th class="px-4 py-3 text-left">Posting Date</th>
                        <th class="px-4 py-3 text-left">Member Profile Details</th>
                        <th class="px-4 py-3 text-left">Account Fund Partition</th>
                        <th class="px-4 py-3 text-left">Description Memo Remarks</th>
                        <th class="px-4 py-3 text-right">Debit Outflow (-)</th>
                        <th class="px-4 py-3 text-right">Credit Inflow (+)</th>
                        <th class="px-4 py-3 text-right">Running Net Balance</th> <!-- 🚀 NEW COLUMN -->
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($ledgerRows as $row)
                        <tr class="hover:bg-gray-50/50 transition text-xs font-medium text-gray-700">
                            <td class="px-4 py-3.5 text-gray-400 font-mono font-bold">
                                {{ \Carbon\Carbon::parse($row->date)->format('d M Y') }}
                            </td>
                            <td class="px-4 py-3.5 font-bold text-gray-900">
                                {{ $row->member_name }}
                            </td>
                            <td class="px-4 py-3.5">
                                @if($row->pool_type === 'shares')
                                    <span class="px-2 py-0.5 rounded font-black text-[9px] bg-green-50 text-green-700 border border-green-200 uppercase tracking-wider">INVESTMENT SHARES</span>
                                @else
                                    <span class="px-2 py-0.5 rounded font-black text-[9px] bg-blue-50 text-blue-700 border border-blue-200 uppercase tracking-wider">WELFARE POOL</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-gray-600 font-sans text-xs max-w-xs truncate">
                                {{ $row->description }}
                            </td>
                            <td class="px-4 py-3.5 font-bold text-right {{ $row->debit > 0 ? 'text-red-600' : 'text-gray-300' }}">
                                {{ $row->debit > 0 ? '- ' . number_format($row->debit, 2) : '-' }}
                            </td>
                            <td class="px-4 py-3.5 font-bold text-right {{ $row->credit > 0 ? 'text-green-600' : 'text-gray-300' }}">
                                {{ $row->credit > 0 ? '+ ' . number_format($row->credit, 2) : '-' }}
                            </td>
                            <!-- RUNNING COMBINED GENERAL LEDGER BALANCE -->
                            <td class="px-4 py-3.5 text-right font-black font-mono text-slate-800 bg-gray-50/30">
                                 {{ number_format($row->running_balance, 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-8 text-center text-gray-400 italic font-medium">
                                No financial transaction log entries found inside the current ledger pools.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        {{-- FIXED NAVIGATION BASE CONTAINER --}}
        @if(method_exists($ledgerRows, 'links'))
            <div class="p-3 border-t bg-gray-50/50 print:hidden">
                {{ $ledgerRows->links() }}
            </div>
        @endif
    </div>

</div>

@endsection

