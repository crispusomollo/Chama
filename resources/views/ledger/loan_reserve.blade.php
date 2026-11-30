@extends('layouts.erp')

@section('title', 'Loan Funding Reserve Desk')

@section('content')
<div class="space-y-6">

    <!-- 🧭 TOP CONTROLS NAVIGATION HEADER ROW -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-4 rounded-xl shadow-sm border border-gray-100 print:hidden">
        <div>
            <h2 class="text-xl font-bold text-gray-800">Loan Funding Reserve Pool</h2>
            <p class="text-xs text-gray-500 mt-0.5">Manage separate group asset allocations, monitor liquidity gates, and audit harvested interest revenues.</p>
        </div>
        <a href="{{ route('ledger.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl border border-gray-300 transition">
            ← Back to Ledger Hub
        </a>
    </div>

    <!-- 📊 REVENUE POOL METRICS BANNER GRID -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-xl shadow-xs border-l-4 border-blue-600">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Available Payout Liquidity</p>
            <h3 class="text-base font-black text-gray-800 mt-0.5">KES {{ number_format($currentBalance, 2) }}</h3>
        </div>
        <div class="bg-white p-4 rounded-xl shadow-xs border-l-4 border-emerald-500">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Harvested Group Revenues</p>
            <h3 class="text-base font-black text-green-600 mt-0.5">KES {{ number_format($totalRevenueHarvested, 2) }}</h3>
        </div>
        <div class="bg-white p-4 rounded-xl shadow-xs border-l-4 border-slate-700">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Total Board Seed Injections</p>
            <h3 class="text-base font-black text-gray-700 mt-0.5">KES {{ number_format($totalInjected, 2) }}</h3>
        </div>
        <div class="bg-white p-4 rounded-xl shadow-xs border-l-4 border-indigo-500">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Cumulative Disbursed Out</p>
            <h3 class="text-base font-black text-indigo-600 mt-0.5">KES {{ number_format($totalDisbursed, 2) }}</h3>
        </div>
    </div>

    <!-- MAIN ACTIVE ACTIONS SPLIT GRID WORKSPACE -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start mt-4">
        
        <!-- 📝 LEFT COLUMN: BOARD CAPITAL INJECTION FORM (Takes up 1/3 space) -->
        <div class="lg:col-span-1 bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-4 bg-gray-50/80 border-b">
                <h3 class="font-bold text-gray-800 text-sm">Inject Reserve Capital</h3>
                <p class="text-[11px] text-gray-500 mt-0.5">Deposit new bank seed money, grant capital, or equity funds straight to the loan pool.</p>
            </div>

            <form method="POST" action="{{ route('ledger.loan_reserve.inject') }}" class="p-5 space-y-4" x-data="{ submitting: false }" @submit="submitting = true">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Injection Cash Size (KES) *</label>
                    <input name="amount" type="number" required placeholder="e.g. 100000" class="w-full border border-gray-300 rounded-lg p-2.5 text-xs focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Board Memo / Rationale Reference *</label>
                    <textarea name="description" rows="3" required placeholder="Describe the source of funds or board minute resolution reference details..." class="w-full text-xs p-2 border border-gray-300 rounded-lg focus:ring-blue-500"></textarea>
                </div>
                <div class="border-t pt-4 flex justify-end">
                    <button type="submit" :disabled="submitting" class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs px-5 py-2.5 rounded-xl shadow-xs transition">
                        <span x-text="submitting ? 'Depositing...' : '💸 Confirm Capital Injection'"></span>
                    </button>
                </div>
            </form>
        </div>

        <!-- 🗂️ RIGHT COLUMN: CHRONOLOGICAL AUDIT STATEMENT LOGS LOG (Takes up 2/3 space) -->
        <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-4 bg-gray-50/80 border-b">
                <h3 class="font-bold text-gray-800 text-sm">Reserve Capital Audit Registry</h3>
                <p class="text-[11px] text-gray-500 mt-0.5">Uneditable history tracking inflows, payouts, and system revenue harvests.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead class="bg-gray-100 text-gray-600 border-b">
                        <tr>
                            <th class="px-4 py-3 text-left">Transaction Date</th>
                            <th class="px-4 py-3 text-left">Type Description</th>
                            <th class="px-4 py-3 text-right">Debit (-)</th>
                            <th class="px-4 py-3 text-right">Credit (+)</th>
                            <th class="px-4 py-3 text-right">Pool Balance</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($transactions as $tx)
                            <tr class="hover:bg-gray-50/50 transition">
                                <td class="px-4 py-3.5 text-gray-500">{{ \Carbon\Carbon::parse($tx->created_at)->format('d M Y H:i') }}</td>
                                <td class="px-4 py-3.5">
                                    <div class="font-medium text-gray-800">{{ $tx->description }}</div>
                                    <span class="text-[9px] font-bold uppercase px-1.5 py-0.5 rounded mt-1 inline-block
                                        {{ $tx->type === 'injection' ? 'bg-blue-100 text-blue-700' : '' }}
                                        {{ $tx->type === 'disbursement' ? 'bg-purple-100 text-purple-700' : '' }}
                                        {{ $tx->type === 'interest_earned' ? 'bg-green-100 text-green-700' : '' }}
                                    ">
                                        {{ str_replace('_', ' ', $tx->type) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-right font-semibold text-red-600">
                                    {{ $tx->debit > 0 ? 'KES ' . number_format($tx->debit, 2) : '-' }}
                                </td>
                                <td class="px-4 py-3.5 text-right font-semibold text-green-600">
                                    {{ $tx->credit > 0 ? 'KES ' . number_format($tx->credit, 2) : '-' }}
                                </td>
                                <td class="px-4 py-3.5 text-right font-black text-slate-800 bg-gray-50/30">
                                    KES {{ number_format($tx->balance, 2) }}
                                                             </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-8 text-center text-gray-400 italic">No reserve transactions logged.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($transactions->hasPages())
                <div class="p-3 border-t bg-gray-50/50">{{ $transactions->links() }}</div>
            @endif
        </div>

    </div>
</div>
@endsection

