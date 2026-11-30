@extends('layouts.erp')

@section('title', 'Group Asset Investment Matrix')

@section('content')
<div class="space-y-6">

    {{-- 1. HEADER BRANDING COMPONENT RIBBON BAR --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-4 rounded-xl shadow border border-gray-100">
        <div>
            <h2 class="text-xl font-bold text-gray-800">Collective Group Investments Desk</h2>
            <p class="text-xs text-gray-500 mt-0.5">Track pooled capital deployments, evaluate dynamic asset book growth valuations, and monitor dividend return yields.</p>
        </div>
        <div class="flex items-center gap-2 print:hidden">
            <a href="{{ route('financials.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl border border-gray-300 transition shadow-3xs">
                &larr; Back to Financial Hub
            </a>
            @if(\Illuminate\Support\Facades\Route::has('investments.create'))
                <a href="{{ route('investments.create') }}" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs px-4 py-2.5 rounded-xl transition shadow-3xs">
                    + Log New Asset Deployment
                </a>
            @endif
        </div>
    </div>

    {{-- 2. HIGH-DENSITY METRICS ANALYTICS OVERVIEW GRID --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 font-sans font-bold text-gray-800">
        
        <!-- CARD A: NET CAPITAL DEPLOYED OUTFLOWS -->
        <div class="bg-white p-5 rounded-xl shadow border border-gray-100 flex flex-col justify-between min-h-[90px]">
            <span class="text-[10px] uppercase text-gray-400 tracking-wider">Total Capital Deployed</span>
            <div class="mt-1">
                <h2 class="text-xl font-black text-slate-800 font-mono">{{ $currency }} {{ number_format($totalCapitalDeployed, 2) }}</h2>
                <p class="text-[9px] text-gray-400 font-medium mt-0.5">&check; Total asset buy-in value lines.</p>
            </div>
        </div>

        <!-- CARD B: CURRENT APPRAISED BOOK VALUE MATRIX -->
        <div class="bg-white p-5 rounded-xl shadow border border-gray-100 flex flex-col justify-between min-h-[90px]">
            <span class="text-[10px] uppercase text-gray-400 tracking-wider">Current Market Appraised Value</span>
            <div class="mt-1">
                <h2 class="text-xl font-black text-indigo-600 font-mono">{{ $currency }} {{ number_format($currentAssetValuation, 2) }}</h2>
                <p class="text-[9px] text-gray-400 font-medium mt-0.5">&check; Estimated net valuation worth index.</p>
            </div>
        </div>

        <!-- CARD C: REALIZED DIVIDEND CASH FLOW YIELDS -->
        <div class="bg-white p-5 rounded-xl shadow border border-gray-100 flex flex-col justify-between min-h-[90px]">
            <span class="text-[10px] uppercase text-gray-400 tracking-wider">Total Realized Cash Returns</span>
            <div class="mt-1">
                <h2 class="text-xl font-black text-emerald-600 font-mono">{{ $currency }} {{ number_format($totalRealizedYields, 2) }}</h2>
                <p class="text-[9px] text-gray-400 font-medium mt-0.5">&check; Total liquidity returns harvested back.</p>
            </div>
        </div>

        <!-- CARD D: UNREALIZED CAPITAL GROWTH INDEX MATRIX -->
        <div class="bg-white p-5 rounded-xl shadow border border-gray-100 flex flex-col justify-between min-h-[90px]">
            <span class="text-[10px] uppercase text-gray-400 tracking-wider">Unrealized Book Growth</span>
            <div class="mt-1 flex items-baseline justify-between">
                <h2 class="text-xl font-black text-amber-600 font-mono">+ {{ $currency }} {{ number_format($unrealizedGrowthAmount, 2) }}</h2>
                <span class="text-xs bg-amber-50 text-amber-700 px-1.5 py-0.5 rounded font-mono">{{ $growthPercentage }}%</span>
            </div>
        </div>

    </div>

    {{-- 3. ACTIVE/LIQUIDATED PORTFOLIO LEDGER REGISTRY STREAM --}}
    <div class="bg-white p-5 rounded-xl shadow border border-gray-100 space-y-3">
        <div>
            <h3 class="font-bold text-gray-800 text-sm">Chama Capital Assets Holdings Ledger</h3>
            <p class="text-xs text-gray-400">Verifiable tracking roster of properties, treasury security bills, corporate investments, and fixed assets.</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse border border-gray-100 text-xs">
                <thead>
                    <tr class="bg-gray-50 text-gray-500 font-bold border-b border-gray-100">
                        <th class="p-3 font-mono">Date Logged</th>
                        <th class="p-3">Asset Classification & Name</th>
                        <th class="p-3 font-mono">Buy-In Cost</th>
                        <th class="p-3 font-mono">Appraised Value</th>
                        <th class="p-3">Lifecycle Status</th>
                        <th class="p-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 text-gray-700 font-medium">
                    @forelse($investments as $asset)
                        <tr class="hover:bg-gray-50/50 transition">
                            <td class="p-3 text-gray-400 font-mono whitespace-nowrap">{{ $asset->purchase_date ?? 'N/A' }}</td>
                            <td class="p-3">
                                <p class="font-bold text-gray-900">{{ $asset->asset_name ?? 'Unnamed Portfolio Item' }}</p>
                                <p class="text-[10px] text-gray-400 font-mono mt-0.5">{{ ucfirst($asset->asset_category ?? 'General Asset') }}</p>
                            </td>
                            <td class="p-3 font-mono text-slate-800 font-bold">{{ $currency }} {{ number_format($asset->purchase_price ?? 0, 2) }}</td>
                            <td class="p-3 font-mono text-indigo-600 font-bold">{{ $currency }} {{ number_format($asset->current_valuation ?? 0, 2) }}</td>
                            <td class="p-3">
                                <span class="px-2 py-0.5 rounded text-[9px] uppercase tracking-wider font-mono font-bold
                                    {{ ($asset->status ?? 'active') === 'active' ? 'bg-green-50 text-green-700 border border-green-200' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $asset->status ?? 'Active' }}
                                </span>
                            </td>
                            <td class="p-3 text-right print:hidden">
                                <a href="/financials/investments/{{ $asset->id }}" class="text-indigo-600 hover:text-indigo-900 text-xs font-bold uppercase tracking-wider">Inspect &rarr;</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-8 text-center text-gray-400 italic bg-gray-50/30">
                                🍃 Zero capital asset entries or active property log investment metrics discovered in the sandbox database records today.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Dynamic Multi-page Pagination Rows Splicer --}}
        @if($investments instanceof \Illuminate\Pagination\LengthAwarePaginator && $investments->hasPages())
            <div class="pt-4 border-t border-gray-100 print:hidden">
                {{ $investments->links() }}
            </div>
        @endif
    </div>

</div>
@endsection

