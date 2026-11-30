@extends('layouts.erp')

@section('title', 'Financial Year-End Closing & Period Lock Desk')

@section('content')
<div class="space-y-6 max-w-5xl mx-auto mt-2">

    <!-- FLASH MESSAGES HANDLING RIBBON -->
    @if(session('success'))
        <div class="p-4 bg-emerald-100 border-l-4 border-emerald-500 text-emerald-800 rounded-xl shadow-3xs text-xs font-bold">
            ✅ {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="p-4 bg-red-100 border-l-4 border-red-500 text-red-800 rounded-xl shadow-3xs text-xs font-bold">
            🛑 {{ session('error') }}
        </div>
    @endif

    <!-- 🧭 TOP HEADER ACTION RIBBON BAR -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-5 rounded-xl shadow-sm border border-gray-100">
        <div>
            <h2 class="text-lg font-black text-gray-900 tracking-tight">Fiscal Calendar Year-End Closing Desk</h2>
            <p class="text Red text-xs text-gray-500 mt-0.5">Authorize administrative cutoff parameters, freeze historical transaction ledgers records, and compile rollover snapshots.</p>
        </div>
        <a href="{{ route('financials.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl border border-gray-300 transition shadow-3xs">
            ← Back to Financials Hub
        </a>
    </div>

    <!-- 📊 DUAL PANEL ACTIVE WORKSPACE OVERVIEW GRID -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- COLUMN 1: LIVE SUB-LEDGERS RECONCILIATION CLOSURE INITIALIZER -->
        <div class="bg-white p-5 rounded-xl shadow border border-gray-100 h-fit space-y-4">
            <div>
                <h3 class="font-black text-gray-800 text-sm uppercase tracking-wide">Period Lock Initializer</h3>
                <p class="text-[11px] text-gray-400 mt-0.5 leading-normal">Freeze the active accounting year. This operation permanently blocks back-dated contributions deposits, loans, or expenses inputs from altering data [INDEX].</p>
            </div>

            <!-- Current Running Snapshot Breakdown Box -->
            <div class="p-3.5 bg-slate-950 text-white rounded-xl font-mono text-[11px] space-y-2 border border-slate-800">
                <span class="text-[9px] font-sans font-black tracking-widest text-blue-400 block uppercase">Active Rollover Balance Preview</span>
                <div class="flex justify-between">
                    <span class="text-slate-500 font-sans">Target Year:</span>
                    <span class="font-bold text-white">FY-{{ $currentYear }}</span>
                </div>
                <div class="flex justify-between border-t border-slate-900 pt-1.5">
                    <span class="text-slate-500 font-sans">Shares Capital base:</span>
                    <span class="text-green-400 font-bold">KES {{ number_format($liveSharesAggregate, 2) }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500 font-sans">Vault Reserves Till:</span>
                    <span class="text-blue-400 font-bold">KES {{ number_format($liveReservesAggregate, 2) }}</span>
                </div>
            </div>

            <!-- Action Post Form: Commits the permanent period lock gate block -->
            <form method="POST" action="{{ route('financials.year_close.lock') }}" class="space-y-3.5 font-bold text-xs text-gray-600" onsubmit="return confirm('🚨 CORE PERIOD LOCKOUT WARNING: Executing this function permanently freezes all ledger data rows matching the targeted year. Back-dated record editing or omissions adjustments will be disabled permanently. Proceed?')">
                @csrf
                <div>
                    <label class="block text-gray-700 mb-1">Target Closing Fiscal Year *</label>
                    <select name="calendar_year" required class="w-full text-xs p-2.5 border border-gray-300 rounded-lg bg-white font-mono text-gray-800 font-bold focus:ring-1 focus:ring-blue-500">
                        <option value="{{ $currentYear }}" selected>Year-End Cutoff: {{ $currentYear }} (Current Active Session)</option>
                        <option value="{{ $currentYear - 1 }}">Year-End Cutoff: {{ $currentYear - 1 }}</option>
                    </select>
                </div>

                <div>
                    <label class="block text-gray-700 mb-1">Annual Auditor Review & Closure Notes Particulars *</label>
                    <textarea name="audit_closure_notes" rows="4" required placeholder="Itemize final audit certification parameters, note committee approval resolutions, or copy general financial statements balance check summaries..." class="w-full text-xs p-2.5 border border-gray-300 rounded-lg font-medium leading-normal bg-white focus:ring-1 focus:ring-blue-500 shadow-inner"></textarea>
                </div>

                <button type="submit" class="w-full bg-slate-900 hover:bg-black text-white text-xs font-black py-3 px-4 rounded-xl shadow tracking-wide uppercase transition">
                    🔒 Authorize Year-End Cutoff & Lock Period
                </button>
            </form>
        </div>

        <!-- COLUMN 2 & 3: HISTORICAL AUDITED CLOSURES LOG REGISTER -->
        <div class="lg:col-span-2 bg-white rounded-xl shadow border border-gray-100 overflow-hidden flex flex-col justify-between min-h-[420px]">
            <div>
                <div class="p-4 bg-gray-50 border-b">
                    <h3 class="font-black text-gray-800 text-xs uppercase tracking-wider">Historical Corporate Cutoff & Fiscal Period Closure Journals</h3>
                    <p class="text-[11px] text-gray-400 mt-0.5">Audited tracker registry showing locked historical years, frozen asset snapshots, and executive resolution notes [INDEX].</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left border-collapse">
                        <thead class="bg-gray-100/80 text-gray-500 uppercase font-bold border-b border-gray-200">
                            <tr>
                                <th class="p-3">Fiscal Year</th>
                                <th class="p-3 text-right">Frozen Savings Snapshot</th>
                                <th class="p-3 text-right">Frozen Vault Snapshot</th>
                                <th class="p-3">Closure Date Stamp</th>
                                <th class="p-3 text-center">Status</th>
                            </tr>
                        </thead>
                                                <!-- 🚀 FIXED: Cleaned up trailing placeholder text tags -->
                        <tbody class="divide-y divide-gray-100 text-gray-700 font-semibold">
                            @forelse($yearsStates as $state)
                                <tr class="hover:bg-slate-50/50 transition">
                                    <td class="p-3">
                                        <div class="font-black text-slate-900 text-sm">📅 FY-{{ $state->calendar_year }}</div>
                                        <p class="text-[11px] font-serif italic text-gray-400 leading-normal max-w-xs mt-1">"{{ $state->audit_closure_notes }}"</p>
                                        <div class="text-[9px] text-gray-400 font-mono font-bold uppercase tracking-tight mt-1">By Auth ID: #{{ $state->closed_by_user_id }}</div>
                                    </td>
                                    <td class="p-3 font-mono font-bold text-gray-600 text-right">KES {{ number_format($state->closed_shares_aggregate, 2) }}</td>
                                    <td class="p-3 font-mono font-bold text-blue-600 text-right">KES {{ number_format($state->closed_reserves_aggregate, 2) }}</td>
                                    <td class="p-3 text-gray-400 font-mono text-[11px] font-medium">{{ \Carbon\Carbon::parse($state->closed_at_date)->format('d M Y') }}</td>
                                    <td class="p-3 text-center">
                                        <span class="px-2 py-0.5 rounded text-[9px] font-black uppercase tracking-wider font-mono bg-red-50 text-red-700 border border-red-200 shadow-3xs animate-pulse">
                                            🔒 CLOSED_LOCKED
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="p-16 text-center text-gray-400 italic font-medium">
                                        <span class="text-3xl block mb-2">🏛️</span>
                                        No financial calendar periods have been closed out inside this chama database registers.<br>
                                        <span class="text-[10px] not-italic font-normal text-gray-400 mt-1 block">All fiscal year sessions are currently open for standard bookkeeping transaction inputs.</span>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>

                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- 🚀 SUGGESTION TERMINAL INTEGRATION: LINK ON HOME FINANCIAL CARD HUB -->
    <div class="bg-blue-50 border border-blue-100 p-4 rounded-xl flex items-center justify-between gap-4 text-xs font-medium text-blue-800 leading-normal">
        <div>
            <strong>💡 Modern ERP Integration Tip:</strong><br>
            To wire an intake shortcut on your main landing dashboard page, copy this link reference string cell block and map it onto any sector grid container anchor card inside your <code>financials/index.blade.php</code> menu workspace [source: 2]:
        </div>
        <div class="bg-white p-2 border border-blue-200 rounded-lg text-right font-mono text-[10px] text-gray-600 font-bold select-all shrink-0">
            &lt;a href="{{ route('financials.year_close.index') }}"&gt; Open Year Cutoff Desk &lt;/a&gt;
        </div>
    </div>

</div>
@endsection
