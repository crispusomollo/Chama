@extends('layouts.erp')

@section('title', 'Master Payment Receipt')

@section('content')

{{-- PRINT LAYOUT STYLING INTERCEPTOR --}}
<style>
@media print {
    aside, nav, header, footer, button, .print\:hidden { display: none !important; }
    main, .space-y-6, .bg-white, .max-w-3xl { padding: 0 !important; margin: 0 !important; width: 100% !important; box-shadow: none !important; border: none !important; }
    body { background-color: white !important; color: black !important; }
}
</style>

<div class="max-w-3xl mx-auto space-y-6 animate-fadeIn">

    <div class="flex items-center justify-between bg-white p-4 rounded-xl shadow border border-gray-100 print:hidden">
        <h2 class="text-xs font-bold text-gray-400 uppercase tracking-wider">Lump-Sum Payment Token</h2>
        <button onclick="window.print()" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs px-4 py-2 rounded-xl shadow-sm transition">
            🖨️ Print Master Receipt
        </button>
    </div>

    <div class="bg-white shadow rounded-xl p-8 border border-gray-100 relative">
        <div class="absolute top-0 right-0 bg-emerald-600 text-white font-black px-12 py-1 rotate-45 translate-x-10 translate-y-3 uppercase tracking-wider text-[9px]">CLEAR</div>

                {{-- CONFIRMATION HEADER LETTERHEAD (🔥 REFACTORED: CLEAR STRINGS REMOVED) --}}
        <div class="flex flex-col sm:flex-row justify-between items-start border-b pb-5 gap-4">
            <div>
                <h1 class="text-xl font-black text-gray-900 tracking-tight">
                    MASTER REPAYMENT VOUCHER
                </h1>
                <p class="text-xs text-gray-400 mt-0.5">
                    Official Allocation Statement Summary
                </p>
            </div>
            <div class="sm:text-right">
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Receipt Number</p>
                <h2 class="font-mono font-black text-indigo-600 text-sm">
                    #{{ $repayment->receipt_no ?? 'RPY-'.str_pad($repayment->id, 5, '0', STR_PAD_LEFT) }}
                </h2>
            </div>
        </div>


        <div class="grid grid-cols-2 gap-6 mt-6 text-xs text-gray-800 font-semibold border-b pb-6">
            <div>
                <p class="text-gray-400 uppercase text-[9px] mb-1">Borrower Details</p>
                <p>Member Name: <span class="text-gray-900 font-bold">{{ $repayment->loan->borrower->full_name }}</span></p>
                <p>Loan Ref Link: <span class="font-mono text-gray-500">#LN-{{ str_pad($repayment->loan_id, 5, '0', STR_PAD_LEFT) }}</span></p>
            </div>
            <div>
                <p class="text-gray-400 uppercase text-[9px] mb-1">Transaction Details</p>
                <p>Posting Date: <span class="text-gray-900 font-bold">{{ $repayment->payment_date }}</span></p>
                <p>Payment Method: <span class="uppercase font-mono text-gray-700">{{ $repayment->payment_method }}</span></p>
            </div>
        </div>

        {{-- NEW: DETAILED UTILIZATION BREAKDOWN TABLE --}}
        <div class="mt-6 space-y-2">
            <h3 class="font-bold text-gray-400 uppercase tracking-wider text-[10px]">Lump-Sum Cash Utilization Breakdown</h3>
            <table class="w-full text-xs text-left border-collapse border">
                <thead>
                    <tr class="bg-gray-50 font-bold text-gray-600 border-b">
                        <th class="p-2 border">Installment Milestone Target</th>
                        <th class="p-2 border text-right">Scheduled Due Date</th>
                        <th class="p-2 border text-right">Amount Allocated From Lump-Sum</th>
                    </tr>
                </thead>
                                                                                <tbody>
                    @php $hasAllocations = false; @endphp
                    @foreach($repayment->loan->schedules as $schedule)
                        @php
                            if (strtolower($schedule->status) === 'pending') continue;
                            $hasAllocations = true;
                        @endphp
                        <tr class="border-b">
                            <td class="p-2 border font-mono">
                                Installment Milestone #{{ $schedule->installment_number }}
                            </td>
                            <td class="p-2 border text-right font-mono">
                                {{ $schedule->due_date }}
                            </td>
                            {{-- 🔥 DYNAMIC CELL: Displays only your currency code and number amounts --}}
                            <td class="p-2 border text-right font-bold text-green-600 font-mono">
                                {{ $currencyBase }} {{ number_format($schedule->installment_amount, 2) }}
                            </td>
                        </tr>
                    @endforeach

                    @if(!$hasAllocations)
                        <tr>
                            <td colspan="3" class="p-4 text-center italic text-gray-400">
                                This payment transaction has been safely credited toward the principal loan balance.
                            </td>
                        </tr>
                    @endif
                </tbody>



            </table>
        </div>

        {{-- LIABILITY POSITION BLOCK --}}
        <div class="mt-6 bg-gray-50 border rounded-xl p-4 space-y-2 text-xs font-semibold">
            <div class="flex justify-between text-gray-700">
                <span>Total Gross Payment Received:</span>
                <span class="font-black text-green-600 text-sm">{{ $currencyBase }} {{ number_format($repayment->amount, 2) }}</span>
            </div>
            <div class="flex justify-between text-gray-700 border-t pt-2">
                <span>Remaining Loan Debt Liability Standing Balance:</span>
                <span class="font-black text-red-600 text-sm">{{ $currencyBase }} {{ number_format($repayment->loan->balance, 2) }}</span>
            </div>
        </div>
    </div>
</div>
@endsection

