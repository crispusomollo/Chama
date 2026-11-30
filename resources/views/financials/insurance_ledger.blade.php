@extends('layouts.erp')

@section('title', 'Insurance Ledger')

@section('content')

<div class="space-y-6">

    {{-- HEADER CONTROLS ROW --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-4 rounded-xl shadow border border-gray-100">
        <div>
            <h2 class="text-xl font-bold text-gray-800">Insurance Ledger</h2>
            <p class="text-xs text-gray-500 mt-0.5">Audit log tracking group welfare insurance allocations and disbursements.</p>
        </div>
        <a href="{{ route('ledger.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl border border-gray-300 transition shadow-xs">
            ← Back to Hub
        </a>
    </div>

    {{-- KPI CARDS --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-white p-5 rounded-xl shadow border border-gray-100">
            <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Total Insurance Pool Accumulation</p>
            <h2 class="text-xl font-black text-blue-600 mt-1">KES {{ number_format($totalInsurance, 2) }}</h2>
        </div>
        <div class="bg-white p-5 rounded-xl shadow border border-gray-100">
            <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Active Transactions Count</p>
            <h2 class="text-xl font-black text-slate-800 mt-1">{{ $totalTransactions }} Entries</h2>
        </div>
        <div class="bg-white p-5 rounded-xl shadow border border-gray-100">
            <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Unique Members Enrolled</p>
            <h2 class="text-xl font-black text-indigo-600 mt-1">{{ $totalMembers }} Accounts</h2>
        </div>
    </div>

    {{-- STANDARDIZED TABLE LAYOUT --}}
    <div class="space-y-3">
        <x-chama-table :headers="['Member Profile Details', 'Transaction Type', 'Description Memo', 'Debit (-)', 'Credit (+)', 'Running Pool Balance']">
            @forelse($ledger as $entry)
                <tr class="hover:bg-gray-50/50 transition">
                    <td class="p-3.5 font-bold text-gray-900 text-xs">
                        {{ $entry->borrower->full_name ?? 'Chama Member' }}
                    </td>
                    <td class="p-3.5">
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-blue-50 text-blue-700 border border-blue-200">
                            {{ strtoupper($entry->transaction_type ?? 'DEPOSIT') }}
                        </span>
                    </td>
                    <td class="p-3.5 text-xs text-gray-600 font-medium">
                        {{ $entry->description ?? 'Insurance pool allotment' }}
                    </td>
                    <td class="p-3.5 text-xs font-bold text-red-600">KES {{ number_format($entry->debit ?? 0, 2) }}</td>
                    <td class="p-3.5 text-xs font-bold text-blue-600">KES {{ number_format($entry->credit ?? 0, 2) }}</td>
                    <td class="p-3.5 text-xs font-black text-slate-800 bg-gray-50/40">
                        KES {{ number_format($entry->computed_running_balance, 2) }}
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="p-8 text-center text-gray-400 italic font-medium">No transactions found inside the insurance ledger.</td></tr>
            @endforelse
        </x-chama-table>
        
        <div class="pt-1">{{ $ledger->links() }}</div>
    </div>

</div>

@endsection
