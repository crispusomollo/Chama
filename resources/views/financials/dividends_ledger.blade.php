@extends('layouts.erp')

@section('title', 'Dividend Distribution Event Ledger')

@section('content')
<div class="space-y-6 max-w-5xl mx-auto">

    <!-- Shortcut Navigation Row -->
    <div class="flex items-center justify-between">
        <a href="{{ route('dividends.index') }}" class="text-xs font-bold text-slate-500 hover:text-slate-900 transition flex items-center gap-1">
            ← Return to Dividends Configuration Desk
        </a>
        <span class="text-[10px] font-mono font-bold uppercase bg-slate-100 px-2 py-1 rounded text-slate-600 border">
            Status: Disbursed & Audited
        </span>
    </div>

    <!-- 1. EVENT AUDIT SUMMARY CARD -->
    <div class="bg-slate-950 text-white rounded-2xl p-6 shadow-sm border border-slate-800 relative overflow-hidden">
        <div class="absolute right-0 top-0 opacity-10 transform translate-x-10 -translate-y-10 font-black text-8xl select-none">
            FY-{{ $log->financial_year }}
        </div>
        <div class="relative z-10 flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
            <div class="space-y-1">
                <p class="text-[10px] font-black tracking-widest text-blue-400 uppercase">Capital Pool Settlement Log</p>
                <h1 class="text-xl font-black tracking-tight">Financial Year {{ $log->financial_year }} Profit Split Allocation Ledger</h1>
                <p class="text-xs text-slate-400 max-w-2xl leading-relaxed">
                    This audited distribution register outlines individual participant equity weights and cash payouts authorized on {{ $log->created_at->format('d M Y \a\t H:i') }}.
                </p>
            </div>
                        <div class="bg-slate-900/60 p-4 rounded-xl border border-slate-800 text-right min-w-[220px] space-y-2">
                <div>
                    <span class="block text-[9px] font-bold uppercase tracking-wider text-slate-500">TOTAL DISTRIBUTED POOL</span>
                    <span class="text-lg font-mono font-black text-green-400">KES {{ number_format($log->total_profit_pool, 2) }}</span>
                </div>
                <div class="border-t border-slate-800/80 pt-1.5 pb-1">
                    <span class="block text-[9px] font-bold uppercase tracking-wider text-slate-500">COMBINED CAPITAL BASE</span>
                    <span class="text-xs font-mono font-bold text-slate-3xl text-slate-300">KES {{ number_format($log->total_group_shares_base, 2) }}</span>
                </div>
                <!-- 🚀 ADDED: LEDGER SPECIFIC ACTIONS DOWN CHANNELS -->
                <div class="pt-2 border-t border-slate-800 flex justify-end gap-1">
                    <a href="{{ route('dividends.export.excel', $log->id) }}" class="bg-slate-800 hover:bg-slate-700 text-white font-bold p-1 px-2 rounded text-[9px] border border-slate-700 transition">💾 Excel</a>
                    <a href="{{ route('dividends.export.pdf', $log->id) }}" target="_blank" class="bg-slate-800 hover:bg-slate-700 text-white font-bold p-1 px-2 rounded text-[9px] border border-slate-700 transition">🖨️ PDF</a>
                </div>
            </div>

        </div>
    </div>

    <!-- 2. MINUTES EXTRACT CARD -->
    <div class="bg-white p-5 rounded-2xl shadow-3xs border border-gray-100">
        <h3 class="text-xs font-black text-gray-400 uppercase tracking-wider border-b pb-2 mb-3">Official Committee Authorization Extract</h3>
        <div class="text-xs text-gray-600 bg-gray-50 p-4 rounded-xl border border-gray-200/60 font-medium leading-relaxed italic shadow-inner">
            "{{ $log->board_resolution_minutes }}"
        </div>
        <div class="flex gap-4 text-[11px] text-gray-400 font-semibold font-mono mt-3 px-1">
            <span>👤 Authorized By: <strong class="text-gray-600 font-sans font-bold">{{ $log->authorizer ? $log->authorizer->name : 'System Auditor' }}</strong></span>
            <span>📅 Stamp: {{ $log->created_at->format('d M Y, H:i') }}</span>
        </div>
    </div>

    <!-- 3. DETAILED INDIVIDUAL ALLOCATIONS MATRIX -->
    <div class="bg-white rounded-2xl shadow border border-gray-100 overflow-hidden">
        <div class="p-4 bg-gray-50 border-b">
            <h3 class="font-black text-gray-800 text-xs uppercase tracking-wider">Individual Allocation Breakdown Register</h3>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left border-collapse">
                <thead class="bg-gray-100/80 text-gray-500 uppercase font-bold border-b border-gray-200">
                    <tr>
                        <th class="p-4">Chama Member Profile</th>
                        <th class="p-4 text-right">Shares Equity Balance Snapshot</th>
                        <th class="p-4 text-center">Calculated Capital Ownership Weight</th>
                        <th class="p-4 text-right">Net Dividend Payout Allocated</th>
                        <th class="p-4 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @foreach($log->allocations as $allocation)
                        <tr class="hover:bg-slate-50/50 transition duration-100">
                            <td class="p-4">
                                <div class="font-bold text-gray-900">👤 {{ $allocation->member ? ($allocation->member->firstname . ' ' . $allocation->member->lastname) : 'Chama Participant' }}</div>
                                <div class="text-gray-400 font-mono text-[10px] font-medium mt-0.5">ID/PIN: {{ $allocation->member->tax_id ?? 'N/A' }}</div>
                            </td>
                            <td class="p-4 font-mono font-bold text-gray-600 text-right">KES {{ number_format($allocation->member_shares_snapshot, 2) }}</td>
                            <td class="p-4 text-center font-mono font-black text-slate-500">
                                <span class="bg-slate-100 border px-2 py-0.5 rounded text-[10px]">{{ $allocation->ownership_percentage }}%</span>
                            </td>
                            <td class="p-4 font-mono font-black text-emerald-600 text-right text-sm">KES {{ number_format($allocation->payout_amount, 2) }}</td>
                            <td class="p-4 text-center">
                                <span class="px-2 py-0.5 rounded text-[9px] font-black uppercase tracking-wider font-mono bg-green-50 text-green-700 border border-green-200 shadow-3xs">
                                    {{ $allocation->payout_status }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        
        <!-- Bottom Reconciliation Summary Banner Bar -->
        <div class="p-4 bg-slate-900 text-white flex flex-row justify-between items-center text-xs font-black tracking-wide uppercase font-mono">
            <span>Total Reconciliation Audit Aggregate Balance</span>
            <span class="text-sm text-green-400">KES {{ number_format($log->allocations->sum('payout_amount'), 2) }}</span>
        </div>
    </div>

</div>
@endsection

