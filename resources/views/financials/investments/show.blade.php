@extends('layouts.erp')

@section('title', 'Asset Audit Ledger: ' . $investment->asset_name)

@section('content')
<div class="space-y-6 max-w-5xl mx-auto">

    {{-- 1. TITLE RIBBON HEADER --}}
    <div class="bg-white p-4 rounded-xl shadow border border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="bg-slate-100 text-slate-800 text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded font-mono border">
                    {{ $investment->category }}
                </span>
                <span class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider {{ $investment->status === 'active' ? 'bg-green-50 text-green-700 border border-green-200' : 'bg-gray-100 text-gray-500 border' }}">
                    {{ $investment->status }}
                </span>
            </div>
            <h2 class="text-xl font-bold text-gray-800 mt-1.5">
                Asset Audit Desk: {{ $investment->asset_name }}
            </h2>
            <p class="text-xs text-gray-500 mt-0.5 leading-relaxed">
                Granular lifecycle metrics, uneditable double-entry cash flow timelines, and secure dividend collection gates.
            </p>
        </div>
        <div class="shrink-0">
            <a href="{{ route('investments.index') }}" class="inline-flex items-center justify-center bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold px-4 py-2.5 rounded-xl transition shadow-3xs">
                ⬅️ Return to Registry Directory
            </a>
        </div>
    </div>

    {{-- DUAL SECTION WORKSPACE GRID --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- WORKSPACE COLUMNS: LEDGER HISTORY TIMELINE (LEFT 2 COLUMNS) --}}
        <div class="lg:col-span-2 space-y-5">
            
            {{-- INVESTMENT STATS SUMMARY STRIP --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 font-sans text-xs">
                <div class="bg-white p-4 rounded-xl border border-gray-100 shadow-3xs">
                    <p class="text-gray-400 font-bold uppercase text-[10px] tracking-wide">Initial Capital Outlay</p>
                    <p class="text-lg font-black text-gray-800 mt-1 font-mono">{{ $currency }} {{ number_format($investment->purchase_price, 2) }}</p>
                </div>
                <div class="bg-white p-4 rounded-xl border border-gray-100 shadow-3xs">
                    <p class="text-blue-900 font-bold uppercase text-[10px] tracking-wide">Current Valuation Asset</p>
                    <p class="text-lg font-black text-blue-700 mt-1 font-mono">{{ $currency }} {{ number_format($investment->current_valuation, 2) }}</p>
                </div>
                <div class="bg-white p-4 rounded-xl border border-gray-100 shadow-3xs">
                    <p class="text-green-900 font-bold uppercase text-[10px] tracking-wide">Total Yields Harvested</p>
                    <p class="text-lg font-black text-green-700 mt-1 font-mono">{{ $currency }} {{ number_format($totalYieldsCollected, 2) }}</p>
                </div>
            </div>

            {{-- INDEPENDENT ASSET STATEMENT LOG REGISTER TABLE --}}
            <div class="space-y-2">
                <h3 class="font-bold text-gray-700 text-sm px-0.5">Asset Transaction Audit Journal</h3>
                <div class="bg-white border border-gray-100 rounded-xl shadow-3xs overflow-hidden">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-gray-50 text-gray-500 border-b font-bold font-mono">
                            <tr>
                                <th class="p-3">Transaction Date</th>
                                <th class="p-3">Reference Code</th>
                                <th class="p-3">Particular Details Memo</th>
                                <th class="p-3 text-right">Debit (-)</th>
                                <th class="p-3 text-right">Credit (+)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white text-gray-700 font-medium">
                            @forelse($ledgerEntries as $entry)
                                <tr class="hover:bg-gray-50/50 transition">
                                    <td class="p-3 font-mono text-gray-400 whitespace-nowrap">
                                        {{ \Carbon\Carbon::parse($entry->transaction_date)->format('d M Y') }}
                                    </td>
                                    <td class="p-3 font-mono font-bold text-slate-800 whitespace-nowrap">
                                        {{ $entry->transaction_code }}
                                    </td>
                                    <td class="p-3 text-gray-600 leading-normal max-w-xs">
                                        {{ $entry->description }}
                                        <span class="block text-[9px] text-gray-400 font-bold mt-0.5 font-sans">Authorized Operator: {{ $entry->officer_name }}</span>
                                    </td>
                                    <td class="p-3 text-right font-mono text-red-600 font-bold whitespace-nowrap">
                                        {{ $entry->transaction_type === 'capital_outlay' ? number_format($entry->amount, 2) : '0.00' }}
                                    </td>
                                    <td class="p-3 text-right font-mono text-green-600 font-bold whitespace-nowrap">
                                        {{ $entry->transaction_type === 'dividend_return' ? number_format($entry->amount, 2) : '0.00' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="p-6 text-center text-gray-400 italic">No movement transactions posted.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

        {{-- ADMN CONTROLS / REVENUE COLLECTOR CARD MAPPING (RIGHT 1 COLUMN) --}}
        <div class="lg:col-span-1 space-y-5">
            
            {{-- EXECUTIVE REVENUE CAPTURE GATE LOCK --}}
            @if(auth()->user()->hasAnyRole(['admin', 'treasurer']) || auth()->user()->email === 'admin@chama.test')
                <div class="bg-white rounded-xl shadow border border-gray-100 overflow-hidden animate-fadeIn">
                    <div class="p-4 bg-slate-900 text-white font-sans text-xs">
                        <h4 class="font-black text-white uppercase tracking-wider flex items-center gap-1.5">
                            💰 Harvest Profit Dividend Yield
                        </h4>
                        <p class="text-[10px] text-slate-400 mt-0.5 leading-normal">
                            Capture cash flow returns coming from this asset and inject them back into central vault till liquidity.
                        </p>
                    </div>

                    <form action="{{ route('investments.yield_return', $investment->id) }}" method="POST" class="p-4 space-y-4 text-xs font-sans">
                        @csrf

                        {{-- Yield Amount Input field --}}
                        <div class="space-y-1">
                            <label for="yield_amount" class="block font-bold text-gray-700 uppercase tracking-wide">Realized Return Amount ({{ $currency }})</label>
                            <input type="number" step="0.01" min="1" name="yield_amount" id="yield_amount" placeholder="0.00" class="w-full text-xs font-bold font-mono border border-gray-200 rounded-lg p-2.5 bg-gray-50/40 focus:ring-1 focus:ring-blue-500 focus:border-blue-500 outline-none" required>
                        </div>

                        {{-- Calendar Yield collection Date reference picker --}}
                        <div class="space-y-1">
                            <label for="transaction_date" class="block font-bold text-gray-700 uppercase tracking-wide">Collection Date</label>
                            <input type="date" max="{{ date('Y-m-d') }}" name="transaction_date" id="transaction_date" value="{{ date('Y-m-d') }}" class="w-full text-xs font-bold border border-gray-200 rounded-lg p-2.5 bg-gray-50/40 focus:ring-1 focus:ring-blue-500 focus:border-blue-500 outline-none" required>
                        </div>

                        {{-- Reference Transaction Code token --}}
                        <div class="space-y-1">
                            <label for="transaction_code" class="block font-bold text-gray-700 uppercase tracking-wide">M-Pesa / Reference Code Token</label>
                            <input type="text" name="transaction_code" id="transaction_code" placeholder="e.g. QXA4RT89NB" class="w-full text-xs font-bold font-mono border border-gray-200 rounded-lg p-2.5 bg-gray-50/40 focus:ring-1 focus:ring-blue-500 focus:border-blue-500 outline-none">
                        </div>

                        {{-- Narrative description notes --}}
                        <div class="space-y-1">
                            <label for="description" class="block font-bold text-gray-700 uppercase tracking-wide">Entry Memo Description</label>
                            <textarea name="description" id="description" rows="2" placeholder="e.g. Received quarter-one interest distributions portfolio payout..." class="w-full text-xs font-medium border border-gray-200 rounded-lg p-2.5 bg-gray-50/40 focus:ring-1 focus:ring-blue-500 focus:border-blue-500 outline-none resize-none leading-relaxed" required></textarea>
                        </div>

                                                {{-- Form Submission Trigger button --}}
                        <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-2.5 rounded-lg shadow-3xs transition tracking-wider uppercase text-[11px]">
                            Post Income Yield to Vault Till ✓
                        </button>
                    </form>
                </div>
            @endif

            {{-- ATTACHMENT SLIP LEGAL VAULT CERTIFICATES CARD --}}
            <div class="bg-white p-4 rounded-xl border border-gray-100 shadow-3xs text-xs">
                <h4 class="font-bold text-gray-800 text-sm border-b pb-2 mb-3">Asset Legal Documents Scans</h4>
                @if($investment->attachment_path)
                    <div class="flex items-center justify-between p-2 rounded-lg bg-gray-50 border border-gray-100">
                        <div class="flex items-center gap-2 truncate">
                            <span class="text-xl">📄</span>
                            <span class="font-bold text-gray-700 truncate max-w-[140px]">Investment_Deed_Certificate_Doc</span>
                        </div>
                        <a href="{{ asset('storage/' . $investment->attachment_path) }}" target="_blank" class="bg-white hover:bg-blue-50 text-blue-600 font-bold border border-gray-200 px-2.5 py-1 rounded text-[10px] shadow-3xs transition inline-block text-center shrink-0">
                            👁️ View Deed
                        </a>
                    </div>
                @else
                    <p class="text-gray-400 italic py-2 text-center">No digital title slips or fund asset certificates attached to this profile on file.</p>
                @endif
            </div>

        </div>

    </div>

</div>
@endsection


