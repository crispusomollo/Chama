@extends('layouts.erp')

@section('title', 'New Financial Policy')

@section('content')
<div class="space-y-6">

    {{-- HEADER CONTROLS ROW --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-4 rounded-xl shadow border border-gray-100">
        <div>
            <h2 class="text-xl font-bold text-gray-800">Establish Financial Policy Set</h2>
            <p class="text-xs text-gray-500 mt-0.5">Deploy a new version block of system-wide contribution rates and lending thresholds.</p>
        </div>
        <a href="{{ route('rules.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl border border-gray-300 transition shadow-xs">
            ← Back to Registry
        </a>
    </div>

    {{-- SYSTEM VALIDATION ERROR EXCEPTION ALERT STRIP --}}
    @if($errors->any())
        <div class="p-4 bg-red-50 border border-red-200 text-red-700 text-xs font-bold rounded-xl space-y-1">
            <p>⚠️ Please resolve the following configuration issues:</p>
            <ul class="list-disc list-inside font-medium text-red-600 pl-2">
                @foreach($errors->all() as $error) <li>{{ $error }}</li> @endforeach
            </ul>
        </div>
    @endif

    {{-- INTERACTIVE COMPREHENSIVE INPUT SHEET CARD --}}
    <div class="bg-white rounded-xl shadow border border-gray-100 p-6 max-w-3xl">
        <form action="{{ route('rules.store') }}" method="POST"
            x-data="{
                gross: {{ (float) old('monthly_contribution', 0) }},
                shares: {{ (float) old('shares_allocation', 0) }},
                insurance: {{ (float) old('insurance_allocation', 0) }},
                recalcInsurance() {
                this.insurance = Math.max(0, +(Number(this.gross || 0) - Number(this.shares || 0)).toFixed(2));
            }
        }"
        class="space-y-5 text-xs font-semibold text-gray-600">

            @csrf

        <!-- SECTION A: TIMELINE & CORE MATRIX -->
         <div class="grid grid-cols-1 md:grid-cols-3 gap-4 border-b border-gray-100 pb-4">
             <div>
                 <label class="block mb-1.5 text-gray-700">Policy Effective Activation Date *</label>
                 <input type="date" name="effective_from" max="{{ date('Y-m-d') }}" value="{{ old('effective_from', date('Y-m-d')) }}" required class="w-full border border-gray-300 rounded-lg p-2 font-medium text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">
             </div>
             <div>
                 <label class="block mb-1.5 text-indigo-700">New Member Registration Fee (KES) *</label>
                 <input type="number" step="0.01" min="0" name="registration_fee" value="{{ old('registration_fee', 1000) }}" required placeholder="e.g. 1000" class="w-full border border-gray-300 rounded-lg p-2 font-medium text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">
             </div>
             <div>
                 <label class="block mb-1.5 text-gray-700">Gross Monthly Contribution Cap (KES) *</label>
                 <input type="number" step="0.01" name="monthly_contribution" x-model.number="gross" @input="recalcInsurance()" required min="1" placeholder="e.g. 1300" class="w-full border border-gray-300 rounded-lg p-2 font-medium text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">
             </div>
         </div>

         <!-- SECTION B: ALLOCATION VALUES BREAKDOWN -->
         <div class="grid grid-cols-1 md:grid-cols-2 gap-4 border-b border-gray-100 pb-4">
             <div>
                 <label class="block mb-1.5 text-green-700">Shares Token Breakdown Value (KES) *</label>
                 <input type="number" step="0.01" name="shares_allocation" x-model.number="shares" @input="recalcInsurance()" required min="0" placeholder="e.g. 1000" class="w-full border border-gray-300 rounded-lg p-2 font-medium text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">
             </div>
             <div>
                 <label class="block mb-1.5 text-blue-700">Insurance Pool Allotment Value (KES) * <span class="text-[10px] text-gray-400 font-normal">(Auto-calculated)</span></label>
                 <input type="number" step="0.01" name="insurance_allocation" x-model.number="insurance" required min="0" placeholder="e.g. 300" class="w-full border border-gray-300 rounded-lg p-2 font-medium text-sm text-gray-800 bg-blue-50/20 focus:ring-1 focus:ring-blue-500">
             </div>
         </div>


            <!-- SECTION C: REPAYMENTS & INTERESTS CONTROLS -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 border-b border-gray-100 pb-4">
                <div>
                    <label class="block mb-1.5 text-gray-700">Interest Rate Configuration (%) *</label>
                    <input type="number" step="0.1" name="interest_rate" value="{{ old('interest_rate') }}" required min="0" placeholder="e.g. 8.0" class="w-full border border-gray-300 rounded-lg p-2 font-medium text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block mb-1.5 text-gray-700">Borrowing Savings Multiplier *</label>
                    <input type="number" name="loan_multiplier" value="{{ old('loan_multiplier', 3) }}" required min="1" placeholder="e.g. 3" class="w-full border border-gray-300 rounded-lg p-2 font-medium text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block mb-1.5 text-gray-700">Max Repayment Period (Months) *</label>
                    <input type="number" name="max_repayment_months" value="{{ old('max_repayment_months', 1) }}" required min="1" placeholder="e.g. 1" class="w-full border border-gray-300 rounded-lg p-2 font-medium text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">
                </div>

            </div>

            <!-- SECTION D: DEFAULTS & PENALTIES MATRIX -->
                        <!-- SECTION D: DEFAULTS & PENALTIES MATRIX -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 border-b border-gray-100 pb-4">
                <div>
                    <label class="block mb-1.5 text-red-700">Overdue Monthly Penalty (% of Principal) *</label>
                    <input type="number" step="0.01" name="overdue_penalty_rate" value="{{ old('overdue_penalty_rate', 8.00) }}" required min="0" max="100" class="w-full border border-red-300 rounded-lg p-2 font-bold text-sm text-red-700 bg-red-50/10 focus:ring-1 focus:ring-red-500">
                </div>
                <div>
                    <label class="block mb-1.5 text-gray-700">Fixed Late Fee Fallback (KES) *</label>
                    <input type="number" name="penalty_amount" value="{{ old('penalty_amount', 0) }}" required min="0" placeholder="e.g. 0" class="w-full border border-gray-300 rounded-lg p-2 font-medium text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block mb-1.5 text-amber-700">Arrears Grace Period Days *</label>
                    <input type="number" name="grace_days" value="{{ old('grace_days', 0) }}" required min="0" placeholder="e.g. 0" class="w-full border border-gray-300 rounded-lg p-2 font-medium text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block mb-1.5 text-blue-900 font-bold">Exit Shares Refund Scale (%) *</label>
                    <input type="number" name="exit_refund_percentage" value="{{ old('exit_refund_percentage', 70.00) }}" required min="0" max="100" step="0.01" placeholder="e.g. 70" class="w-full border border-blue-300 rounded-lg p-2 font-bold text-sm text-blue-700 focus:ring-1 focus:ring-blue-500 bg-blue-50/10 font-mono">
                </div>
            </div>


                        <!-- SECTION E: GOVERNANCE & SITTINGS MATRIX -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 border-b border-gray-100 pb-4">
                <div>
                    <label class="block mb-1.5 text-amber-700">Sitting Lateness Fine (KES)</label>
                    <input type="number" step="0.01" min="0" name="meeting_lateness_fine" value="{{ old('meeting_lateness_fine', 100) }}" placeholder="e.g. 100" class="w-full border border-gray-300 rounded-lg p-2 font-medium text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block mb-1.5 text-red-700">Sitting Absence Fine (KES)</label>
                    <input type="number" step="0.01" min="0" name="meeting_absence_fine" value="{{ old('meeting_absence_fine', 250) }}" placeholder="e.g. 250" class="w-full border border-gray-300 rounded-lg p-2 font-medium text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block mb-1.5 text-indigo-700">Sitting Quorum Required (%)</label>
                    <input type="number" min="1" max="100" name="quorum_percentage" value="{{ old('quorum_percentage', 50) }}" placeholder="e.g. 50" class="w-full border border-gray-300 rounded-lg p-2 font-medium text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">
                </div>
            </div>


            <div>
                <label class="block mb-1.5 text-gray-700">Active Rule Set Deployment Lifespan Status</label>
                    <select name="active" class="w-full border border-gray-300 rounded-lg p-2.5 font-semibold bg-gray-50 text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">
                        <option value="1" selected>🟢 Deploy Active Policy (Enforce system limits across forms)</option>
                        <option value="0">⚪ Save as Historical Policy (For past Excel records only)</option>
                    </select>
            </div>





            <!-- NOTES STRINGS -->
            <div>
                <label class="block mb-1.5 text-gray-700">Internal Policy Explanation Memo / Notes</label>
                <textarea name="notes" rows="3" placeholder="Add optional committee details or legal remarks here..." class="w-full border border-gray-300 rounded-lg p-2 font-medium text-sm text-gray-800 focus:ring-1 focus:ring-blue-500">{{ old('notes') }}</textarea>
            </div>

            <!-- ACTION FOOTER BUTTONS -->
            <div class="pt-2 flex justify-end">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs px-5 py-2.5 rounded-xl shadow-sm transition">
                    Deploy Dynamic Financial Policy Set
                </button>
            </div>

        </form>
    </div>

</div>
@endsection

