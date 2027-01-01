@extends('layouts.erp')

@section('title', 'Edit Financial Policy')

@section('content')
<div class="space-y-6">

    {{-- HEADER CONTROLS ROW --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-4 rounded-xl shadow border border-gray-100">
        <div>
            <h2 class="text-xl font-bold text-gray-800">Edit Financial Policy Parameters Set</h2>
            <p class="text-xs text-gray-500 mt-0.5">Modifying policy configuration details for the version block targeting: <span class="font-mono font-bold text-indigo-600">{{ optional($rule->effective_from)->format('d M Y') }}</span></p>
        </div>
        <a href="{{ route('rules.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl border border-gray-300 transition shadow-xs">
            ← Cancel Adjustments
        </a>
    </div>

    {{-- SUCCESS RESPONSE STATUS BANNER --}}
    @if(session('success'))
        <div class="p-3 bg-green-50 border border-green-200 text-green-700 text-xs font-bold rounded-xl">{{ session('success') }}</div>
    @endif

    {{-- SYSTEM VALIDATION EXCEPTION ERROR CHIPS --}}
    @if($errors->any())
        <div class="p-4 bg-red-50 border border-red-200 text-red-700 text-xs font-bold rounded-xl space-y-1">
            <p>⚠️ Please correct the input errors below:</p>
            <ul class="list-disc list-inside font-medium text-red-600 pl-2">
                @foreach($errors->all() as $error) <li>{{ $error }}</li> @endforeach
            </ul>
        </div>
    @endif

    {{-- INTERACTIVE EDIT ENTRY WORKSPACE CARD FORM --}}
    <div class="bg-white rounded-xl shadow border border-gray-100 p-6 max-w-3xl">
        <form action="{{ route('rules.update', $rule->id) }}" method="POST"
            x-data="{
                gross: {{ (float) old('monthly_contribution', $rule->monthly_contribution) }},
                shares: {{ (float) old('shares_allocation', $rule->shares_allocation) }},
                insurance: {{ (float) old('insurance_allocation', $rule->insurance_allocation) }},
                recalcInsurance() {
                    this.insurance = Math.max(0, +(Number(this.gross || 0) - Number(this.shares || 0)).toFixed(2));
            }
        }"
        class="space-y-5 text-xs font-semibold text-gray-600">

            @csrf
            @method('PUT')

                     <!-- SECTION A: TIMELINE & CORE MATRIX -->
         <div class="grid grid-cols-1 md:grid-cols-3 gap-4 border-b border-gray-100 pb-4">
             <div>
                 <label class="block mb-1.5 text-gray-700">Policy Effective Activation Date *</label>
                 <input type="date" name="effective_from" max="{{ date('Y-m-d') }}" value="{{ old('effective_from', optional($rule->effective_from)->format('Y-m-d')) }}" required class="w-full border border-gray-300 rounded-lg p-2 font-medium text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">
             </div>
             <div>
                 <label class="block mb-1.5 text-indigo-700">New Member Registration Fee (KES) *</label>
                 <input type="number" step="0.01" min="0" name="registration_fee" value="{{ old('registration_fee', $rule->registration_fee ?? 1000) }}" required class="w-full border border-gray-300 rounded-lg p-2 font-medium text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">
             </div>
             <div>
                 <label class="block mb-1.5 text-gray-700">Gross Monthly Contribution Cap (KES) *</label>
                 <input type="number" step="0.01" name="monthly_contribution" x-model.number="gross" @input="recalcInsurance()" required min="1" class="w-full border border-gray-300 rounded-lg p-2 font-medium text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">
             </div>
         </div>

         <!-- SECTION B: ALLOCATION VALUES BREAKDOWN -->
         <div class="grid grid-cols-1 md:grid-cols-2 gap-4 border-b border-gray-100 pb-4">
             <div>
                 <label class="block mb-1.5 text-green-700">Shares Token Breakdown Value (KES) *</label>
                 <input type="number" step="0.01" name="shares_allocation" x-model.number="shares" @input="recalcInsurance()" required min="0" class="w-full border border-gray-300 rounded-lg p-2 font-medium text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">
             </div>
             <div>
                 <label class="block mb-1.5 text-blue-700">Insurance Pool Allotment Value (KES) * <span class="text-[10px] text-gray-400 font-normal">(Auto-calculated)</span></label>
                 <input type="number" step="0.01" name="insurance_allocation" x-model.number="insurance" required min="0" class="w-full border border-gray-300 rounded-lg p-2 font-medium text-sm text-gray-800 bg-blue-50/20 focus:ring-1 focus:ring-blue-500">
             </div>
         </div>


            <!-- SECTION C: REPAYMENTS & INTERESTS CONTROLS -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 border-b border-gray-100 pb-4">
                <div>
                    <label class="block mb-1.5 text-gray-700">Interest Rate Configuration (%) *</label>
                    <input type="number" step="0.1" name="interest_rate" value="{{ old('interest_rate', $rule->interest_rate) }}" required min="0" class="w-full border border-gray-300 rounded-lg p-2 font-medium text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block mb-1.5 text-gray-700">Borrowing Savings Multiplier *</label>
                    <input type="number" name="loan_multiplier" value="{{ old('loan_multiplier', $rule->loan_multiplier) }}" required min="1" class="w-full border border-gray-300 rounded-lg p-2 font-medium text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block mb-1.5 text-gray-700">Max Repayment Period (Months) *</label>
                    <input type="number" name="max_repayment_months" value="{{ old('max_repayment_months', $rule->max_repayment_months) }}" required min="1" class="w-full border border-gray-300 rounded-lg p-2 font-medium text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">
                </div>
            </div>

            <!-- SECTION D: DEFAULTS & PENALTIES MATRIX -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 border-b border-gray-100 pb-4">
                <div>
                    <label class="block mb-1.5 text-red-700">Overdue Monthly Penalty (% of Principal) *</label>
                    <input type="number" step="0.01" name="overdue_penalty_rate" value="{{ old('overdue_penalty_rate', $rule->overdue_penalty_rate ?? 8.00) }}" required min="0" max="100" class="w-full border border-red-300 rounded-lg p-2 font-bold text-sm text-red-700 bg-red-50/10 focus:ring-1 focus:ring-red-500">
                </div>
                <div>
                    <label class="block mb-1.5 text-gray-700">Fixed Late Fee Fallback (KES) *</label>
                    <input type="number" name="penalty_amount" value="{{ old('penalty_amount', $rule->penalty_amount) }}" required min="0" class="w-full border border-gray-300 rounded-lg p-2 font-medium text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block mb-1.5 text-amber-700">Arrears Grace Period Days *</label>
                    <input type="number" name="grace_days" value="{{ old('grace_days', $rule->grace_days) }}" required min="0" class="w-full border border-gray-300 rounded-lg p-2 font-medium text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block mb-1.5 text-blue-900 font-bold">Exit Shares Refund Scale (%) *</label>
                    <input type="number" name="exit_refund_percentage" value="{{ old('exit_refund_percentage', $rule->exit_refund_percentage ?? 70.00) }}" required min="0" max="100" step="0.01" class="w-full border border-blue-300 rounded-lg p-2 font-bold text-sm text-blue-700 focus:ring-1 focus:ring-blue-500 bg-blue-50/10 font-mono">
                </div>
            </div>

                        <!-- SECTION E: GOVERNANCE & SITTINGS MATRIX -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 border-b border-gray-100 pb-4">
                <div>
                    <label class="block mb-1.5 text-amber-700">Sitting Lateness Fine (KES)</label>
                    <input type="number" step="0.01" min="0" name="meeting_lateness_fine" value="{{ old('meeting_lateness_fine', $rule->meeting_lateness_fine ?? 100) }}" class="w-full border border-gray-300 rounded-lg p-2 font-medium text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block mb-1.5 text-red-700">Sitting Absence Fine (KES)</label>
                    <input type="number" step="0.01" min="0" name="meeting_absence_fine" value="{{ old('meeting_absence_fine', $rule->meeting_absence_fine ?? 250) }}" class="w-full border border-gray-300 rounded-lg p-2 font-medium text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block mb-1.5 text-indigo-700">Sitting Quorum Required (%)</label>
                    <input type="number" min="1" max="100" name="quorum_percentage" value="{{ old('quorum_percentage', $rule->quorum_percentage ?? 50) }}" class="w-full border border-gray-300 rounded-lg p-2 font-medium text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">
                </div>
            </div>


            <!-- STATUS ACTIVE TOGGLE FIELD OPTION -->
            <div>
                <label class="block mb-1.5 text-gray-700">Active Rule Set Deployment Lifespan Status</label>
                <select name="active" class="w-full border border-gray-300 rounded-lg p-2.5 font-semibold bg-gray-50 text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">
                    <option value="1" {{ $rule->active ? 'selected' : '' }}>🟢 Deploy Active Policy (Enforce system limits across forms)</option>
                    <option value="0" {{ !$rule->active ? 'selected' : '' }}>⚪ Deactivate Rule Set (Mark as historical archiving record)</option>
                </select>
            </div>

            <!-- NOTES MESH -->
            <div>
                <label class="block mb-1.5 text-gray-700">Internal Policy Explanation Memo / Modification Reason</label>
                <textarea name="notes" rows="3" class="w-full border border-gray-300 rounded-lg p-2 font-medium text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">{{ old('notes', $rule->notes) }}</textarea>
            </div>

            <!-- ACTION FOOTER BUTTON -->
            <div class="pt-2 flex justify-end">
                <button type="submit" class="bg-yellow-600 hover:bg-yellow-700 text-white font-bold text-xs px-5 py-2.5 rounded-xl shadow-sm transition">
                    Update Policy version Set & Log Audit
                </button>
            </div>

        </form>
    </div>

</div>
@endsection

