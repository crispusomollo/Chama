@extends('layouts.erp')
@section('title', 'Apply for Credit Extension')
@section('content')
<div class="max-w-2xl mx-auto bg-white p-6 rounded-xl shadow border border-gray-100 space-y-6 animate-fadeIn">
    <div>
        <h2 class="text-lg font-bold text-gray-800">Apply for a Loan</h2>
        <p class="text-xs text-gray-400 mt-0.5">Submit your request directly to the credit committee. Your maximum limit is calculated based on your contribution history and current credit rank score.</p>
    </div>
    <form method="POST" action="{{ route('portal.loans.store') }}" class="space-y-4 text-xs font-semibold text-gray-700">
        @csrf
        <div>
            <label class="block mb-1 font-bold text-gray-600">Requested Principal Amount ({{ $currency }})</label>
            <input type="number" name="amount" required class="w-full p-2.5 border rounded-lg font-mono text-sm" placeholder="e.g. 25000">
        </div>
        <div>
            <label class="block mb-1 font-bold text-gray-600">Repayment Duration Plan</label>
            <select name="duration_months" required class="w-full p-2.5 border rounded-lg bg-white">
                <option value="3">3 Months (Short Term Float)</option>
                <option value="6">6 Months (Standard Amortization)</option>
                <option value="12">12 Months (Maximum Policy Horizon)</option>
            </select>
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

