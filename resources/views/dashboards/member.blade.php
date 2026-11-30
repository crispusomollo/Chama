@extends('layouts.erp')

@section('title', 'My Member Portal')

@section('content')
<div class="space-y-6 Susan_Animate duration-300">

    {{-- 1. HEADER HERO PANEL --}}
    <div class="bg-white p-5 rounded-xl shadow-xs border border-gray-100 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="text-[10px] bg-indigo-50 border border-indigo-200 text-indigo-700 font-bold px-2 py-0.5 rounded-md uppercase tracking-wider font-mono">Passbook Active</span>
                <span class="text-xs text-gray-400 font-mono">{{ $user->email }}</span>
            </div>
            <h2 class="text-xl font-bold text-slate-800 mt-1">Hello, {{ $user->name }}</h2>
            <p class="text-xs text-gray-500 mt-0.5">Access self-service credit facilities, print historical statements, and track your capital allocations.</p>
        </div>
        
        {{-- INTERACTIVE SERVICE DESK LINKS --}}
        <div class="flex flex-wrap gap-2 print:hidden">
            <a href="{{ route('portal.loans.apply') }}" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs px-3.5 py-2.5 rounded-xl transition shadow-3xs uppercase tracking-wider">📥 Apply for Loan</a>
            <a href="{{ route('portal.welfare.apply') }}" class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs px-3.5 py-2.5 rounded-xl transition shadow-3xs uppercase tracking-wider">🏥 Request Welfare</a>
            <a href="{{ route('portal.passbook.download') }}" class="bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs px-3.5 py-2.5 rounded-xl transition shadow-3xs uppercase tracking-wider">🖨️ Passbook PDF</a>
        </div>
    </div>

    @if(!$borrower)
        <div class="p-4 bg-amber-50 border border-amber-200 text-amber-800 text-xs rounded-xl font-medium leading-relaxed">
            ⚠️ <strong>Configuration Missing:</strong> Your user profile is not linked to the Member Registry yet. Please contact the Secretariat to link your account.
        </div>
    @else
        {{-- 2. DYNAMIC BROADCAST METRICS GRID --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 font-sans font-bold text-gray-800">
            
            <!-- CREDIT RATING METER BOX -->
            <div class="bg-white p-5 rounded-xl shadow-3xs border border-gray-100 flex flex-col justify-between">
                <span class="text-[10px] uppercase text-gray-400 tracking-wider">My System Credit Rating</span>
                <div class="mt-2 flex items-center justify-between">
                    <div>
                        <h2 class="text-2xl font-black text-indigo-600 font-mono">{{ $creditScoreRating }}/100</h2>
                        <p class="text-[9px] font-medium text-gray-400 mt-0.5">Status: {{ $creditScoreRating >= 70 ? 'Excellent Standing' : 'Review Standing' }}</p>
                    </div>
                    <span class="text-2xl">⚡</span>
                </div>
            </div>

            <!-- MAXIMUM EXPANSION BORROWING LIMIT POOL -->
            <div class="bg-white p-5 rounded-xl shadow-3xs border border-gray-100 flex flex-col justify-between">
                <span class="text-[10px] uppercase text-gray-400 tracking-wider">Max Borrowing Threshold Limit</span>
                <div class="mt-2">
                    <h2 class="text-2xl font-black text-slate-800 font-mono">{{ $currency }} {{ number_format($maxBorrowingLimit, 2) }}</h2>
                    <p class="text-[9px] font-medium text-green-600 mt-0.5">&check; Capped via your dynamic 3x shares multiplier allowance.</p>
                </div>
            </div>

            <!-- OUTSTANDING BALANCE TARGET -->
            <div class="bg-white p-5 rounded-xl shadow-3xs border border-gray-100 flex flex-col justify-between">
                <span class="text-[10px] uppercase text-gray-400 tracking-wider">Active Loan Balance</span>
                <div class="mt-2">
                    <h2 class="text-2xl font-black text-red-600 font-mono">{{ $currency }} {{ number_format($myActiveLoans->sum('balance'), 2) }}</h2>
                    <p class="text-[9px] font-medium text-gray-400 mt-0.5">&check; Cumulative debt over {{ $myActiveLoans->count() }} active credit line items.</p>
                </div>
            </div>

        </div>

        {{-- 3. SPLIT SAVINGS ALLOCATION METER WIDGET --}}
        <div class="bg-white p-5 rounded-xl shadow-3xs border border-gray-100 space-y-3">
            <div class="flex justify-between items-center text-xs">
                <div>
                    <h3 class="font-bold text-gray-800">My Lifetime Portfolio Split</h3>
                    <p class="text-[11px] text-gray-400 font-medium">Gross Deposits Tracked: {{ $currency }} {{ number_format($totalContributionsSum, 2) }}</p>
                </div>
                <div class="text-right font-mono text-[11px] text-slate-500">
                    <span>Shares: <strong>{{ $currency }} {{ number_format($totalSharesVolume, 2) }}</strong></span> | 
                    <span>Welfare: <strong>{{ $currency }} {{ number_format($totalWelfareVolume, 2) }}</strong></span>
                </div>
            </div>
            
            {{-- MULTI-COLORED PROGRESS ACCUMULATION TRACK BAR --}}
            @php 
                $sharesPercent = $totalContributionsSum > 0 ? ($totalSharesVolume / $totalContributionsSum) * 100 : 75;
                $welfarePercent = $totalContributionsSum > 0 ? ($totalWelfareVolume / $totalContributionsSum) * 100 : 25;
            @endphp
            <div class="w-full h-3 bg-gray-100 rounded-full flex overflow-hidden border border-gray-200/50">
                <div style="width: {{ $sharesPercent }}%" class="bg-green-500 h-full" title="Shares Core Pool"></div>
                <div style="width: {{ $welfarePercent }}%" class="bg-blue-500 h-full" title="Welfare Pool Fund"></div>
            </div>
        </div>

        {{-- 4. LIVE SUB-PANELS CONTENT STRUCTURE --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            
            <!-- LEFT COLUMN: RECENT LEDGER TRANSACTIONS -->
            <div class="bg-white p-5 rounded-xl shadow-3xs border border-gray-100 space-y-4">
                <h3 class="text-sm font-bold text-slate-700 border-b border-gray-50 pb-2">My Recent Cleared Contributions</h3>
                <div class="space-y-2">
                    @forelse($myContributions as $contrib)
                        <div class="p-3 bg-slate-50/60 border border-slate-100 rounded-xl flex items-center justify-between text-xs font-semibold">
                            <div>
                                <span class="bg-slate-200 text-slate-700 px-1.5 py-0.5 rounded font-mono text-[9px] font-black uppercase">{{ $contrib->period }}</span>
                                <span class="text-gray-500 ml-2 font-medium">Type: {{ ucfirst($contrib->type ?? 'Monthly Run') }}</span>
                            </div>
                            <span class="font-mono text-green-700 font-black">+ {{ number_format($contrib->amount, 2) }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-gray-400 italic text-center py-8">No logged deposits discovered.</p>
                    @endforelse
                </div>
            </div>

            <!-- RIGHT COLUMN: AMORTIZATION LOAN ESTIMATOR CALCULATOR -->
            <div class="bg-white p-5 rounded-xl shadow-3xs border border-gray-100 space-y-4">
                <h3 class="text-sm font-bold text-slate-700 border-b border-gray-50 pb-2">Repayment Estimator Tool</h3>
                <div class="space-y-3 text-xs font-semibold text-gray-700">
                    <div>
                        <label class="block mb-1 text-gray-500 text-[11px]">Simulated Principal Amount</label>
                        <input type="number" id="calc_amount" oninput="runAmortizationEstimate()" class="w-full p-2 border rounded-lg font-mono text-sm" placeholder="Enter amount..." value="10000">
                    </div>
                    <div class="grid grid-cols-2 gap-4 text-[11px] font-mono bg-slate-50 p-3 rounded-xl border border-slate-100 mt-2 text-slate-600">
                        <div>
                            <span class="text-[9px] text-gray-400 block font-sans font-bold uppercase">Estimated Monthly Installment:</span>
                            <span class="text-indigo-600 font-bold text-sm" id="est_installment">{{ $currency }} 900.00</span>
                        </div>
                        <div>
                            <span class="text-[9px] text-gray-400 block font-sans font-bold uppercase">Total Interest Cost (8% Fixed):</span>
                            <span class="text-slate-800 font-bold text-sm" id="est_interest">{{ $currency }} 800.00</span>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    @endif

</div>

{{-- CALCULATOR ESTIMATION RUNNER SCRIPT --}}
<script>
function runAmortizationEstimate() {
    const amt = parseFloat(document.getElementById('calc_amount').value) || 0;
    const interest = roundToTwo(amt * 0.08);
    const total = amt + interest;
    const monthly = roundToTwo(total / 12);
    
    document.getElementById('est_interest').innerText = "{{ $currency }} " + interest.toFixed(2);
    document.getElementById('est_installment').innerText = "{{ $currency }} " + monthly.toFixed(2);
}
function roundToTwo(num) { return +(Math.round(num + "e+2")  + "e-2"); }
window.onload = function() { runAmortizationEstimate(); };
</script>
@endsection
