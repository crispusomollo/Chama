@extends('layouts.erp')

@section('title', 'Payment Receipt')

@section('content')

{{-- PRINT WORKFLOW STYLE INTERCEPTOR LAYER --}}
<style>
@media print {
    aside, nav, header, footer, button, .print\:hidden, .pt-5 {
        display: none !important;
    }
    main, .space-y-6, .bg-white, .max-w-3xl {
        padding: 0 !important;
        margin: 0 !important;
        width: 100% !important;
        box-shadow: none !important;
        border: none !important;
    }
    body { background-color: white !important; color: black !important; }
}
</style>

<div class="max-w-3xl mx-auto space-y-6 animate-fadeIn">

    {{-- TOP UTILITY HEADER STRIP ROW --}}
    <div class="flex items-center justify-between bg-white p-4 rounded-xl shadow border border-gray-100 print:hidden">
        <h2 class="text-xs font-bold text-gray-400 uppercase tracking-wider">Transaction Voucher View</h2>
        <a href="{{ route('repayments.show', $repayment->loan_id) }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl border border-gray-300 transition shadow-xs">
            ← Return to History Statement
        </a>
    </div>

    {{-- MASTER CONFIRMATION RECEIPT CONTAINER --}}
    <div class="bg-white shadow rounded-xl p-8 border border-gray-100 relative overflow-hidden">
        
        {{-- DECORATIVE TINT CORNER FLAG --}}
        <div class="absolute top-0 right-0 bg-emerald-600 text-white font-black font-mono px-12 py-1 rotate-45 translate-x-10 translate-y-3 uppercase tracking-wider text-[9px] shadow-sm">
            PAID
        </div>

        {{-- CONFIRMATION HEADER LETTERHEAD --}}
        <div class="flex flex-col sm:flex-row justify-between items-start border-b border-gray-100 pb-5 gap-4">
            <div>
                <h1 class="text-2xl font-black text-gray-900 tracking-tight">
                    LOAN REPAYMENT RECEIPT
                </h1>
                <p class="text-xs text-gray-400 mt-0.5">
                    Official Clearing Acknowledgement Voucher
                </p>
            </div>

            <div class="sm:text-right">
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Receipt Number Reference</p>
                <h2 class="font-mono font-black text-indigo-600 text-sm mt-0.5">
                    {{ $repayment->receipt_number ?? '#RPY-'.str_pad($repayment->id, 5, '0', STR_PAD_LEFT) }}
                </h2>
            </div>
        </div>

        {{-- PARSED COMPREHENSIVE METADATA GRID DETAILS --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6 text-xs border-b border-gray-50 pb-6">
            
            {{-- COLUMN BLOCK 1: BORROWER PROFILE INFORMATION --}}
            <div class="space-y-2">
                <h3 class="font-bold text-gray-400 uppercase tracking-wider text-[10px]">Borrower Profile Accounts</h3>
                <div class="space-y-1.5 font-semibold text-gray-800">
                    <p class="flex justify-between"><span class="text-gray-400 font-normal">Member Name:</span> <span>{{ $repayment->loan->borrower->full_name }}</span></p>
                    <p class="flex justify-between"><span class="text-gray-400 font-normal">Associated Loan Link:</span> <span class="font-mono text-gray-500">#LN-{{ str_pad($repayment->loan_id, 5, '0', STR_PAD_LEFT) }}</span></p>
                    <p class="flex justify-between"><span class="text-gray-400 font-normal">Transaction Date Stamp:</span> <span>{{ $repayment->payment_date }}</span></p>
                </div>
            </div>

            {{-- COLUMN BLOCK 2: TRANSACTION IDENTIFICATION DETAILS --}}
            <div class="space-y-2">
                <h3 class="font-bold text-gray-400 uppercase tracking-wider text-[10px]">Clearance Audit Details</h3>
                <div class="space-y-1.5 font-semibold text-gray-800">
                    <p class="flex justify-between"><span class="text-gray-400 font-normal">System Reference Code:</span> <span class="font-mono text-gray-500">#REF-{{ str_pad($repayment->id, 6, '0', STR_PAD_LEFT) }}</span></p>
                    <p class="flex justify-between"><span class="text-gray-400 font-normal">Used Payment Method:</span> <span class="uppercase font-mono text-gray-700">{{ $repayment->payment_method }}</span></p>
                    <p class="flex justify-between"><span class="text-gray-400 font-normal">External Provider Code:</span> <span class="font-mono text-indigo-600 font-black uppercase">{{ $repayment->transaction_code ?? 'N/A / CASH' }}</span></p>
                </div>
            </div>

        </div>

        {{-- DYNAMIC LEDGER VALUE BALANCING BLOCK SUMMARY --}}
        <div class="mt-6">
            <h3 class="font-bold text-gray-400 uppercase tracking-wider text-[10px] mb-3">Voucher Financial Summary</h3>
            
            <div class="bg-gray-50/80 border border-gray-100 rounded-xl p-4 space-y-2.5 text-xs font-semibold text-gray-700">
                <div class="flex justify-between items-center">
                    <span class="text-gray-500 font-medium">Total Recovered Amount Paid:</span>
                    <span class="font-black text-sm text-green-600">KES {{ number_format($repayment->amount, 2) }}</span>
                </div>

                                <div class="flex justify-between items-center text-[11px] pl-3 text-gray-500">
                    <span>• Principal Recovered:</span>
                    <span class="font-mono text-teal-700 font-bold">KES {{ number_format($repayment->principal_paid ?? 0, 2) }}</span>
                </div>
                <div class="flex justify-between items-center text-[11px] pl-3 text-gray-500">
                    <span>• Interest Collected:</span>
                    <span class="font-mono text-emerald-700 font-bold">KES {{ number_format($repayment->interest_paid ?? 0, 2) }}</span>
                </div>
                <div class="flex justify-between items-center text-[11px] pl-3 text-gray-500">
                    <span>• Fines / Penalties Paid:</span>
                    <span class="font-mono text-amber-700 font-bold">KES {{ number_format($repayment->fines_paid ?? 0, 2) }}</span>
                </div>
                
                <div class="flex justify-between items-center border-t border-gray-200/60 pt-2">
                    <span class="text-gray-500 font-medium">Remaining Portfolio Exposure Balance:</span>
                    <span class="font-black text-sm text-red-600">KES {{ number_format($repayment->loan->balance, 2) }}</span>
                </div>
                
                <div class="flex justify-between items-center border-t border-gray-200/60 pt-2">
                    <span class="text-gray-500 font-medium">Account Current Status Flag:</span>
                    <span class="font-black uppercase text-[10px] tracking-wider bg-slate-200 text-slate-800 px-2 py-0.5 rounded border border-slate-300">
                        {{ $repayment->loan->loan_status }}
                    </span>
                </div>
            </div>
        </div>

        {{-- AUDIT FOOTER LOGGING FIELD --}}
        <div class="mt-8 border-t border-gray-100 pt-4 flex flex-col sm:flex-row justify-between items-center gap-4 text-xs font-semibold">
            <div>
                <p class="text-[10px] text-gray-400 font-bold uppercase tracking-wider">Authorized Posting Officer</p>
                <p class="text-gray-800 font-black mt-0.5">👤 {{ auth()->user()->name }}</p>
            </div>

            <button onclick="window.print()" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs px-5 py-2.5 rounded-xl shadow-sm transition flex items-center gap-1.5 print:hidden">
                🖨️ Print Receipt Copy
            </button>
        </div>

    </div>

</div>

@endsection
