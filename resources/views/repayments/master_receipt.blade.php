@extends('layouts.erp')

@section('title', 'Master Payment Receipt')

@section('content')

{{-- PRINT LAYOUT STYLING INTERCEPTOR --}}
<style>
@media print {
    aside, nav, header, footer, button, a, .print\:hidden { display: none !important; }
    main, .space-y-6, .bg-white, .max-w-3xl { padding: 0 !important; margin: 0 !important; width: 100% !important; box-shadow: none !important; border: none !important; }
    body { background-color: white !important; color: black !important; }
}
</style>

@php
    $finesApplied     = (float) ($repayment->fines_paid ?? 0);
    $interestApplied  = (float) ($repayment->interest_paid ?? 0);
    $principalApplied = (float) ($repayment->principal_paid ?? 0);

    // Fallback for historical repayments recorded before itemized split columns were added
    if (($finesApplied + $interestApplied + $principalApplied) <= 0 && (float) $repayment->amount > 0) {
        $principalApplied = (float) $repayment->amount;
    }
@endphp

<div class="max-w-3xl mx-auto space-y-6 animate-fadeIn">

    <div class="flex items-center justify-between bg-white p-4 rounded-xl shadow border border-gray-100 print:hidden">
        <div class="flex items-center gap-3">
            <a href="{{ route('loans.repayments') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-3.5 py-2 rounded-xl border border-gray-300 transition">
                ← Back to Repayments Desk
            </a>
            <h2 class="text-xs font-bold text-gray-400 uppercase tracking-wider hidden sm:block">Official Repayment Voucher</h2>
        </div>
        <button onclick="window.print()" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs px-4 py-2 rounded-xl shadow-sm transition">
            🖨️ Print Master Receipt
        </button>
    </div>

    <div class="bg-white shadow rounded-xl p-8 border border-gray-100 relative overflow-hidden">
        <div class="absolute top-0 right-0 bg-emerald-600 text-white font-black px-12 py-1 rotate-45 translate-x-10 translate-y-3 uppercase tracking-wider text-[9px]">CLEAR</div>

        {{-- CONFIRMATION HEADER LETTERHEAD --}}
        <div class="flex flex-col sm:flex-row justify-between items-start border-b pb-5 gap-4">
            <div>
                <h1 class="text-xl font-black text-gray-900 tracking-tight">
                    MASTER REPAYMENT VOUCHER
                </h1>
                <p class="text-xs text-gray-400 mt-0.5">
                    Official Itemized Allocation & Settlement Receipt
                </p>
            </div>
            <div class="sm:text-right">
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Receipt Number</p>
                <h2 class="font-mono font-black text-indigo-600 text-sm">
                    {{ $repayment->receipt_number ?? '#RPY-' . str_pad($repayment->id, 5, '0', STR_PAD_LEFT) }}
                </h2>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 mt-6 text-xs text-gray-800 font-semibold border-b pb-6">
            <div class="space-y-1">
                <p class="text-gray-400 uppercase text-[9px] mb-1">Borrower Details</p>
                <p>Member Name: <span class="text-gray-900 font-bold">{{ $repayment->loan->borrower->full_name }}</span></p>
                <p>Loan Ref Link: <span class="font-mono text-gray-600">#LN-{{ str_pad($repayment->loan_id, 5, '0', STR_PAD_LEFT) }}</span></p>
                <p>Account Status: <span class="uppercase font-mono text-indigo-700">{{ $repayment->loan->loan_status }}</span></p>
            </div>
            <div class="space-y-1">
                <p class="text-gray-400 uppercase text-[9px] mb-1">Transaction Details</p>
                <p>Posting Date: <span class="text-gray-900 font-bold">{{ \Carbon\Carbon::parse($repayment->payment_date)->format('d M Y') }}</span></p>
                <p>Payment Method: <span class="uppercase font-mono text-gray-700">{{ $repayment->payment_method }}</span></p>
                <p>Transaction Ref: <span class="uppercase font-mono text-indigo-600 font-bold">{{ $repayment->transaction_code ?? ($repayment->reference_number ?? 'N/A') }}</span></p>
            </div>
        </div>

        {{-- ITEMIZED VOUCHER UTILIZATION BREAKDOWN --}}
        <div class="mt-6 space-y-2">
            <h3 class="font-bold text-gray-400 uppercase tracking-wider text-[10px]">This Voucher Cash Allocation Breakdown</h3>
            <table class="w-full text-xs text-left border-collapse border border-gray-200">
                <thead>
                    <tr class="bg-gray-50 font-bold text-gray-600 border-b border-gray-200">
                        <th class="p-2.5 border border-gray-200">Allocation Bucket (Priority Order)</th>
                        <th class="p-2.5 border border-gray-200">Ledger Treatment</th>
                        <th class="p-2.5 border border-gray-200 text-right">Amount Applied ({{ $currencyBase }})</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr>
                        <td class="p-2.5 border border-gray-200 font-semibold text-gray-800">1. Overdue Fines &amp; Penalties</td>
                        <td class="p-2.5 border border-gray-200 text-gray-500">Arrears Penalty Recovery</td>
                        <td class="p-2.5 border border-gray-200 text-right font-mono font-bold text-amber-700">
                            {{ $currencyBase }} {{ number_format($finesApplied, 2) }}
                        </td>
                    </tr>
                    <tr>
                        <td class="p-2.5 border border-gray-200 font-semibold text-gray-800">2. Loan Interest Portion</td>
                        <td class="p-2.5 border border-gray-200 text-gray-500">Interest Margin Recovery</td>
                        <td class="p-2.5 border border-gray-200 text-right font-mono font-bold text-emerald-700">
                            {{ $currencyBase }} {{ number_format($interestApplied, 2) }}
                        </td>
                    </tr>
                    <tr>
                        <td class="p-2.5 border border-gray-200 font-semibold text-gray-800">3. Principal Capital Recovered</td>
                        <td class="p-2.5 border border-gray-200 text-gray-500">Loan Reserve Replenishment</td>
                        <td class="p-2.5 border border-gray-200 text-right font-mono font-bold text-teal-700">
                            {{ $currencyBase }} {{ number_format($principalApplied, 2) }}
                        </td>
                    </tr>
                    <tr class="bg-gray-50 font-black">
                        <td colspan="2" class="p-2.5 border border-gray-200 text-gray-800 uppercase text-[11px]">Total Gross Payment Received on This Voucher</td>
                        <td class="p-2.5 border border-gray-200 text-right font-mono text-green-700 text-sm">
                            {{ $currencyBase }} {{ number_format($repayment->amount, 2) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- LIABILITY POSITION BLOCK --}}
        <div class="mt-6 bg-gray-50 border border-gray-200 rounded-xl p-4 space-y-2 text-xs font-semibold">
            <div class="flex justify-between text-gray-600">
                <span>Total Loan Obligation (Incl. Any Fines):</span>
                <span class="font-mono font-bold text-gray-800">
                    {{ $currencyBase }} {{ number_format(($repayment->loan->total_payable ?? 0) + ($repayment->loan->penalty_amount ?? 0), 2) }}
                </span>
            </div>
            <div class="flex justify-between text-gray-600">
                <span>Cumulative Amount Repaid to Date:</span>
                <span class="font-mono font-bold text-emerald-700">
                    {{ $currencyBase }} {{ number_format($repayment->loan->totalRepaid(), 2) }}
                </span>
            </div>
            <div class="flex justify-between text-gray-800 border-t border-gray-200 pt-2">
                <span>Current Remaining Loan Balance:</span>
                <span class="font-mono font-black text-red-600 text-sm">
                    {{ $currencyBase }} {{ number_format($repayment->loan->balance, 2) }}
                </span>
            </div>
        </div>

        {{-- AUDIT FOOTER --}}
        <div class="mt-6 pt-4 border-t border-gray-100 flex justify-between items-center text-[11px] text-gray-500">
            <span>Issued By: <strong class="text-gray-800">{{ auth()->user()->name ?? 'System Officer' }}</strong></span>
            <span class="font-mono">Printed: {{ now()->format('d M Y H:i') }}</span>
        </div>
    </div>
</div>
@endsection
