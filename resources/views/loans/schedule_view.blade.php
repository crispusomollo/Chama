@extends('layouts.erp')

@section('title', 'Loan Amortization Schedule')

@section('content')
<div class="space-y-6">

    {{-- HEADER CONTROLS ACTION ROW (UNIFORM DESIGN LANGUAGE) --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-4 rounded-xl shadow border border-gray-100 print:hidden">
        <div>
            <h2 class="text-xl font-bold text-gray-800">Loan Amortization Schedule</h2>
            <p class="text-xs text-gray-500 mt-0.5">Chronological payment calendar for member: <span class="font-bold text-indigo-600">{{ $loan->borrower->full_name }}</span></p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('loans.repayments') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl border border-gray-300 transition shadow-xs">
                ← Back to Repayments Desk
            </a>
            <button onclick="window.print()" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs px-4 py-2.5 rounded-xl shadow-sm transition">
                🖨️ Print Schedule
            </button>
        </div>
    </div>

    {{-- DYNAMIC SUMMARY CARDS --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Loan Amount</p>
            <h3 class="text-base font-black text-gray-800 mt-1">KES {{ number_format($loan->amount, 2) }}</h3>
        </div>
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Interest</p>
            <h3 class="text-base font-black text-indigo-600 mt-1">KES {{ number_format($loan->interest_amount, 2) }}</h3>
        </div>
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Total Payable</p>
            <h3 class="text-base font-black text-green-600 mt-1">KES {{ number_format($loan->total_payable, 2) }}</h3>
        </div>
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Monthly Installment</p>
            <h3 class="text-base font-black text-blue-600 mt-1">KES {{ number_format($loan->monthly_installment, 2) }}</h3>
        </div>
    </div>

    {{-- STANDARDIZED REUSABLE COMPONENT TABLE INTERFACE --}}
    <div class="space-y-3">
        <x-chama-table :headers="['Installment No.', 'Due Date', 'Principal Component', 'Interest Component', 'Total Installment Requirement', 'Remaining Balance Owed', 'Compliance Status']">
            {{-- 🔥 FIXED: Changed relationship variable call path loop context to $loan->schedules --}}
            @foreach($loan->schedules as $schedule)
                <tr class="hover:bg-gray-50/50 transition text-xs font-semibold text-gray-700">
                    <td class="p-3.5 font-mono text-gray-400 font-bold"> #{{ $schedule->installment_number }}</td>
                    <td class="p-4.5 font-mono text-slate-800">{{ $schedule->due_date }}</td>
                    <td class="p-3.5 text-gray-600">KES {{ number_format($schedule->principal_amount, 2) }}</td>
                    <td class="p-3.5 text-indigo-500">KES {{ number_format($schedule->interest_amount, 2) }}</td>
                    <td class="p-3.5 text-gray-900 font-black">KES {{ number_format($schedule->installment_amount, 2) }}</td>
                    <td class="p-3.5 text-red-600 font-black">KES {{ number_format($schedule->balance_after, 2) }}</td>
                    <td class="p-3.5">
                        @if(strtolower($schedule->status) === 'paid')
                            <span class="bg-green-50 text-green-700 border border-green-200 px-2.5 py-0.5 rounded-full text-[10px] font-black tracking-wider">PAID</span>
                        @elseif(strtolower($schedule->status) === 'partial')
                            <span class="bg-amber-50 text-amber-700 border border-amber-200 px-2.5 py-0.5 rounded-full text-[10px] font-black tracking-wider">PARTIAL</span>
                        @else
                            <span class="bg-gray-50 text-yellow-600 border border-gray-200 px-2.5 py-0.5 rounded-full text-[10px] font-black tracking-wider uppercase">{{ $schedule->status }}</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-chama-table>
    </div>

</div>
@endsection
