@extends('layouts.erp')

@section('title', 'Financial Analytics & Reports')

@section('content')
<div class="space-y-6">

        {{-- ==========================================================================
         1. UNIFORM CHAMA CONTROL HUB NAVIGATION HEADER BANNER 
         ========================================================================== --}}
    <div class="bg-white p-4 rounded-xl shadow border border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-gray-800">Chama Financial Analytics Desk</h2>
            <p class="text-xs text-gray-500 mt-0.5">Strategic 12-month lookback dashboard monitoring capital fund lifecycles, liquidity allocations, and credit risk.</p>
        </div>
        <div class="flex items-center gap-2 print:hidden">
            <a href="{{ route('reports.export.excel', request()->query()) }}" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs px-4 py-2.5 rounded-xl shadow-sm transition flex items-center gap-1.5 text-center font-sans">
                📥 Export Excel (.CSV)
            </a>
            <a href="{{ route('reports.export.pdf', request()->query()) }}" class="bg-red-600 hover:bg-red-700 text-white font-bold text-xs px-4 py-2.5 rounded-xl shadow-sm transition flex items-center gap-1.5 text-center font-sans">
                🖨️ Export PDF (.PDF)
            </a>
        </div>
    </div>

    {{-- ==========================================================================
         🔥 NEW INTERACTIVE MEMBER FILTER BAR (FOR DASHBOARD & EXPORTS)
         ========================================================================== --}}
    <div class="bg-gray-50 p-3 rounded-xl border border-gray-200 print:hidden">
        <form action="{{ route('reports.index') }}" method="GET" class="flex flex-col sm:flex-row items-end sm:items-center justify-between gap-3 text-xs">
            <div class="w-full sm:w-72">
                <label for="borrower_id" class="block font-bold text-gray-600 mb-1">Filter Analytics by Member:</label>
                <select name="borrower_id" id="borrower_id" onchange="this.form.submit()" 
                        class="w-full bg-white border border-gray-300 rounded-xl px-3 py-2 text-gray-800 focus:outline-none focus:ring-2 focus:ring-indigo-500 font-medium">
                    <option value="">📊 -- Display All Chama Group Records --</option>
                    @foreach(\App\Models\Borrower::orderBy('full_name')->get() as $member)
                        <option value="{{ $member->id }}" {{ request('borrower_id') == $member->id ? 'selected' : '' }}>
                            👤 {{ $member->full_name }}
                        </option>
                    @endforeach
                </select>
            </div>
            @if(request('borrower_id'))
                <a href="{{ route('reports.index') }}" class="text-indigo-600 hover:text-indigo-800 font-bold underline transition self-center">
                    Clear Filter
                </a>
            @endif
        </form>
    </div>

    {{-- ==========================================================================
         2. ADVANCED SYSTEM METRICS INDICATORS OVERVIEW CARD ROW
         ========================================================================== --}}
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4"> {{-- Changed from md:grid-cols-3 to md:grid-cols-4 --}}
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Gross Combined Capital Savings</p>
            <p class="text-base font-black text-slate-800 mt-1">{{ $currency }} {{ number_format($totalSharesSavings + $totalInsurancePool, 2) }}</p>
        </div>
        
        <!-- Portfolio at Risk Indicator Card -->
        <div class="bg-white p-4 rounded-xl shadow border {{ $portfolioAtRiskRate > 15 ? 'border-red-200 bg-red-50/5' : 'border-gray-100' }}">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Portfolio at Risk Rate (PAR %)</p>
            <p class="text-base font-black {{ $portfolioAtRiskRate > 15 ? 'text-red-600' : 'text-amber-600' }} mt-1">{{ number_format($portfolioAtRiskRate, 1) }}%</p>
            <div class="w-full bg-gray-100 h-1 rounded-full mt-1.5 overflow-hidden">
                <div class="h-full {{ $portfolioAtRiskRate > 15 ? 'bg-red-600' : 'bg-amber-500' }}" style="width: {{ min(100, $portfolioAtRiskRate) }}%"></div>
            </div>
        </div>

        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Total Approved Welfare Deductions</p>
            <p class="text-base font-black text-red-500 mt-1">{{ $currency }} {{ number_format($totalWelfarePayouts, 2) }}</p>
        </div>

        {{-- 🔥 NEW CAPITAL COLLECTION RATE KPI CARD --}}
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Capital Collection Rate</p>
            <p class="text-base font-black text-emerald-600 mt-1">{{ number_format($globalCollectionRate, 1) }}%</p>
            <div class="w-full bg-gray-100 h-1 rounded-full mt-1.5 overflow-hidden">
                <div class="h-full bg-emerald-500" style="width: {{ min(100, $globalCollectionRate) }}%"></div>
            </div>
        </div>
        
    </div>


    {{-- UNIFORM 5-COLUMN FINANCIAL SUMMARY STATISTICS ROW --}}
    <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-5 gap-4">
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Total Member Shares</p>
            <h3 class="text-base font-black text-gray-800 mt-1">{{ $currency }} {{ number_format($totalSharesSavings, 2) }}</h3>
        </div>
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Insurance/Welfare Net Pool</p>
            <h3 class="text-base font-black text-teal-600 mt-1">{{ $currency }} {{ number_format($totalInsurancePool, 2) }}</h3>
        </div>
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Cumulative Disbursed</p>
            <h3 class="text-base font-black text-indigo-600 mt-1">{{ $currency }} {{ number_format($totalDisbursedFunds, 2) }}</h3>
        </div>
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Cumulative Recovered</p>
            <h3 class="text-base font-black text-emerald-600 mt-1">{{ $currency }} {{ number_format($totalRecoveredFunds, 2) }}</h3>
        </div>
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Active Risk Portfolio</p>
            <h3 class="text-base font-black text-red-600 mt-1">{{ $currency }} {{ number_format($activePortfolioRisk, 2) }}</h3>
        </div>
                <!-- 💰 NEW CARD: LIVE LOAN RESERVE POOL LIQUIDITY GAUGE -->
        <div class="bg-white p-4 rounded-xl shadow border-l-4 border-amber-600 animate-fadeIn">
            <p class="text-[10px] font-bold text-gray-500 uppercase tracking-wider">Loan Reserve Cash Liquidity</p>
            <h3 class="text-lg font-black text-gray-900 mt-1">KES {{ number_format($loanReserveLiquidityPool, 2) }}</h3>
            <p class="text-[10px] text-gray-400 mt-1 leading-normal">Active liquid cash buffer available for new loan requests.</p>
        </div>

    </div>


        {{-- ==========================================================================
         🔥 NEW ADVANCED OPERATIONAL EFFICIENCY & SUSTAINABILITY KPI GRID
         ========================================================================== --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 font-sans text-xs">

        <!-- ⏱️ Card A: Average Loan Disbursement Velocity Period -->
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100 flex flex-col justify-between">
            <div>
                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Disbursement Velocity</span>
                <span class="text-base font-black text-indigo-600 mt-1 block">
                    {{ number_format($averageTurnaroundDays, 1) }} Days
                </span>
            </div>
            <p class="text-[10px] text-gray-400 font-medium mt-2 pt-1 border-t border-gray-50">
                Mean time from creation to wallet payout.
            </p>
        </div>

        <!-- 🛡️ Card B: Welfare Fund Claim Loss Ratio Percentage -->
        <div class="bg-white p-4 rounded-xl shadow border {{ $welfareLossRatio > 80 ? 'border-red-200 bg-red-50/5' : 'border-gray-100' }} flex flex-col justify-between">
            <div>
                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Welfare Claim Loss Ratio</span>
                <span class="text-base font-black {{ $welfareLossRatio > 80 ? 'text-red-600' : 'text-teal-600' }} mt-1 block">
                    {{ number_format($welfareLossRatio, 1) }}%
                </span>
            </div>
            <div class="mt-2">
                <div class="w-full bg-gray-100 h-1 rounded-full overflow-hidden shadow-inner">
                    <div class="h-full transition-all {{ $welfareLossRatio > 80 ? 'bg-red-500' : 'bg-teal-500' }}" style="width: {{ min(100, $welfareLossRatio) }}%"></div>
                </div>
                <p class="text-[9px] text-gray-400 font-medium mt-1">Fund safety limit benchmark indicator.</p>
            </div>
        </div>

        <!-- 📈 Card C: Average Savings Equity Density Balance Per Member -->
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100 flex flex-col justify-between">
            <div>
                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">
                    {{ request('borrower_id') ? 'Personal Savings Contribution' : 'Avg. Member Savings Balance' }}
                </span>
                <span class="text-base font-black text-slate-800 mt-1 block">
                    {{ $currency }} {{ number_format($averageSavingsPerMember, 2) }}
                </span>
            </div>
            <p class="text-[10px] text-gray-400 font-medium mt-2 pt-1 border-t border-gray-50">
                {{ request('borrower_id') ? 'Individual specific asset equity pool.' : 'Mean wealth share allocation spread.' }}
            </p>
        </div>

    </div>




    {{-- VISUAL GRAPHS SPLIT HOUSING PANELS --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mt-6">
        <!-- VISUAL PANEL 1: SAVINGS CALENDAR -->
        <div class="bg-white p-5 rounded-xl shadow border border-gray-100">
            <div class="mb-3">
                <h2 class="font-bold text-gray-800 text-sm">Monthly Capital Savings Growth</h2>
                <p class="text-xs text-gray-400">Tracking share holdings deposits versus welfare collections and payouts streams.</p>
            </div>
            <div class="relative h-72"><canvas id="savingsChart"></canvas></div>
        </div>

        <!-- VISUAL PANEL 2: LOANS CASH FLOW -->
        <div class="bg-white p-5 rounded-xl shadow border border-gray-100">
            <div class="mb-3">
                <h2 class="font-bold text-gray-800 text-sm">Credit Cash Flow Performance</h2>
                <p class="text-xs text-gray-400">Comparison matching loan capital issued against recovery payment receipts.</p>
            </div>
            <div class="relative h-72"><canvas id="creditChart"></canvas></div>
        </div>
    </div>

    {{-- LIQUIDITY POOLS COMPARATIVE GRID SHEET --}}
    <div class="space-y-3">
        <div class="px-1">
            <h3 class="font-bold text-gray-700 text-sm">Chama Liquidity Summary Position</h3>
            <p class="text-xs text-gray-400">YTD audit balances mapping core group ledger asset partitions.</p>
        </div>
        <x-chama-table :headers="['Capital Fund Account Category Sector', 'Current Live Reconciled Available Net Pool Balance']">
            <tr class="hover:bg-gray-50/50 transition font-medium text-xs text-gray-700">
                <td class="p-3.5 font-bold text-gray-800">📈 Member Shares & Asset Savings Pool</td>
                <td class="p-3.5 font-black text-gray-800">{{ $currency }} {{ number_format($totalSharesSavings, 2) }}</td>
            </tr>
            <tr class="hover:bg-gray-50/50 transition font-medium text-xs text-gray-700">
                <td class="p-3.5 font-bold text-gray-800">🛡️ Insurance Emergency Fund (Net Capital Reserves Available)</td>
                <td class="p-3.5 font-black text-teal-600">{{ $currency }} {{ number_format($totalInsurancePool, 2) }}</td>
            </tr>
            <tr class="hover:bg-gray-50/50 transition font-medium text-xs text-gray-700">
                <td class="p-3.5 font-bold text-gray-800">💸 Total Approved Community Welfare Payout Deductions</td>
                <td class="p-3.5 font-black text-red-500">{{ $currency }} {{ number_format($totalWelfarePayouts, 2) }}</td>
            </tr>
            <tr class="hover:bg-gray-50/50 transition font-medium text-xs text-gray-700 bg-gray-50/40 border-t font-bold">
                <td class="p-3.5 font-black text-gray-900">🏛️ Active Outstanding Loan Portfolio Debt Liability at Risk</td>
                <td class="p-3.5 font-black text-red-600">{{ $currency }} {{ number_format($activePortfolioRisk, 2) }}</td>
            </tr>
        </x-chama-table>
    </div>


    {{-- RISK MANAGEMENT AGING ANALYSIS --}}
    <div class="space-y-3 mt-6">
        <div class="px-1">
            <h2 class="text-sm font-bold text-gray-800">Portfolio Aging Default Analysis</h2>
            <p class="text-xs text-gray-400">Categorised credit exposure based on chronological missed schedule periods.</p>
        </div>

        <x-chama-table :headers="['Missed Timeline Bucket Category', 'Active Delinquent Accounts Count', 'Total Outstanding Value at Risk']">
            <tr class="hover:bg-gray-50/50 transition">
                <td class="p-3.5 text-xs font-semibold text-gray-700">1 - 30 Days Late</td>
                <td class="p-3.5 text-xs text-gray-500 font-bold">{{ $days30 }} Accounts</td>
                <td class="p-3.5 text-right text-xs font-bold text-amber-600">KES {{ number_format($amount30, 2) }}</td>
            </tr>
            <tr class="hover:bg-gray-50/50 transition">
                <td class="p-3.5 text-xs font-semibold text-gray-700">31 - 60 Days Late</td>
                <td class="p-3.5 text-xs text-gray-500 font-bold">{{ $days60 }} Accounts</td>
                <td class="p-3.5 text-right text-xs font-bold text-orange-600">KES {{ number_format($amount60, 2) }}</td>
            </tr>
            <tr class="hover:bg-gray-50/50 transition">
                <td class="p-3.5 text-xs font-semibold text-gray-700">61 - 90 Days Late</td>
                <td class="p-3.5 text-xs text-gray-500 font-bold">{{ $days90 }} Accounts</td>
                <td class="p-3.5 text-right text-xs font-bold text-red-500">KES {{ number_format($amount90, 2) }}</td>
            </tr>
            <tr class="hover:bg-red-50/30 transition border-l-4 border-red-600 font-bold bg-red-50/5">
                <td class="p-3.5 text-xs text-red-800 font-black">90+ Days Critical Default</td>
                <td class="p-3.5 text-xs text-red-900 font-black">{{ $days90plus }} Accounts</td>
                <td class="p-3.5 text-right text-xs font-black text-red-700">KES {{ number_format($amount90plus, 2) }}</td>
            </tr>
        </x-chama-table>
    </div>


    {{-- QUICK GRIDS MATRIX 2: RISK EXPOSURE TRACKERS --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mt-6">
        
        {{-- TOP BORROWERS RANKINGS --}}
        <div class="space-y-3">
            <div class="px-1">
                <h3 class="font-bold text-gray-800 text-sm">Top Borrowers</h3>
                <p class="text-xs text-gray-400">Highest cumulative approved loan totals since enrollment.</p>
            </div>
            
            <x-chama-table :headers="['Chama Member Name', 'Approved Capital Allotment']">
                @foreach($topBorrowers as $borrower)
                    <tr class="hover:bg-gray-50/50 transition">
                        <td class="p-3.5 font-bold text-gray-800 text-xs">
                            {{ $borrower->full_name }}
                        </td>
                        <td class="p-3.5 text-right font-black text-slate-700 text-xs">
                            KES {{ number_format($borrower->loans_sum_approved_amount ?? 0, 2) }}
                        </td>
                    </tr>
                @endforeach
            </x-chama-table>
        </div>

        {{-- LARGEST OUTSTANDING LOAN LIABILITIES --}}
        <div class="space-y-3">
            <div class="px-1">
                <h3 class="font-bold text-red-700 text-sm">Largest Outstanding Loans</h3>
                <p class="text-xs text-gray-400">Active portfolio accounts with the highest remaining risk balances.</p>
            </div>

            <x-chama-table :headers="['Chama Member Name', 'Pending Exposure Balance']">
                @foreach($largestOutstanding as $loan)
                    <tr class="hover:bg-red-50/10 transition border-l-2 border-red-500">
                        <td class="p-3.5 font-bold text-gray-800 text-xs">
                            {{ $loan->borrower->full_name }}
                        </td>
                        <td class="p-3.5 text-right font-black text-red-600 text-xs">
                            KES {{ number_format($loan->balance, 2) }}
                        </td>
                    </tr>
                @endforeach
            </x-chama-table>
        </div>

    </div>



    


</div>

<script>
    document.addEventListener("DOMContentLoaded", function () {
        const labels = @json($chartLabels);
        
        // 📊 Chart 1: Savings Growth Trends
        new Chart(document.getElementById('savingsChart'), {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Member Shares',
                        data: @json($sharesData),
                        backgroundColor: '{{ $chartThemeAccent }}',
                        borderRadius: 4
                    },
                    {
                        label: 'Welfare Collections',
                        data: @json($insuranceData),
                        backgroundColor: '#14b8a6',
                        borderRadius: 4
                    },
                    {
                        label: 'Welfare Payouts',
                        data: @json($payoutsData),
                        backgroundColor: '#ef4444',
                        borderRadius: 4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'top' } },
                scales: { y: { beginAtZero: true, ticks: { callback: v => 'KES ' + v.toLocaleString() } } }
            }
        });

        // 📈 Chart 2: Credit Curves Cash Flow Trends
        new Chart(document.getElementById('creditChart'), {
            type: 'line',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Disbursed Loans',
                        data: @json($disbursementsData),
                        borderColor: '#6366f1',
                        backgroundColor: '#6366f115',
                        fill: true,
                        tension: 0.2,
                        borderWidth: 2
                    },
                    {
                        label: 'Received Repayments',
                        data: @json($repaymentsData),
                        borderColor: '#10b981',
                        backgroundColor: '#10b98115',
                        fill: true,
                        tension: 0.2,
                        borderWidth: 2
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'top' } },
                scales: { y: { beginAtZero: true, ticks: { callback: v => 'KES ' + v.toLocaleString() } } }
            }
        });
    });
</script>

@endsection