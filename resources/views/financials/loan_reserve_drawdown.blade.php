@extends('layouts.erp')

@section('title', 'Record Reserve Pool Drawdown')

@section('content')
<div class="max-w-2xl mx-auto mt-2 space-y-6">

    <!-- TOP HEADER ACTION BAR -->
    <div class="flex items-center justify-between bg-white p-4 rounded-xl shadow-sm border border-gray-100">
        <div>
            <h2 class="text-lg font-bold text-gray-800">Record Reserve Pool Drawdown</h2>
            <p class="text-xs text-gray-500 mt-0.5">Allocate group net profits out of accumulated interest pools to fund Chama expenses.</p>
        </div>
        <a href="{{ route('ledger.loan_reserve') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl border transition">
            ← Back to Reserves
        </a>
    </div>

    <!-- CORE FORM CARD CONTAINER -->
    <div class="bg-white rounded-xl shadow border border-gray-100 overflow-hidden animate-fadeIn">
        <div class="p-4 bg-slate-900 text-white flex justify-between items-center text-xs font-bold uppercase tracking-wider">
            <span>Initiate Capital Extraction Voucher</span>
            <span class="font-mono text-slate-400">POOL ID: FUND_RESERVE</span>
        </div>

        <form method="POST" action="{{ route('ledger.loan_reserve.drawdown_store') }}" class="p-6 space-y-4" x-data="{ submitting: false }" @submit="submitting = true">
            @csrf

            <!-- Available Liquidity Indicator Box -->
            <div class="bg-slate-50 border p-4 rounded-xl flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Current Verified Pool Liquidity</span>
                    <span class="text-xs text-gray-400 font-medium">Max permissible extraction threshold envelope size.</span>
                </div>
                <h2 class="text-base font-black text-slate-800 font-mono">
                    {{ $currency }} {{ number_format($currentReserveLiquidity, 2) }}
                </h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Drawdown Expense Target / Allocation *</label>
                    <input type="text" name="drawdown_target" required placeholder="e.g. Office Printer, Meeting Venue Hire" class="w-full border border-gray-300 rounded-lg p-2 text-xs focus:ring-blue-500 font-medium text-gray-800">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Extraction Amount ({{ $currency }}) *</label>
                    <input type="number" name="amount" required step="0.01" min="1" max="{{ $currentReserveLiquidity }}" placeholder="e.g. 5000" class="w-full border border-gray-300 rounded-lg p-2 text-xs focus:ring-blue-500 font-mono font-bold text-gray-800">
                </div>
            </div>

            <!-- MANDATORY ALLOCATION MINUTES MEMO -->
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1 uppercase tracking-wide">Board Resolution Minutes Description *</label>
                <textarea name="expense_notes" rows="3" required placeholder="Paste explicit board resolution details or track voucher reference receipts supporting this fund disbursement..." class="w-full text-xs p-2.5 border border-gray-300 rounded-lg focus:ring-blue-500 font-medium shadow-3xs"></textarea>
            </div>

            <!-- Action Button Footer -->
            <div class="border-t pt-4 flex justify-end">
                <button type="submit" :disabled="submitting" class="bg-slate-900 hover:bg-black text-white font-bold text-xs px-6 py-2.5 rounded-xl shadow transition">
                    <span x-text="submitting ? 'Processing Drawdown Outflow...' : '🚀 Execute Capital Extraction'"></span>
                </button>
            </div>
        </form>
    </div>

</div>
@endsection

