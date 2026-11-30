@extends('layouts.erp')

@section('title', 'Shares Ledger')

@section('content')

<div class="space-y-6">

    {{-- HEADER CONTROLS ROW --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-4 rounded-xl shadow border border-gray-100">
        <div>
            <h2 class="text-xl font-bold text-gray-800">Shares Ledger</h2>
            <p class="text-xs text-gray-500 mt-0.5">Audit log tracking member share asset allocations and contributions.</p>
        </div>
        <a href="{{ route('ledger.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl border border-gray-300 transition shadow-xs">
            ← Back to Hub
        </a>
    </div>

    {{-- KPI CARDS --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-white p-5 rounded-xl shadow border border-gray-100">
            <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Total Shares Pool Accumulation</p>
            <h2 class="text-xl font-black text-green-600 mt-1">KES {{ number_format($totalShares, 2) }}</h2>
        </div>
        <div class="bg-white p-5 rounded-xl shadow border border-gray-100">
            <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Active Transactions Count</p>
            <h2 class="text-xl font-black text-slate-800 mt-1">{{ $totalTransactions }} Entries</h2>
        </div>
        <div class="bg-white p-5 rounded-xl shadow border border-gray-100">
            <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Unique Members Enrolled</p>
            <h2 class="text-xl font-black text-blue-600 mt-1">{{ $totalMembers }} Accounts</h2>
        </div>
    </div>

    {{-- STANDARDIZED TABLE LAYOUT --}}
    <div class="space-y-3">
        <x-chama-table :headers="['Member Profile Details', 'Allocation Type', 'Description Memo', 'Debit (-)', 'Credit (+)', 'Running Pool Balance']">
            @forelse($entries as $entry)

                <tr class="hover:bg-gray-50/50 transition">
                    <td class="p-3.5 font-bold text-gray-900 text-xs">
                        {{ $entry->borrower->full_name ?? 'Chama Member' }}
                    </td>
                    <td class="p-3.5">
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-green-50 text-green-700 border border-green-200">
                            {{ strtoupper($entry->transaction_type ?? 'DEPOSIT') }}
                        </span>
                    </td>
                    <td class="p-3.5 text-xs text-gray-600 font-medium">
                        {{ $entry->description ?? 'Contribution deposit' }}
                    </td>
                    <td class="p-3.5 text-xs font-bold text-red-600"> {{ number_format($entry->debit ?? 0, 2) }}</td>
                    <td class="p-3.5 text-xs font-bold text-green-600"> {{ number_format($entry->credit ?? 0, 2) }}</td>
                    <td class="p-3.5 text-xs font-black text-slate-800 bg-gray-50/40">
                         {{ number_format($entry->computed_running_balance, 2) }}
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="p-8 text-center text-gray-400 italic font-medium">No transactions found inside the shares ledger.</td></tr>
            @endforelse
        </x-chama-table>
        
        <div class="pt-1">{{ $entries->links() }}</div>
    </div>

</div>

@endsection
