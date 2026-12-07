@extends('layouts.erp')

@section('title', 'Vault Management & Capital Allocation')

@section('content')
<div class="space-y-6">

    <!-- HEADER RIBBON -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white p-4 rounded-xl shadow-sm border border-gray-100">
        <div>
            <h2 class="text-xl font-bold text-gray-800">🏦 Chama Vault Management & Capital Allocation</h2>
            <p class="text-xs text-gray-500 mt-0.5">Transfer funds from the Central Collections Vault to sub-vaults and trace real-time balances after every movement.</p>
        </div>
        
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('financials.vault_management.excel', request()->query()) }}" class="bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-bold text-xs px-3.5 py-2.5 rounded-xl border border-emerald-200 transition">
                📊 Export Excel
            </a>
            <a href="{{ route('financials.vault_management.pdf', request()->query()) }}" target="_blank" class="bg-red-50 hover:bg-red-100 text-red-700 font-bold text-xs px-3.5 py-2.5 rounded-xl border border-red-200 transition">
                🖨️ Export PDF
            </a>
            <a href="{{ route('financials.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl border border-gray-300 transition">
                ← Back to Control Hub
            </a>
        </div>

    </div>

    <!-- SUB-VAULT PARTITIONS & INTERNAL TRANSFER DESK (MOVED FROM FINANCIALS HUB) -->
    <div class="bg-white rounded-xl shadow border border-gray-100 p-5 space-y-4">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-2 border-b border-gray-100 pb-3">
            <div>
                <h3 class="font-bold text-gray-800 text-sm">Chama Vault Partitions & Internal Capital Allocation</h3>
                <p class="text-[11px] text-gray-500">Allocate funds from the Central Collections Vault into the Loan Reserve or Expenses Sub-Vault.</p>
            </div>
            <span class="text-[10px] font-mono font-bold text-slate-600 bg-slate-100 px-2.5 py-1 rounded-lg">
                Total Physical Cash: KES {{ number_format($totalPhysicalCash, 2) }}
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="p-3.5 rounded-xl bg-blue-50/50 border border-blue-100">
                <span class="text-[10px] font-bold text-blue-700 uppercase">1. Central Collections Vault</span>
                <div class="font-mono text-base font-black text-blue-900 mt-1">KES {{ number_format($centralVaultBalance, 2) }}</div>
                <p class="text-[10px] text-blue-600/80 mt-0.5">In: KES {{ number_format($totalCentralInflows, 2) }} | Out: KES {{ number_format($totalCentralOutflows, 2) }}</p>
            </div>
            <div class="p-3.5 rounded-xl bg-emerald-50/50 border border-emerald-100">
                <span class="text-[10px] font-bold text-emerald-700 uppercase">2. Loan Funding Reserve</span>
                <div class="font-mono text-base font-black text-emerald-900 mt-1">KES {{ number_format($loanReserveBalance, 2) }}</div>
                <p class="text-[10px] text-emerald-600/80 mt-0.5">Dedicated lending & repayment vault</p>
            </div>
            <div class="p-3.5 rounded-xl bg-amber-50/50 border border-amber-100">
                <span class="text-[10px] font-bold text-amber-700 uppercase">3. Expenses Sub-Vault</span>
                <div class="font-mono text-base font-black text-amber-900 mt-1">KES {{ number_format($expensesVaultBalance, 2) }}</div>
                <p class="text-[10px] text-amber-600/80 mt-0.5">Allocated operational budget till</p>
            </div>
        </div>

        <form method="POST" action="{{ route('financials.vault_transfer') }}" class="grid grid-cols-1 md:grid-cols-5 gap-3 items-end pt-2 border-t border-gray-100 text-xs">
            @csrf
            <div>
                <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Destination Sub-Vault *</label>
                <select name="destination_vault" required class="w-full border border-gray-300 rounded-lg p-2 text-xs font-semibold text-gray-700">
                    <option value="loan_reserve">💰 Loan Funding Reserve</option>
                    <option value="expenses_vault">💸 Expenses Sub-Vault</option>
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Amount (KES) *</label>
                <input type="number" step="0.01" min="1" max="{{ $centralVaultBalance }}" name="amount" required placeholder="e.g. 20000" class="w-full border border-gray-300 rounded-lg p-2 text-xs font-mono">
            </div>
            <div>
                <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Ref Code (Optional)</label>
                <input type="text" name="transaction_code" placeholder="e.g. ALLOC-001" class="w-full border border-gray-300 rounded-lg p-2 text-xs font-mono">
            </div>
            <div>
                <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Allocation Memo *</label>
                <input type="text" name="description" required placeholder="e.g. Q4 operational float" class="w-full border border-gray-300 rounded-lg p-2 text-xs">
            </div>
            <div>
                <button type="submit" class="w-full bg-slate-900 hover:bg-black text-white font-bold text-xs p-2.5 rounded-lg transition shadow-xs">
                    🔄 Transfer From Central Vault
                </button>
            </div>
        </form>
    </div>

    <!-- CENTRAL VAULT MOVEMENT STATEMENT (REAL-TIME RUNNING BALANCES) -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-4 bg-gray-50/80 border-b flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div>
                <h3 class="font-bold text-gray-800 text-sm">📒 Central Vault Movement Ledger (Inflows, Outflows & Allocations)</h3>
                <p class="text-[11px] text-gray-500">Traces every shilling entering the Central Vault, where outgoing funds were allocated, and the exact running balance.</p>
            </div>
            <form method="GET" action="{{ route('financials.vault_management') }}" class="flex flex-wrap gap-2 text-xs">
                <select name="type" onchange="this.form.submit()" class="border border-gray-300 rounded-lg p-1.5 text-xs text-gray-700">
                    <option value="">All Movement Types</option>
                    <option value="contribution_penalty" {{ request('type') === 'contribution_penalty' ? 'selected' : '' }}>Late Contribution Penalties (+)</option>
                    <option value="transfer_to_loan_reserve" {{ request('type') === 'transfer_to_loan_reserve' ? 'selected' : '' }}>Transfer -> Loan Reserve (-)</option>
                    <option value="transfer_to_expenses_vault" {{ request('type') === 'transfer_to_expenses_vault' ? 'selected' : '' }}>Transfer -> Expenses Vault (-)</option>
                    <option value="welfare_payout" {{ request('type') === 'welfare_payout' ? 'selected' : '' }}>Welfare Claim Payouts (-)</option>
                </select>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search memo/ref..." class="border border-gray-300 rounded-lg p-1.5 text-xs">
                <button type="submit" class="bg-slate-800 text-white font-bold px-3 py-1.5 rounded-lg">Filter</button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-gray-100 text-gray-600 border-b">
                    <tr>
                        <th class="px-4 py-3 text-left">Movement & Destination Details</th>
                        <th class="px-4 py-3 text-left">Category</th>
                        <th class="px-4 py-3 text-left">Ref Code</th>
                        <th class="px-4 py-3 text-right">Outflow / Debit (-)</th>
                        <th class="px-4 py-3 text-right">Inflow / Credit (+)</th>
                        <th class="px-4 py-3 text-right">Central Vault Balance</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($centralTransactions as $tx)
                        <tr class="hover:bg-gray-50/50 transition">
                            <td class="px-4 py-3">
                                <div class="font-medium text-gray-800">{{ $tx->description }}</div>
                                <div class="text-[10px] text-gray-400 mt-0.5">📅 {{ \Carbon\Carbon::parse($tx->created_at)->format('d M Y H:i') }} • Officer: {{ $tx->officer_name ?? 'System' }}</div>
                            </td>
                            <td class="px-4 py-3"><span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-slate-100 text-slate-700">{{ str_replace('_', ' ', $tx->type) }}</span></td>
                            <td class="px-4 py-3 font-mono text-gray-500">{{ $tx->transaction_code ?? 'N/A' }}</td>
                            <td class="px-4 py-3 text-right font-semibold text-red-600">{{ $tx->debit > 0 ? 'KES ' . number_format($tx->debit, 2) : '-' }}</td>
                            <td class="px-4 py-3 text-right font-semibold text-green-600">{{ $tx->credit > 0 ? 'KES ' . number_format($tx->credit, 2) : '-' }}</td>
                            <td class="px-4 py-3 text-right font-black text-blue-900 bg-blue-50/20">KES {{ number_format($tx->balance, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400 italic">No central vault movements recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($centralTransactions->hasPages())
            <div class="p-3 border-t bg-gray-50/50 text-xs">{{ $centralTransactions->links() }}</div>
        @endif
    </div>

    <!-- EXPENSES SUB-VAULT AUDIT TRAIL -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-4 bg-amber-50/40 border-b">
            <h3 class="font-bold text-gray-800 text-sm">💸 Expenses Sub-Vault Ledger (Recent Allocations & Outflows)</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-gray-100 text-gray-600 border-b">
                    <tr>
                        <th class="px-4 py-2.5 text-left">Description</th>
                        <th class="px-4 py-2.5 text-left">Ref Code</th>
                        <th class="px-4 py-2.5 text-right">Debit (-)</th>
                        <th class="px-4 py-2.5 text-right">Credit (+)</th>
                        <th class="px-4 py-2.5 text-right">Expenses Vault Balance</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($expensesTransactions as $etx)
                        <tr class="hover:bg-gray-50/50">
                            <td class="px-4 py-2.5 text-gray-800">{{ $etx->description }} <span class="text-[10px] text-gray-400 block">{{ \Carbon\Carbon::parse($etx->created_at)->format('d M Y H:i') }}</span></td>
                            <td class="px-4 py-2.5 font-mono text-gray-500">{{ $etx->transaction_code ?? 'N/A' }}</td>
                            <td class="px-4 py-2.5 text-right text-red-600 font-semibold">{{ $etx->debit > 0 ? 'KES ' . number_format($etx->debit, 2) : '-' }}</td>
                            <td class="px-4 py-2.5 text-right text-green-600 font-semibold">{{ $etx->credit > 0 ? 'KES ' . number_format($etx->credit, 2) : '-' }}</td>
                            <td class="px-4 py-2.5 text-right font-black text-amber-900">KES {{ number_format($etx->balance, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-center text-gray-400 italic">No expenses sub-vault movements recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection

