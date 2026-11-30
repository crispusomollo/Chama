@extends('layouts.erp')

@section('title', 'Automated Dividend Distribution Desk')

@section('content')
<div class="space-y-6">

    <!-- 🧭 TOP HEADER CONTROL NAVIGATION HEADER ROW -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-4 rounded-xl shadow-sm border border-gray-100 print:hidden">
        <div>
            <h2 class="text-xl font-bold text-gray-800">Dividend Distribution Dashboard</h2>
            <p class="text-xs text-gray-500 mt-0.5">Apportion group interest profits and late penalty revenues back to members proportionally based on individual savings weights.</p>
        </div>
        <a href="{{ route('financials.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl border border-gray-300 transition">
            ← Back to Control Hub
        </a>
    </div>

    <!-- 📊 REVENUE POOL METRICS BANNER CARD -->
    <div class="bg-white p-5 rounded-xl shadow border-l-4 border-emerald-600">
        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Total Active Global Savings Base (S-Total)</p>
        <h3 class="text-xl font-black text-gray-800 mt-1">{{ $currency }} {{ number_format($totalChamaShares, 2) }}</h3>
        <p class="text-[11px] text-gray-400 mt-1 leading-normal">The gross group net worth capital against which membership percentage weights are calculated.</p>
    </div>

    <!-- MAIN ACTIVE ACTIONS SPLIT GRID WORKSPACE -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start mt-4">
        
        <!-- 📝 LEFT COLUMN: BOARD DIVIDEND POOL DECLARATION FORM (Takes up 1/3 space) -->
        <div class="lg:col-span-1 bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-4 bg-gray-50/80 border-b">
                <h3 class="font-bold text-gray-800 text-sm">Declare Surplus Dividend</h3>
                <p class="text-[11px] text-gray-500 mt-0.5">Input your target distribution figure pool value to automatically calculate weight distributions.</p>
            </div>

            <form method="POST" action="{{ route('ledger.dividends.distribute') }}" class="p-5 space-y-4" x-data="{ submitting: false }" @submit="submitting = true">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Gross Distribution Pool Size (KES) *</label>
                    <input name="dividend_pool_amount" type="number" required placeholder="e.g. 75000" class="w-full border border-gray-300 rounded-lg p-2.5 text-xs focus:ring-blue-500 font-semibold text-gray-800">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Board Declaration Memo Rationale *</label>
                    <textarea name="declaration_memo" rows="3" required placeholder="Describe the source of profit or board resolution context details..." class="w-full text-xs p-2 border border-gray-300 rounded-lg focus:ring-blue-500"></textarea>
                </div>
                
                <div class="bg-amber-50 border border-amber-100 p-3 rounded-lg text-[10px] text-amber-800 leading-normal">
                    ⚠️ <strong>Irreversible Operation:</strong> Confirming this form updates multiple balances at once on the server. Double-check all numbers before submitting.
                </div>

                <div class="border-t pt-4 flex justify-end">
                    <button type="submit" :disabled="submitting" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs px-5 py-2.5 rounded-xl shadow transition">
                        <span x-text="submitting ? 'Calculating Splits...' : '🚀 Execute Profit Distribution'"></span>
                    </button>
                </div>
            </form>
        </div>

        <!-- 🗂️ RIGHT COLUMN: REAL-TIME SHARES WEIGHTS LIVE PREVIEW (Takes up 2/3 space) -->
        <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-4 bg-gray-50/80 border-b">
                <h3 class="font-bold text-gray-800 text-sm">Chama Ownership Weights Live Matrix</h3>
                <p class="text-[11px] text-gray-500 mt-0.5">Real-time breakdown showing individual member savings weight percentages inside the total pool.</p>
            </div>

            <div class="overflow-x-auto max-h-96">
                <table class="w-full text-xs">
                    <thead class="bg-gray-100 text-gray-600 border-b sticky top-0 z-10">
                        <tr>
                            <th class="px-4 py-3 text-left">Chama Member Profile Name</th>
                            <th class="px-4 py-3 text-right">Individual Savings Balance</th>
                            <th class="px-4 py-3 text-right">Proportional Weight Allocation</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($members as $m)
                            <tr class="hover:bg-gray-50/50 transition">
                                <td class="px-4 py-3.5 font-semibold text-gray-800">👤 {{ $m->firstname }} {{ $m->lastname }}</td>
                                <td class="px-4 py-3.5 text-right font-mono text-gray-600 font-medium">{{ number_format($m->total_shares, 2) }}</td>
                                <td class="px-4 py-3.5 text-right">
                                    <span class="bg-blue-50 text-blue-700 border border-blue-200 font-bold px-2 py-0.5 rounded font-mono text-[10px]">
                                        {{ $m->shares_weight }} %
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>
@endsection

