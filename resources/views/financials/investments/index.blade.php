@extends('layouts.erp')

@section('title', 'Group Investments Matrix Hub')

@section('content')
<div class="space-y-6">

    {{-- 1. UNIFORM INTRO RIBBON HEADER BANNER --}}
    <div class="bg-white p-4 rounded-xl shadow border border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-gray-800">
                Shared Investment Portfolio Hub
            </h2>
            <p class="text-xs text-gray-500 mt-0.5">
                Real-time tracking of collective group asset appreciation, capital deployments, and realized profit dividend yields.
            </p>
        </div>
        @if(auth()->user()->hasAnyRole(['admin', 'treasurer']) || auth()->user()->email === 'admin@chama.test')
            <div class="shrink-0">
                <a href="{{ route('investments.create') }}" class="inline-flex items-center justify-center bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl shadow-sm transition tracking-wide">
                    ➕ Deploy New Capital Venture
                </a>
            </div>
        @endif
    </div>

    {{-- 2. REAL-TIME COLLECTIVE WEALTH KPI MATRIX --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        
        <div class="bg-white p-4 rounded-xl border border-gray-100 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Total Deployed Capital</p>
                <h4 class="text-lg font-black text-gray-800 mt-1 font-mono">{{ $currency }} {{ number_format($totalCapitalDeployed, 2) }}</h4>
                <span class="text-[9px] text-gray-400 block mt-0.5">Absolute cash released from vault</span>
            </div>
            <span class="text-2xl p-2 bg-gray-50 rounded-lg">💼</span>
        </div>

        <div class="bg-white p-4 rounded-xl border border-gray-100 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[10px] font-bold text-blue-900 uppercase tracking-wider">Current Net Valuation</p>
                <h4 class="text-lg font-black text-blue-700 mt-1 font-mono">{{ $currency }} {{ number_format($currentAssetValuation, 2) }}</h4>
                <span class="text-[9px] text-blue-500 font-medium block mt-0.5">Estimated collective asset value</span>
            </div>
            <span class="text-2xl p-2 bg-blue-50 rounded-lg">📈</span>
        </div>

        <div class="bg-white p-4 rounded-xl border border-gray-100 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[10px] font-bold text-green-900 uppercase tracking-wider">Realized Yields Harvested</p>
                <h4 class="text-lg font-black text-green-700 mt-1 font-mono">{{ $currency }} {{ number_format($totalRealizedYields, 2) }}</h4>
                <span class="text-[9px] text-green-500 font-medium block mt-0.5">Cash returns injected back to vault</span>
            </div>
            <span class="text-2xl p-2 bg-green-50 rounded-lg">💰</span>
        </div>

        <div class="bg-white p-4 rounded-xl border border-gray-100 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Net Portfolio Growth</p>
                <h4 class="text-lg font-black {{ $growthPercentage > 0 ? 'text-emerald-600' : 'text-gray-700' }} mt-1 font-mono">
                    {{ $growthPercentage > 0 ? '+' : '' }}{{ number_format($growthPercentage, 2) }}%
                </h4>
                <span class="text-[9px] text-gray-400 block mt-0.5">Book capital value appreciation rate</span>
            </div>
            <span class="text-2xl p-2 bg-emerald-50 rounded-lg">🚀</span>
        </div>

    </div>

    {{-- DUAL COLUMN SUB-DESK WORKSPACE GRID --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        {{-- ASSETS REGISTER ROSTER (LEFT 2 COLUMNS) --}}
        <div class="lg:col-span-2 space-y-4">
            <div class="px-1 flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-gray-700 text-sm">Active Asset Holdings Roll</h3>
                    <p class="text-xs text-gray-400">Chronological inventory directory tracking the group's current legal investments.</p>
                </div>
            </div>

            <div class="bg-white border border-gray-100 rounded-xl shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-gray-50 text-gray-500 border-b font-bold">
                            <tr>
                                <th class="p-3.5">Asset Particulars</th>
                                <th class="p-3.5">Category Stream</th>
                                <th class="p-3.5 text-right">Purchase Price</th>
                                <th class="p-3.5 text-right">Current Book Value</th>
                                <th class="p-3.5 text-center">Status</th>
                                <th class="p-3.5 text-center print:hidden">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @forelse($investments as $inv)
                                <tr class="hover:bg-gray-50/40 transition">
                                    <td class="p-3.5">
                                        <div class="font-bold text-gray-900">{{ $inv->asset_name }}</div>
                                        <div class="text-[10px] text-gray-400 font-mono tracking-tight mt-0.5">
                                            Acquired: {{ \Carbon\Carbon::parse($inv->purchase_date)->format('d M Y') }}
                                        </div>
                                    </td>
                                    <td class="p-3.5">
                                        <span class="bg-slate-50 text-slate-700 border px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wide font-mono">
                                            {{ $inv->category }}
                                        </span>
                                    </td>
                                    <td class="p-3.5 text-right font-mono text-gray-600 font-semibold">
                                        {{ number_format($inv->purchase_price, 2) }}
                                    </td>
                                    <td class="p-3.5 text-right font-mono font-bold text-blue-700">
                                        {{ number_format($inv->current_valuation, 2) }}
                                    </td>
                                    <td class="p-3.5 text-center">
                                        <span class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider {{ $inv->status === 'active' ? 'bg-green-50 text-green-700 border border-green-200' : 'bg-gray-100 text-gray-500 border' }}">
                                            {{ $inv->status }}
                                        </span>
                                    </td>
                                    <td class="p-3.5 text-center print:hidden">
                                        <a href="{{ route('investments.show', $inv->id) }}" class="text-blue-600 hover:text-blue-800 font-bold text-[11px] underline">
                                            Audit File →
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="p-8 text-center text-gray-400 italic">
                                        No asset holding registry entries logged inside the database.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($investments->hasPages())
                    <div class="p-3 border-t bg-gray-50/50">
                        {{ $investments->links() }}
                    </div>
                @endif
            </div>
        </div>

                {{-- RECENT TRANSACTION STREAMS LOGS (RIGHT 1 COLUMN) --}}
        <div class="lg:col-span-1 space-y-4">
            <div>
                <h3 class="font-bold text-gray-700 text-sm">Asset Transaction History</h3>
                <p class="text-xs text-gray-400">Live sequence log of incoming yields or outlays.</p>
            </div>

            <div class="bg-white p-4 rounded-xl border border-gray-100 shadow-sm space-y-4">
                @forelse($recentTransactions as $tx)
                    <div class="text-xs border-b pb-3 last:border-0 last:pb-0 flex flex-col justify-between gap-1">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <span class="font-bold text-gray-900 block truncate max-w-[160px]">{{ $tx->asset_name }}</span>
                                <span class="text-[10px] text-gray-400 font-medium font-mono">By: {{ $tx->officer_name }}</span>
                            </div>
                            <span class="font-mono font-black text-[11px] whitespace-nowrap {{ $tx->transaction_type === 'dividend_return' ? 'text-green-600' : 'text-red-600' }}">
                                {{ $tx->transaction_type === 'dividend_return' ? '+' : '-' }} {{ $currency }} {{ number_format($tx->amount) }}
                            </span>
                        </div>
                        <p class="text-gray-500 line-clamp-2 text-[11px] leading-relaxed mt-0.5">
                            {{ $tx->description }}
                        </p>
                        <div class="flex items-center justify-between text-[10px] text-gray-400 font-mono mt-1">
                            <span>{{ $tx->transaction_code }}</span>
                            <span>{{ \Carbon\Carbon::parse($tx->transaction_date)->format('d M') }}</span>
                        </div>
                    </div>
                @empty
                    <div class="text-center text-gray-400 italic text-xs py-6">
                        No financial movements processed.
                    </div>
                @endforelse
            </div>
        </div>

    </div>

</div>
@endsection
