@extends('layouts.erp')

@section('title', 'Repayment History')

@section('content')

<div class="space-y-6">

    {{-- HEADER CONTROLS ACTION ROW --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-4 rounded-xl shadow border border-gray-100 print:hidden">
        <div>
            <h2 class="text-xl font-bold text-gray-800">
                Repayment History Statement
            </h2>
            <p class="text-xs text-gray-500 mt-0.5">
                Detailed collection timeline tracker for: <span class="font-bold text-indigo-600">{{ $loan->borrower->full_name }}</span>
            </p>
        </div>
        
        <div class="flex items-center gap-2">
            <a href="{{ route('loans.repayments') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl border border-gray-300 transition shadow-xs">
                ← Back to Repayments Desk
            </a>
            
            <a href="{{ route('repayments.create', ['loan_id' => $loan->id]) }}"
               class="bg-green-600 hover:bg-green-700 text-white font-bold text-xs px-4 py-2.5 rounded-xl shadow-sm transition">
                + Collect Repayment
            </a>
        </div>
    </div>

    {{-- SYSTEM RESPONSE NOTIFICATION BANNER STRIPS --}}
    @if(session('success'))
        <div class="p-3 bg-green-50 border border-green-200 text-green-700 text-xs font-bold rounded-xl shadow-xs">
            {{ session('success') }}
        </div>
    @endif

    {{-- UNIFORM CHAMA 6-COLUMN KPI CARDS ROW MATRIX --}}
    <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-4">

        <!-- Card 1: Total Repayable Liability -->
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Total Loan Balance</p>
            <h3 class="text-base font-black text-gray-800 mt-1">
                KES {{ number_format($loan->total_payable, 2) }}
            </h3>
        </div>

        <!-- Card 2: Total Recovered Capital -->
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Total Paid</p>
            <h3 class="text-base font-black text-green-600 mt-1">
                KES {{ number_format($totalPaid, 2) }}
            </h3>
        </div>

        <!-- Card 3: Outstanding Running Debt Risk -->
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Outstanding Owed</p>
            <h3 class="text-base font-black text-red-600 mt-1">
                KES {{ number_format($outstanding, 2) }}
            </h3>
        </div>

        <!-- Card 4: Lifecycle Account Completion Percentage -->
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100 flex flex-col justify-between">
            <div>
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Completion</p>
                <h3 class="text-base font-black text-blue-600 mt-0.5">
                    {{ number_format($completionRate, 1) }}%
                </h3>
            </div>
            <div class="w-full bg-gray-100 h-1.5 rounded-full overflow-hidden mt-1 shadow-inner">
                <div class="bg-blue-500 h-full transition-all duration-500" style="width: {{ min(100, $completionRate) }}%"></div>
            </div>
        </div>

        <!-- Card 5: Total Transactions Counter -->
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Transactions</p>
            <h3 class="text-base font-black text-indigo-600 mt-1">
                {{ $totalTransactions }} Entries
            </h3>
        </div>

        <!-- Card 6: Account Status State Flag -->
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Loan Status</p>
            <h3 class="text-sm font-black mt-1.5 uppercase">
                @if($loan->loan_status == 'active')
                    <span class="text-blue-600 bg-blue-50 px-2 py-0.5 rounded-md border border-blue-100">ACTIVE</span>
                @elseif($loan->loan_status == 'ongoing')
                    <span class="text-yellow-600 bg-yellow-50 px-2 py-0.5 rounded-md border border-yellow-100">ONGOING</span>
                @elseif($loan->loan_status == 'completed')
                    <span class="text-green-600 bg-green-50 px-2 py-0.5 rounded-md border border-green-100">COMPLETED</span>
                @elseif($loan->loan_status == 'overdue')
                    <span class="text-red-600 bg-red-50 px-2 py-0.5 rounded-md border border-red-100 animate-pulse">OVERDUE</span>
                @else
                    <span class="text-gray-700 bg-gray-50 px-2 py-0.5 rounded-md border border-gray-200">{{ $loan->loan_status }}</span>
                @endif
            </h3>
        </div>

    </div>

    {{-- REPAYMENT TRANSACTIONS DATA SHEET --}}
    <div class="space-y-3">
        <div class="px-1">
            <h3 class="font-bold text-gray-700 text-sm">Repayment Transactions Ledger</h3>
            <p class="text-xs text-gray-400">Chronological activity record of itemized recovery collections.</p>
        </div>

        <!-- 🔥 INTEGRATED YOUR PREFERRED TABLE FRAMEWORK COMPONENT HERE -->
        <x-chama-table :headers="['Payment Date', 'Amount Recovered', 'Receipt Reference', 'Collection Method', 'Internal Notes', 'System Log Timeline', 'Actions']">
            @forelse($repayments as $repayment)
                <tr class="hover:bg-gray-50/50 transition">
                    
                    {{-- PAYMENT DATE --}}
                    <td class="p-3.5 text-xs font-mono font-bold text-gray-800">
                        {{ $repayment->payment_date }}
                    </td>

                    {{-- AMOUNT RECOVERED --}}
                    <td class="p-3.5 font-black text-green-700 text-xs">
                        KES {{ number_format($repayment->amount, 2) }}
                    </td>

                    {{-- RECEIPT NO --}}
                    <td class="p-3.5 text-xs text-slate-500 font-mono">
                        {{ $repayment->receipt_number ?? '#N/A' }}
                    </td>

                    {{-- METHOD --}}
                    <td class="p-3.5 text-xs text-gray-600 uppercase font-bold tracking-tight">
                        {{ $repayment->payment_method }}
                    </td>

                    {{-- MEMO REMARKS --}}
                    <td class="p-3.5 text-xs text-gray-400 font-normal max-w-xs truncate">
                        {{ $repayment->notes ?? '-' }}
                    </td>

                    {{-- TIME HUMANS DIFFERENCES --}}
                    <td class="p-3.5 text-[11px] text-gray-400 font-medium">
                        {{ $repayment->created_at ? $repayment->created_at->diffForHumans() : '-' }}
                    </td>

                    {{-- ACTION SINGLE VIEW LINKS --}}
                    <td class="p-3.5 text-right font-bold text-[11px]">
                        <a href="{{ route('repayments.receipt', $repayment->id) }}"
                           class="bg-blue-50 text-blue-700 border border-blue-200 hover:bg-blue-100 px-2.5 py-1 rounded-md transition shadow-xs">
                           View Receipt
                        </a>
                    </td>

                </tr>
            @empty
                <tr>
                    <td colspan="7" class="p-8 text-center text-gray-400 italic font-medium">
                        No individual repayment entries posted against this active loan lifecycle record yet.
                    </td>
                </tr>
            @endforelse
        </x-chama-table>


        

    </div>

    {{-- PAGINATION INTERFACE LINKS --}}
    <div class="pt-1">
        {{ $repayments->links() }}
    </div>

    

</div>

@endsection
