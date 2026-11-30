@extends('layouts.erp')

@section('title', 'Command Operations Desk')

@section('content')
<div class="space-y-6">

    {{-- 1. UNIFORM ERP Hub INTRO RIBBON HEADER BANNER (AT THE VERY TOP) --}}
    <div class="bg-white p-4 rounded-xl shadow border border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-gray-800">Chama Command Operations Desk</h2>
            <p class="text-xs text-gray-500 mt-0.5">Real-time operational task queues, immediate action items tracking, and daily cash pulse flows.</p>
        </div>
        <div class="text-xs font-bold text-gray-400 font-mono bg-gray-50 border border-gray-100 p-2 rounded-lg text-right">
            Active Registry: {{ number_format(\App\Models\Borrower::count()) }} Members
        </div>
    </div>

    {{-- 2. NEW CENTRAL WORKSPACE SHORTCUTS GRIDS MATRIX --}}
    <div class="space-y-2 print:hidden">
        <h3 class="text-xs font-bold text-gray-400 uppercase tracking-wider px-1">Chama Hub Module Shortcuts</h3>
        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-3 font-sans text-center font-bold text-[11px] text-gray-800">
            <a href="{{ route('borrowers.master_register') }}" class="p-3 bg-white rounded-xl shadow-xs border border-gray-100 hover:bg-gray-50/80 transition flex flex-col items-center justify-center gap-1.5">
                <span class="text-lg">👥</span> <span class="truncate w-full">Members Register</span>
            </a>
            <a href="{{ route('borrowers.rankings') }}" class="p-3 bg-white rounded-xl shadow-xs border border-gray-100 hover:bg-gray-50/80 transition flex flex-col items-center justify-center gap-1.5">
                <span class="text-lg">📊</span> <span class="truncate w-full">Credit Ratings</span>
            </a>
            <a href="{{ route('welfare.index') }}" class="p-3 bg-white rounded-xl shadow-xs border border-gray-100 hover:bg-gray-50/80 transition flex flex-col items-center justify-center gap-1.5">
                <span class="text-lg">💼</span> <span class="truncate w-full">Welfare Claims</span>
            </a>
            <a href="{{ route('contributions.schedules') }}" class="p-3 bg-white rounded-xl shadow-xs border border-gray-100 hover:bg-gray-50/80 transition flex flex-col items-center justify-center gap-1.5">
                <span class="text-lg">📋</span> <span class="truncate w-full">Compliance Center</span>
            </a>
            <a href="{{ route('contributions.ledger') }}" class="p-3 bg-white rounded-xl shadow-xs border border-gray-100 hover:bg-gray-50/80 transition flex flex-col items-center justify-center gap-1.5">
                <span class="text-lg">📖</span> <span class="truncate w-full">Contrib. Ledger</span>
            </a>
            <a href="{{ route('contributions.arrears') }}" class="p-3 bg-white rounded-xl shadow-xs border border-gray-100 hover:bg-gray-50/80 transition flex flex-col items-center justify-center gap-1.5">
                <span class="text-lg">🪙</span> <span class="truncate w-full">Contrib. Arrears</span>
            </a>
            <a href="{{ route('loans.arrears') }}" class="p-3 bg-red-50 text-red-900 rounded-xl shadow-xs border border-red-200 hover:bg-red-100/60 transition flex flex-col items-center justify-center gap-1.5">
                <span class="text-lg">🚨</span> <span class="truncate w-full font-black">Loans Arrears</span>
            </a>
            <a href="{{ route('loans.repayments') }}" class="p-3 bg-white rounded-xl shadow-xs border border-gray-100 hover:bg-gray-50/80 transition flex flex-col items-center justify-center gap-1.5">
                <span class="text-lg">💸</span> <span class="truncate w-full">Loan Repayments</span>
            </a>
        </div>
    </div>

    {{-- 3. DUAL COLUMN SUB-DESK WORKSPACE GRID --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- TASK BOX (LEFT 2 COLUMNS) -->
        <div class="lg:col-span-2 space-y-4 bg-white p-5 rounded-xl shadow border border-gray-100">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs font-bold font-sans">
                <!-- Loan Applications Card -->
                <a href="/loans" class="p-4 rounded-xl border {{ $hasUrgentPendingLoans ? 'border-amber-300 bg-amber-50/20 ring-1 ring-amber-200' : 'border-gray-100 bg-gray-50/50' }} hover:bg-yellow-50/30 hover:border-yellow-200 transition group flex items-center justify-between">
                    <div>
                        <div class="flex items-center gap-1.5">
                            <p class="text-gray-400 text-[10px] uppercase tracking-wider">Loan Applications</p>
                            @if($hasUrgentPendingLoans)
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-ping"></span>
                            @endif
                        </div>
                        <p class="text-lg font-black text-gray-800 group-hover:text-yellow-600 mt-0.5">{{ $loanApplicationsCount }} Pending</p>
                    </div>
                    <span class="text-xl">📝</span>
                </a>

                <!-- Disbursement Queue -->
                <a href="/loans" class="p-4 rounded-xl border border-gray-100 bg-gray-50/50 hover:bg-blue-50/30 hover:border-blue-200 transition group flex items-center justify-between">
                    <div>
                        <p class="text-gray-400 text-[10px] uppercase tracking-wider">Disbursement Queue</p>
                        <p class="text-lg font-black text-gray-800 group-hover:text-blue-600 mt-0.5">{{ $loanReviewCount }} Approved</p>
                    </div>
                    <span class="text-xl">💸</span>
                </a>

                <!-- Welfare Claims Card -->
                <a href="/financials/welfare-claims" class="p-4 rounded-xl border {{ $hasUrgentWelfareClaims ? 'border-red-300 bg-red-50/20 ring-1 ring-red-200' : 'border-gray-100 bg-gray-50/50' }} hover:bg-indigo-50/30 hover:border-indigo-200 transition group flex items-center justify-between">
                    <div>
                        <div class="flex items-center gap-1.5">
                            <p class="text-gray-400 text-[10px] uppercase tracking-wider">Welfare Claims</p>
                            @if($hasUrgentWelfareClaims)
                                <span class="w-1.5 h-1.5 rounded-full bg-red-500 animate-ping"></span>
                            @endif
                        </div>
                        <p class="text-lg font-black text-gray-800 group-hover:text-indigo-600 mt-0.5">{{ $pendingWelfareClaims }} Claims</p>
                    </div>
                    <span class="text-xl">❤️</span>
                </a>
            </div>
        </div>

        <!-- RISK WARNING BOX (RIGHT 1 COLUMN) -->
        <div class="lg:col-span-1 bg-white p-5 rounded-xl shadow border {{ $overdueLoansRiskCount > 0 ? 'border-red-200 bg-red-50/5' : 'border-gray-100' }} flex flex-col justify-between">
            <div>
                <h3 class="font-bold text-red-800 text-sm border-b pb-2">Portfolio Arrears Warnings</h3>
                <p class="text-[11px] text-gray-400 mt-1 leading-relaxed">Active lending accounts currently failing scheduled repayment milestones.</p>
                <div class="mt-4 space-y-1.5 text-xs font-semibold text-gray-700">
                    <p class="flex justify-between"><span>Defaulters Count:</span> <span class="font-black text-red-700">{{ $overdueLoansRiskCount }} Accounts</span></p>
                    <p class="flex justify-between"><span>Total Locked Capital:</span> <span class="font-black text-red-600">{{ $currency }} {{ number_format($overdueLoansRiskAmount, 2) }}</span></p>
                </div>
            </div>
            <div class="pt-4 border-t border-gray-100 mt-4 print:hidden">
                <a href="/loans/arrears" class="w-full bg-red-600 hover:bg-red-700 text-white font-bold text-[11px] p-2 rounded-lg transition inline-block text-center uppercase tracking-wider shadow-sm">Open Arrears Vetting Desk →</a>
            </div>
        </div>
    </div>

    {{-- 4. FINANCIAL HEALTH & POLICY COMPLIANCE WIDGET RUN --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- CARD A: CURRENT YEAR VOLUME SUMMARY (FIXED WATERMARK ALIGNMENT) -->
<div class="p-5 rounded-xl shadow border border-slate-800 text-white flex flex-col justify-between relative overflow-hidden" 
     style="background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 100%); background-color: #111827; min-height: 160px; position: relative;">
    
    {{-- Enforced absolute positioning to the bottom right corner via pure inline CSS parameters --}}
    <div class="font-black text-7xl select-none font-mono pointer-events-none z-0" 
         style="position: absolute; right: 15px; bottom: 5px; color: rgba(255, 255, 255, 0.035);">
        {{ $widgetData->current_year }}
    </div>

    <div class="relative z-10 flex flex-col justify-between h-full" style="width: 100%;">
        <div>
            <div class="flex items-center justify-between">
                <span class="text-[10px] uppercase tracking-widest text-indigo-200 font-bold">System Liquidity Pool</span>
                <span class="bg-indigo-500/20 text-indigo-300 text-[10px] px-2 py-0.5 rounded-md font-mono font-bold">Live Summary</span>
            </div>
            <h3 class="text-2xl font-black mt-2 font-mono text-yellow-300">{{ $currency }} {{ number_format($widgetData->gross_volume, 2) }}</h3>
            <p class="text-[10px] text-slate-400 mt-1">Total aggregated collections processed for calendar year {{ $widgetData->current_year }}.</p>
        </div>
        
        <div class="grid grid-cols-2 gap-2 mt-4 pt-3 border-t border-white/10 text-xs">
            <div>
                <span class="block text-white/50 text-[10px]">Shares Capital:</span>
                <span class="font-bold font-mono text-green-400">{{ $currency }} {{ number_format($widgetData->shares_volume, 2) }}</span>
            </div>
            <div>
                <span class="block text-white/50 text-[10px]">Insurance Pool:</span>
                <span class="font-bold font-mono text-cyan-400">{{ $currency }} {{ number_format($widgetData->insurance_volume, 2) }}</span>
            </div>
        </div>
    </div>
</div>



        <!-- CARD B: OPERATIONAL METRICS -->
        <div class="bg-white p-5 rounded-xl shadow border border-gray-100 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between">
                    <span class="text-[10px] uppercase tracking-widest text-gray-400 font-bold">Operational Audit Metrics</span>
                    <span class="bg-emerald-100 text-emerald-800 text-[10px] px-2 py-0.5 rounded-md font-bold">Active Registry</span>
                </div>
                <div class="flex items-baseline gap-1.5 mt-2">
                    <span class="text-2xl font-black text-gray-800 font-mono">{{ $widgetData->member_pool_count }}</span>
                    <span class="text-xs text-gray-400 font-medium">Registered Participants</span>
                </div>
                <div class="mt-3 space-y-1.5 text-xs">
                    <div class="flex justify-between text-gray-500 border-b border-gray-50 pb-1">
                        <span>Per Member Target:</span>
                        <span class="font-bold text-gray-800 font-mono">{{ $currency }} {{ number_format($widgetData->expected_monthly, 2) }}/Mo</span>
                    </div>
                    <div class="flex justify-between text-gray-500">
                        <span>Global Expected Base:</span>
                        <span class="font-bold text-indigo-600 font-mono">{{ $currency }} {{ number_format($widgetData->expected_monthly * $widgetData->member_pool_count, 2) }}/Mo</span>
                    </div>
                </div>
            </div>
            <div class="mt-4">
                <div class="w-full bg-gray-100 rounded-full h-1">
                    <div class="bg-indigo-600 h-1 rounded-full" style="width: 100%"></div>
                </div>
            </div>
        </div>

                <!-- CARD C: POLICY GOVERNANCE (DETAILED & DYNAMIC) -->
        <div class="bg-white p-5 rounded-xl shadow border border-gray-100 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between">
                    <span class="text-[10px] uppercase tracking-widest text-gray-400 font-bold">Policy Governance Mapping</span>
                    <span class="bg-amber-100 text-amber-800 text-[10px] px-2 py-0.5 rounded-md font-bold font-mono">Active Rule</span>
                </div>
                <h4 class="text-xs font-black text-slate-800 mt-2.5 uppercase tracking-wide leading-tight">
                    {{ $widgetData->policy_title }}
                </h4>
                <p class="text-[10px] text-gray-400 mt-1">Active policing ledger collection parameters.</p>
                
                <div class="mt-4 flex flex-col gap-1.5">
                    <div class="inline-flex items-center gap-1.5 p-1.5 rounded-lg border {{ $widgetData->has_split ? 'bg-green-50 border-green-200 text-green-800' : 'bg-amber-50 border-amber-200 text-amber-800' }} text-[10px] font-bold">
                        <span class="relative flex h-1.5 w-1.5">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full {{ $widgetData->has_split ? 'bg-green-400' : 'bg-amber-400' }} opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-1.5 w-1.5 {{ $widgetData->has_split ? 'bg-green-500' : 'bg-amber-500' }}"></span>
                        </span>
                        <span>{{ $widgetData->has_split ? 'Insurance Split Allocation Rules Active' : 'Flat Accumulation Mode' }}</span>
                    </div>

                    {{-- Dynamic Allocation Breakdown Breakdown Details --}}
                    <div class="grid grid-cols-2 gap-2 mt-1 text-[11px] font-semibold text-slate-600 bg-slate-50 p-2 rounded-lg border border-slate-100 font-mono">
                        <div>
                            <span class="text-[9px] text-gray-400 block font-sans uppercase font-bold">Shares Baseline:</span>
                            <span class="text-green-700 font-bold">{{ $currency }} {{ number_format($widgetData->shares_allotment, 2) }}</span>
                        </div>
                        <div>
                            <span class="text-[9px] text-gray-400 block font-sans uppercase font-bold">Insurance Base:</span>
                            <span class="text-blue-700 font-bold">{{ $currency }} {{ number_format($widgetData->insurance_allotment, 2) }}</span>
                        </div>
                    </div>
                </div>
            </div>
            
        </div>

    </div>

    {{-- 5. CURRENT ACTIVE MONTH FLUID CASH OPERATION METRICS --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white p-5 rounded-xl shadow border border-gray-100 lg:col-span-2">
            <h3 class="font-bold text-gray-800 text-sm mb-3">Daily Operations Collections Pulse</h3>
            <div class="relative h-52"><canvas id="dashboardPulseChart"></canvas></div>
        </div>
        <div class="bg-white p-5 rounded-xl shadow border border-gray-100 lg:col-span-1 flex flex-col justify-between">
            <div>
                <h3 class="font-bold text-gray-700 text-sm border-b pb-2">Active Month Liquidity Influx</h3>
                <p class="text-[11px] text-gray-400 mt-1">Total operational cash flows cleared since the start of this calendar month.</p>
                <div class="mt-4 space-y-3 text-xs font-semibold">
                    <div class="p-3 rounded-lg bg-green-50/50 border border-green-100">
                        <span class="text-gray-400 text-[10px] block uppercase font-bold tracking-wide">Monthly Savings Contributions</span>
                        <span class="text-sm font-black text-green-700">{{ $currency }} {{ number_format($thisMonthContributions, 2) }}</span>
                    </div>
                    <div class="p-3 rounded-lg bg-emerald-50/50 border border-emerald-100">
                        <span class="text-gray-400 text-[10px] block uppercase font-bold tracking-wide">Monthly Loan Repayments Recovery</span>
                        <span class="text-sm font-black text-emerald-700">{{ $currency }} {{ number_format($thisMonthRepayments, 2) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- 6. REAL-TIME ACTIVITY FEED STREAM LOGS --}}
    <div class="space-y-3">
        <div class="px-1">
            <h3 class="font-bold text-gray-700 text-sm">Real-Time Activity Feed Logs</h3>
            <p class="text-xs text-gray-400">Live, immutable event sequence log of the last 5 operations done inside your ERP system dashboard.</p>
        </div>
        <x-chama-table :headers="['Log Timestamp', 'Event Action Trigger', 'Responsible Officer', 'Immutable Operational Audit Entry Memo']">
            @forelse($latestSystemLogs as $log)
                <tr class="hover:bg-gray-50/50 transition text-xs font-medium text-gray-700">
                    <td class="p-3.5 text-gray-400 font-mono tracking-tight whitespace-nowrap">
                        {{ $log->created_at ? $log->created_at->diffForHumans() : now()->format('H:i') }}
                    </td>
                    <td class="p-3.5">
                        <span class="bg-gray-50 text-gray-700 border px-2 py-0.5 rounded font-black text-[9px] uppercase tracking-wider font-mono">
                            {{ str_replace('_', ' ', $log->action) }}
                        </span>
                    </td>
                    <td class="p-3.5 font-bold text-gray-900">
                        {{ $log->admin_name ?? 'System Task Routine' }}
                    </td>
                    <td class="p-3.5 text-gray-600 leading-relaxed max-w-lg">
                        {{ str_replace('KES', $currency, $log->description) }}
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="p-6 text-center text-gray-400 italic">No operational logs recorded inside the system tracking sequence today.</td></tr>
            @endforelse
        </x-chama-table>
    </div>

</div>

{{-- FLUID CLIENT GRAPH SCRIPTS --}}
<script>
document.addEventListener("DOMContentLoaded", function () {
    const ctx = document.getElementById('dashboardPulseChart');
    const accentThemeHex = '{{ $chartThemeAccent }}';
    
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: @json($chartLabels),
            datasets: [{
                label: 'Collections ({{ $currency }})',
                data: @json($chartData),
                borderWidth: 3,
                borderColor: accentThemeHex,
                backgroundColor: accentThemeHex + '10',
                tension: 0.3,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: { y: { beginAtZero: true } }
        }
    });
});
</script>
@endsection
