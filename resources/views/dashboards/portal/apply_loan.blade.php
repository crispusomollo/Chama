@extends('layouts.erp')
@section('title', 'Apply for Credit Extension')
@section('content')
<div class="max-w-2xl mx-auto bg-white p-6 rounded-xl shadow border border-gray-100 space-y-6 animate-fadeIn">
    <div>
        <h2 class="text-lg font-bold text-gray-800">Apply for a Loan</h2>
        <p class="text-xs text-gray-400 mt-0.5">Submit your request directly to the credit committee. Upfront interest of {{ $defaultInterestRate ?? 8 }}% is deducted upon disbursement.</p>
    </div>
    <form method="POST" action="{{ route('portal.loans.store') }}" class="space-y-4 text-xs font-semibold text-gray-700"
          x-data="{ amt: 0, rate: {{ $defaultInterestRate ?? 8 }} }">
        @csrf
        <div>
            <label class="block mb-1 font-bold text-gray-600">Loan Face Value Requested ({{ $currency }})</label>
            <input type="number" name="amount" x-model.number="amt" required min="500" class="w-full p-2.5 border rounded-lg font-mono text-sm" placeholder="e.g. 10000">
            <p x-show="amt > 0" class="text-[11px] text-emerald-700 font-mono font-bold mt-1.5">
                Upfront Interest ({{ $defaultInterestRate ?? 8 }}%): {{ $currency }} <span x-text="((amt || 0) * rate / 100).toLocaleString('en-US', {minimumFractionDigits: 2})"></span> |
                Net Cash Disbursed: {{ $currency }} <span x-text="((amt || 0) * (1 - rate / 100)).toLocaleString('en-US', {minimumFractionDigits: 2})"></span>
            </p>
        </div>
        <div>
            <label class="block mb-1 font-bold text-gray-600">Repayment Period (Months — Policy Limit: {{ $defaultTermMonths ?? 1 }})</label>
            <input type="number" name="duration_months" min="1" max="{{ $defaultTermMonths ?? 1 }}" value="{{ $defaultTermMonths ?? 1 }}" required class="w-full p-2.5 border rounded-lg bg-white font-mono">
        </div>
        <div>
            <label class="block mb-1 font-bold text-gray-600">Loan Purpose Statement Memo</label>
            <textarea name="purpose" required rows="3" class="w-full p-2.5 border rounded-lg font-medium" placeholder="Describe the purpose of this loan request..."></textarea>
        </div>
        <div class="flex justify-end gap-2 pt-2">
            <a href="/dashboard" class="bg-gray-100 text-gray-700 font-bold px-4 py-2 rounded-lg hover:bg-gray-200 transition">Cancel</a>
            <button type="submit" class="bg-indigo-600 text-white font-bold px-5 py-2 rounded-lg hover:bg-indigo-700 transition">Submit Application</button>
        </div>
    </form>
</div>
@endsection
