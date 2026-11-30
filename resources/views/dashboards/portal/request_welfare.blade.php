@extends('layouts.erp')
@section('title', 'Request Social Welfare Claim')
@section('content')
<div class="max-w-2xl mx-auto bg-white p-6 rounded-xl shadow border border-gray-100 space-y-6 animate-fadeIn">
    <div>
        <h2 class="text-lg font-bold text-gray-800">Request Welfare Claim Payout</h2>
        <p class="text-xs text-gray-400 mt-0.5">Submit an application for a social safety net grant allocation. Please ensure supporting documentation is ready for verification by the Secretariat.</p>
    </div>
    <form method="POST" action="{{ route('portal.welfare.store') }}" class="space-y-4 text-xs font-semibold text-gray-700">
        @csrf
        <div>
            <label class="block mb-1 font-bold text-gray-600">Claim Allocation Categorization</label>
            <select name="claim_type" required class="w-full p-2.5 border rounded-lg bg-white">
                <option value="medical_relief">Medical Emergency Allocation</option>
                <option value="bereavement_grant">Family Bereavement Support Grant</option>
                <option value="education_subsidy">Education/School Fees Subsidy Fund</option>
            </select>
        </div>
        <div>
            <label class="block mb-1 font-bold text-gray-600">Required Financial Assistance ({{ $currency }})</label>
            <input type="number" name="amount" required class="w-full p-2.5 border rounded-lg font-mono text-sm" placeholder="e.g. 5000">
        </div>
        <div>
            <label class="block mb-1 font-bold text-gray-600">Explanatory Incident Notes Remarks</label>
            <textarea name="notes" required rows="3" class="w-full p-2.5 border rounded-lg font-medium" placeholder="Provide descriptive details regarding this event request line item..."></textarea>
        </div>
        <div class="flex justify-end gap-2 pt-2">
            <a href="/dashboard" class="bg-gray-100 text-gray-700 font-bold px-4 py-2 rounded-lg hover:bg-gray-200 transition">Cancel</a>
            <button type="submit" class="bg-blue-600 text-white font-bold px-5 py-2 rounded-lg hover:bg-blue-700 transition">Submit Claim File</button>
        </div>
    </form>
</div>
@endsection

