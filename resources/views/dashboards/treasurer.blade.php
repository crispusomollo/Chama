@extends('layouts.erp')

@section('title', 'Treasurer Management Desk')

@section('content')
<div class="space-y-6 animate-fadeIn">

    {{-- 1. HEADER BRANDING HUB --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-5 rounded-xl shadow border border-gray-100">
        <div>
            <div class="flex items-center gap-2">
                <span class="text-xs bg-emerald-50 text-emerald-700 font-bold px-2.5 py-0.5 rounded-full border border-emerald-200">Financial Clearance</span>
                <span class="text-xs text-gray-400 font-mono">ID: TREASURY-DESK-01</span>
            </div>
            <h2 class="text-xl font-bold text-gray-800 mt-1">Treasurer Operations Workspace</h2>
            <p class="text-xs text-gray-500 mt-0.5">Approve cash outlays, disburse loans, track daily member collections, and log group operational expenses.</p>
        </div>
        <span class="text-2xl font-mono bg-slate-900 border border-slate-800 p-2 rounded-xl text-white font-black tracking-wider shadow-sm">TREASURER</span>
    </div>

    {{-- 2. HIGH-DENSITY METRICS CARDS GRID --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 font-sans font-bold text-gray-800">
        
        <!-- CARD A: OUTLAY QUEUE VOLUME -->
        <div class="bg-white p-5 rounded-xl shadow border border-gray-100 flex flex-col justify-between min-h-[100px]">
            <span class="text-[10px] uppercase text-gray-400 tracking-wider">Awaiting Disbursement Outlay</span>
            <div class="mt-1">
                <h2 class="text-2xl font-black text-amber-600 font-mono">{{ $currency }} {{ number_format($totalCapitalToDisburse, 2) }}</h2>
                <p class="text-[9px] text-amber-500 font-medium mt-0.5">&check; {{ $disbursementQueue->count() }} approved loan requests waiting for liquidity release.</p>
            </div>
        </div>

        <!-- CARD B: RECENT LOAN RECOVERIES FLOW -->
        <div class="bg-white p-5 rounded-xl shadow border border-gray-100 flex flex-col justify-between min-h-[100px]">
            <span class="text-[10px] uppercase text-gray-400 tracking-wider">Recent Repayments Recovered</span>
            <div class="mt-1">
                <h2 class="text-2xl font-black text-emerald-600 font-mono">{{ $currency }} {{ number_format($recentRepayments->sum('amount'), 2) }}</h2>
                <p class="text-[9px] text-gray-400 font-medium mt-0.5">&check; Total volume collected from the last 5 transaction lines.</p>
            </div>
        </div>

        <!-- CARD C: QUICK-ACCESS CAPITAL STATS -->
        <div class="bg-white p-5 rounded-xl shadow border border-gray-100 flex flex-col justify-between min-h-[100px]">
            <span class="text-[10px] uppercase text-gray-400 tracking-wider">Cash Book Activity Status</span>
            <div class="mt-1 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-black text-indigo-600">Active Pipeline</h2>
                    <p class="text-[9px] text-gray-400 font-medium mt-0.5">&check; System ledger reconciliations operating normally.</p>
                </div>
                <span class="text-3xl">💰</span>
            </div>
        </div>

    </div>

    {{-- 3. INTERACTIVE QUEUES WORKSPACE GRID --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- LEFT PANELS (GRID SPAN 2): ACTIONABLE LOANS PAYOUTS LIST -->
        <div class="lg:col-span-2 bg-white p-5 rounded-xl shadow border border-gray-100 space-y-4">
            <div class="border-b border-gray-50 pb-2 flex justify-between items-center">
                <h3 class="text-sm font-bold text-gray-700">Action Required: Approved Loans Cash Release</h3>
                <span class="text-[10px] bg-red-50 text-red-700 font-bold px-2 py-0.5 rounded-md">Urgent Outflows Queue</span>
            </div>
            
            <div class="space-y-2 max-h-[350px] overflow-y-auto pr-1">
                @forelse($disbursementQueue as $loan)
                    <div class="p-3 bg-slate-50 border border-slate-100 rounded-xl flex items-center justify-between text-xs font-semibold hover:bg-slate-100/50 transition">
                        <div>
                            <p class="text-gray-900 font-bold">Principal Amount: <span class="font-mono text-indigo-600 font-black">{{ $currency }} {{ number_format($loan->amount, 2) }}</span></p>
                            <p class="text-gray-400 text-[10px] mt-0.5">Borrower Code Reference ID: #{{ $loan->borrower_id }} | Verification Cleared</p>
                        </div>
                        <a href="/loans/list" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[10px] px-3 py-1.5 rounded-lg transition uppercase tracking-wider shadow-xs">
                            Execute Disbursement
                        </a>
                    </div>
                @empty
                    <div class="text-center py-12 text-gray-400 font-medium text-xs italic">
                        <span>🎉</span> <p class="mt-1">All approved loan tracks have been cleanly paid out from the pool.</p>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- RIGHT PANEL (GRID SPAN 1): RECENT REPAYMENTS LIVE INFLOW TRAIL -->
        <div class="lg:col-span-1 bg-white p-5 rounded-xl shadow border border-gray-100 space-y-4">
            <h3 class="text-sm font-bold text-gray-700 border-b border-gray-50 pb-2">Recent Cash Recovery Feeds</h3>
            <div class="space-y-2 max-h-[350px] overflow-y-auto pr-1">
                @forelse($recentRepayments as $repayment)
                    <div class="p-3 bg-gray-50/50 border border-gray-100 rounded-xl flex items-center justify-between text-xs font-semibold">
                        <div>
                            <span class="text-gray-700 font-bold block">Payment Cleared</span>
                            <span class="text-gray-400 text-[9px] font-mono block mt-0.5">{{ $repayment->payment_date }}</span>
                        </div>
                        <span class="font-mono text-emerald-600 font-black">+ {{ number_format($repayment->amount, 2) }}</span>
                    </div>
                @empty
                    <p class="text-xs text-gray-400 italic text-center py-10 font-medium">No fresh loan repayment collections recorded today.</p>
                @endforelse
            </div>
        </div>

    </div>
</div>
@endsection