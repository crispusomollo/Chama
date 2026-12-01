@extends('layouts.erp')

@section('title', 'Loan Repayment')

@section('content')

<div class="space-y-6">

    {{-- HEADER CONTROLS ACTION ROW --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-4 rounded-xl shadow border border-gray-100 print:hidden">
        <div>
            <h2 class="text-xl font-bold text-gray-800">
                Record Loan Repayment
            </h2>
            <p class="text-xs text-gray-500 mt-0.5">
                Collect installment amounts, allocate funds across schedules, and update loan balances.
            </p>
        </div>
        
        <div class="flex items-center gap-2">
            <a href="{{ route('loans.repayments') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl border border-gray-300 transition shadow-xs">
                ← Back to Desk
            </a>
        </div>
    </div>

    {{-- SYSTEM RESPONSE NOTIFICATION BANNER STRIPS --}}
    @if(session('success'))
        <div class="p-3 bg-green-50 border border-green-200 text-green-700 text-xs font-bold rounded-xl shadow-xs">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="p-3 bg-red-50 border border-red-200 text-red-700 text-xs font-bold rounded-xl shadow-xs">
            {{ session('error') }}
        </div>
    @endif

    {{-- DUAL WORKSPACE SPLIT GRID CONTAINER --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        
        {{-- LEFT SIDE COLUMN BLOCK: CORE LOAN SUMMARY & PROCESSING ENTRY FORM (TAKES 1 COLUMN) --}}
        <div class="space-y-6 lg:col-span-1">
            
            {{-- LOAN RISK METRICS MATRIX PROFILE CARD --}}
            <div class="bg-white p-4 rounded-xl shadow border border-gray-100 space-y-3">
                <h3 class="font-bold text-gray-700 text-xs uppercase tracking-wider border-b border-gray-50 pb-1.5">
                    Target Account Summary
                </h3>
                
                                <div class="space-y-2 text-xs font-semibold">
                    <div class="flex justify-between items-center">
                        <span class="text-gray-400">Borrower Full Name:</span>
                        <span class="text-gray-800 font-black">{{ $loan->borrower->full_name }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-400">Loan Face Value (Principal):</span>
                        <span class="text-gray-800">KES {{ number_format($loan->amount, 2) }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-400">Interest Component (8%):</span>
                        <span class="text-emerald-700">KES {{ number_format($loan->interest_amount ?? 0, 2) }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-400">Accrued Overdue Fines:</span>
                        <span class="text-amber-600 font-bold">KES {{ number_format($loan->penalty_amount ?? 0, 2) }}</span>
                    </div>
                    <div class="flex justify-between items-center border-t pt-2">
                        <span class="text-gray-400">Outstanding Running Balance:</span>
                        <span class="text-red-600 font-black text-sm">KES {{ number_format($loan->balance, 2) }}</span>
                    </div>
                </div>

            </div>

            {{-- TRANSACTIONS POSTING ENTRY DATA FORM --}}
            <div class="bg-white p-5 rounded-xl shadow border border-gray-100">
                <form action="{{ route('repayments.store') }}" method="POST" class="space-y-4 text-xs font-semibold text-gray-600">
                    @csrf
                    
                    {{-- Hidden input holds target primary link context cleanly --}}
                    <input type="hidden" name="loan_id" value="{{ $loan->id }}">

                    <!-- Field 1: Amount Collected -->
                    <div>
                        <label class="block mb-1.5 text-emerald-700">Repayment Cash Value Collected (KES) *</label>
                        <input type="number" step="0.01" name="amount" required min="0.01" placeholder="e.g. 5000"
                               class="w-full border border-gray-300 rounded-lg p-2 font-bold text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">
                    </div>

                    <!-- Field 2: Payment Dispatch Method Selector -->
                    <div>
                        <label class="block mb-1.5 text-gray-700">Cleared Payment Clearing Method *</label>
                        <select name="payment_method" required class="w-full border border-gray-300 rounded-lg p-2.5 font-bold bg-gray-50 text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">
                            <option value="cash">💵 Cash Handover Treasurer Receipt</option>
                            <option value="mpesa">🟢 M-PESA Direct Mobile Money Reference</option>
                            <option value="bank">🏦 Bank Wire / EFT Account Clearing</option>
                        </select>
                    </div>

                    <!-- Field 3: Transaction Identification String Code -->
                    <div>
                        <label class="block mb-1.5 text-gray-700">Transaction Code / Receipt Reference</label>
                        <input type="text" name="transaction_code" placeholder="Optional M-PESA or Bank code reference..."
                               class="w-full border border-gray-300 rounded-lg p-2 font-medium text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">
                    </div>

                    <!-- Field 4: Transaction Date Stamp Calendar -->
                    <div>
                        <label class="block mb-1.5 text-gray-700">Transaction Posting Date Stamp *</label>
                        <input type="date" name="payment_date" value="{{ now()->toDateString() }}" required
                               class="w-full border border-gray-300 rounded-lg p-2 font-medium text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">
                    </div>

                    <!-- Field 5: Notes Remarks Memo Area -->
                    <div>
                        <label class="block mb-1.5 text-gray-700">Internal Audit Memo / Notes Remarks</label>
                        <textarea name="notes" rows="3" placeholder="Type audit tracking details here..."
                                  class="w-full border border-gray-300 rounded-lg p-2 font-medium text-sm text-gray-800 focus:ring-1 focus:ring-blue-500"></textarea>
                    </div>

                    <!-- Actions Form Trigger Buttons Row -->
                    <div class="pt-2 border-t border-gray-100 flex justify-end gap-2">
                        <button type="submit" class="w-full bg-green-600 hover:bg-green-700 text-white font-bold text-xs p-2.5 rounded-xl shadow-sm transition text-center uppercase tracking-wider">
                            Post Repayment Entry
                        </button>
                    </div>

                </form>
            </div>

        </div>

        {{-- RIGHT SIDE COLUMN BLOCK: PREVIOUS HISTORICAL RECEIPTS DIRECTORY LOG (EXPANDS ACROSS 2 COLUMNS) --}}
        <div class="space-y-3 lg:col-span-2">
            <div class="px-1">
                <h3 class="font-bold text-gray-700 text-sm">Previous Repayments History Log</h3>
                <p class="text-xs text-gray-400">Chronological list of all cleared ledger entries posted against this loan account profile.</p>
            </div>

            <!-- 🔥 INTEGRATED YOUR PREFERRED TABLE FRAMEWORK COMPONENT HERE -->
            <x-chama-table :headers="['Payment Date Stamp', 'Total Amount Recovered', 'Collection Method', 'Clearance Status']">
                @forelse($loan->repayments as $repayment)
                    <tr class="hover:bg-gray-50/50 transition">
                        
                        {{-- POSTING DATE --}}
                        <td class="p-3.5 text-xs text-gray-500 font-mono font-bold">
                            {{ $repayment->payment_date }}
                        </td>

                        {{-- AMOUNT RECOVERED --}}
                        <td class="p-3.5 font-black text-green-600 text-xs">
                            KES {{ number_format($repayment->amount, 2) }}
                        </td>

                        {{-- METHOD UTILITY --}}
                        <td class="p-3.5 text-xs text-gray-700 uppercase font-bold tracking-tight">
                            {{ $repayment->payment_method }}
                        </td>

                        {{-- LIFECYCLE CLEARANCE STATUS BADGES --}}
                        <td class="p-3.5">
                            @if($repayment->status == 'completed')
                                <span class="bg-green-50 text-green-700 border border-green-200 px-2.5 py-0.5 rounded-full text-[10px] font-black tracking-wider">
                                    COMPLETED
                                </span>
                            @else
                                <span class="bg-amber-50 text-amber-700 border border-amber-200 px-2.5 py-0.5 rounded-full text-[10px] font-black tracking-wider">
                                    {{ strtoupper($repayment->payment_status ?? 'PENDING') }}
                                </span>
                            @endif
                        </td>

                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="p-8 text-center text-gray-400 italic font-medium">
                            No repayment transactions ever logged inside this member loan history file yet.
                        </td>
                    </tr>
                @endforelse
            </x-chama-table>

            
        </div>

    </div>

</div>

@endsection
