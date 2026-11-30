@extends('layouts.erp')

@section('title', 'Amend Contribution Receipt')

@section('content')
<div class="max-w-2xl mx-auto mt-2 space-y-6">

    <!-- TOP NAV HEADER RIBBON -->
    <div class="flex items-center justify-between bg-white p-4 rounded-xl shadow-sm border border-gray-100">
        <div>
            <h2 class="text-lg font-bold text-gray-800">Amend Contribution Receipt</h2>
            <p class="text-xs text-gray-500 mt-0.5">Correcting receipt voucher details for member reference entries.</p>
        </div>
        <a href="{{ route('contributions.master_ledger_report') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl border transition">
            ← Back to Ledger
        </a>
    </div>

    <!-- CORE FORM CARD CONTAINER -->
    <div class="bg-white rounded-xl shadow border border-gray-100 overflow-hidden animate-fadeIn">
        <div class="p-4 bg-slate-900 text-white flex justify-between items-center text-xs font-bold uppercase tracking-wider">
            <span>Modify Voucher #{{ $contribution->receipt_no }}</span>
            <span class="font-mono text-slate-400">ID: {{ $contribution->id }}</span>
        </div>

        <form method="POST" action="{{ route('contributions.update', $contribution->id) }}" class="p-6 space-y-4" x-data="{ submitting: false }" @submit="submitting = true">
            @csrf
            @method('PUT')

            <!-- Lock Profile Name (Readonly to prevent accidental profile switching) -->
            <div>
                <label class="block text-xs font-semibold text-gray-400 mb-1 uppercase tracking-wide">Chama Member Profile Target</label>
                <input type="text" value="👤 {{ $contribution->borrower->firstname }} {{ $contribution->borrower->lastname }}" class="w-full border rounded-lg p-2.5 text-xs bg-gray-50 text-gray-500 font-bold select-none" readonly>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Payment Date Baseline</label>
                    <input type="date" value="{{ $contribution->contribution_date }}" class="w-full border rounded-lg p-2 text-xs bg-gray-50 text-gray-400 font-medium select-none" readonly>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Amended Deposit Size (KES) *</label>
                    <input type="number" name="amount" value="{{ (int)$contribution->amount }}" required class="w-full border border-gray-300 rounded-lg p-2 text-xs focus:ring-blue-500 font-mono font-bold text-gray-800 bg-white shadow-3xs">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Contribution Allocation Type *</label>
                    <select name="type" required class="w-full border border-gray-300 rounded-lg p-2 text-xs focus:ring-blue-500 font-semibold text-gray-700 bg-white">
                        <option value="monthly" {{ $contribution->type === 'monthly' ? 'selected' : '' }}>Monthly Contribution</option>
                        <option value="registration" {{ $contribution->type === 'registration' ? 'selected' : '' }}>New Member Registration</option>
                        <option value="welfare" {{ $contribution->type === 'welfare' ? 'selected' : '' }}>Special Welfare / Harambee Fund</option>
                        <option value="penalty" {{ $contribution->type === 'penalty' ? 'selected' : '' }}>Penalty Resolution Payment</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Transaction Reference M-Pesa Code</label>
                    <input type="text" name="transaction_code" value="{{ $contribution->transaction_code }}" class="w-full border border-gray-300 rounded-lg p-2 text-xs focus:ring-blue-500 font-mono font-bold text-gray-800 uppercase">
                </div>
            </div>

            <!-- MANDATORY SECURITY LOG RATIONALE MEMO -->
            <div>
                <label class="block text-xs font-semibold text-red-700 mb-1 uppercase tracking-wide">Mandatory Modification Rationale Reason *</label>
                <textarea name="notes_amend" rows="3" required placeholder="State exactly why this financial voucher alteration is being processed (e.g., Typo fix by Treasurer)..." class="w-full text-xs p-2.5 border border-red-200 bg-red-50/10 rounded-lg focus:ring-red-500 font-medium shadow-3xs"></textarea>
            </div>

            <!-- Warning Shield Box -->
            <div class="bg-amber-50 border border-amber-100 p-3.5 rounded-xl flex items-start gap-2.5 text-amber-900 leading-normal text-xs">
                <span class="text-base">⚠️</span>
                <div>
                    <strong>Downstream Book Impact Notice:</strong>
                    <p class="text-[10px] text-amber-800 mt-0.5 font-medium">Saving this form will automatically update your ledger histories, adjust Member Investment weights, and recalculate monthly arrears profiles instantly.</p>
                </div>
            </div>

            <!-- Action Button Footer -->
            <div class="border-t pt-4 flex justify-end">
                <button type="submit" :disabled="submitting" class="bg-slate-900 hover:bg-black text-white font-bold text-xs px-6 py-2.5 rounded-xl shadow transition">
                    <span x-text="submitting ? 'Updating Accounts...' : '💾 Save Voucher Corrections'"></span>
                </button>
            </div>
        </form>
    </div>

</div>
@endsection

