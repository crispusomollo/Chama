@extends('layouts.erp')

@section('title', 'Edit Financial Policy')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">

    {{-- TOP HEADER --}}
    <div class="bg-white p-5 rounded-xl shadow border border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-start gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-amber-50 border border-amber-100 flex items-center justify-center text-xl shrink-0">
                ✏️
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-xl font-bold text-gray-800">Edit Financial Policy Parameters</h2>
                    <span class="font-mono font-black text-xs px-2 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-200">
                        #POL-{{ str_pad($rule->id, 3, '0', STR_PAD_LEFT) }}
                    </span>
                </div>
                <p class="text-xs text-gray-500 mt-0.5">
                    Modifying policy configuration for milestone effective <span class="font-mono font-bold text-indigo-600">{{ optional($rule->effective_from)->format('d M Y') }}</span>
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('rules.show', $rule->id) }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl border border-gray-300 transition shadow-xs">
                &larr; Cancel Adjustments
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="p-3 bg-green-50 border border-green-200 text-green-700 text-xs font-bold rounded-xl">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="p-4 bg-red-50 border border-red-200 text-red-700 text-xs font-bold rounded-xl space-y-1">
            <p>⚠️ Please correct the input errors below:</p>
            <ul class="list-disc list-inside font-medium text-red-600 pl-2">
                @foreach($errors->all() as $error) <li>{{ $error }}</li> @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('rules.update', $rule->id) }}" method="POST"
          x-data="{
              gross: {{ (float) old('monthly_contribution', $rule->monthly_contribution) }},
              shares: {{ (float) old('shares_allocation', $rule->shares_allocation) }},
              insurance: {{ (float) old('insurance_allocation', $rule->insurance_allocation) }},
              rate: {{ (float) old('interest_rate', $rule->interest_rate) }},
              mult: {{ (int) old('loan_multiplier', $rule->loan_multiplier) }},
              grace: {{ (int) old('grace_days', $rule->grace_days) }},
              lateFee: {{ (float) old('penalty_amount', $rule->penalty_amount) }},
              overdueRate: {{ (float) old('overdue_penalty_rate', $rule->overdue_penalty_rate ?? 8.0) }},
              recalcInsurance() {
                  this.insurance = Math.max(0, +(Number(this.gross || 0) - Number(this.shares || 0)).toFixed(2));
              },
              sharesPct() {
                  return this.gross > 0 ? Math.min(100, Math.round((this.shares / this.gross) * 1000) / 10) : 0;
              },
              insurancePct() {
                  return this.gross > 0 ? Math.max(0, Math.round((100 - this.sharesPct()) * 10) / 10) : 0;
              },
              simFace() {
                  return (10000 * Number(this.mult || 1)).toLocaleString();
              },
              simNet() {
                  const face = 10000 * Number(this.mult || 1);
                  return Math.round(face * (1 - (Number(this.rate || 0) / 100))).toLocaleString();
              }
          }"
          class="space-y-6 text-xs font-semibold text-gray-600">
        @csrf
        @method('PUT')

        {{-- ACTIVATION & DEPLOYMENT BANNER --}}
        <div class="bg-slate-900 text-white p-5 rounded-xl shadow grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
            <div>
                <label class="block text-[10px] font-black uppercase tracking-wider text-indigo-300 mb-1.5">
                    Policy Effective Activation Date *
                </label>
                <input type="date" name="effective_from" max="{{ date('Y-m-d') }}" value="{{ old('effective_from', optional($rule->effective_from)->format('Y-m-d')) }}" required
                       class="w-full rounded-lg p-2.5 text-sm font-bold text-gray-900 border-0 focus:ring-2 focus:ring-indigo-400">
            </div>

            <div class="md:col-span-2">
                <label class="block text-[10px] font-black uppercase tracking-wider text-indigo-300 mb-1.5">
                    Active Rule Set Deployment Lifespan Status
                </label>
                <select name="active" class="w-full rounded-lg p-2.5 text-sm font-bold text-gray-900 border-0 focus:ring-2 focus:ring-indigo-400">
                    <option value="1" {{ $rule->active ? 'selected' : '' }}>🟢 Deploy Active Policy (Enforce system limits across forms)</option>
                    <option value="0" {{ !$rule->active ? 'selected' : '' }}>⚪ Deactivate Rule Set (Mark as historical archiving record)</option>
                </select>
            </div>
        </div>

        {{-- 3-DOMAIN POLICY CARDS --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

            {{-- CARD 1: CONTRIBUTIONS & ALLOCATION SPLIT --}}
            <div class="bg-white rounded-xl shadow border border-gray-100 p-5 flex flex-col justify-between space-y-4">
                <div class="space-y-3.5">
                    <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                        <div>
                            <h3 class="font-bold text-gray-800 text-sm">Contributions &amp; Split</h3>
                            <p class="text-[11px] text-gray-400 font-normal">Monthly member savings structure</p>
                        </div>
                        <span class="text-xl">💰</span>
                    </div>

                    <div>
                        <label class="block mb-1 text-indigo-700">New Member Reg. Fee (KES) *</label>
                        <input type="number" step="0.01" min="0" name="registration_fee" value="{{ old('registration_fee', $rule->registration_fee ?? 1000) }}" required
                               class="w-full border border-gray-300 rounded-lg p-2 font-mono font-bold text-sm text-gray-800">
                    </div>

                    <div>
                        <label class="block mb-1 text-gray-700">Gross Monthly Target (KES) *</label>
                        <input type="number" step="0.01" name="monthly_contribution" x-model.number="gross" @input="recalcInsurance()" required min="1"
                               class="w-full border border-gray-300 rounded-lg p-2 font-mono font-bold text-sm text-gray-800">
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block mb-1 text-emerald-700">Shares Token *</label>
                            <input type="number" step="0.01" name="shares_allocation" x-model.number="shares" @input="recalcInsurance()" required min="0"
                                   class="w-full border border-gray-300 rounded-lg p-2 font-mono font-bold text-sm text-emerald-700">
                        </div>
                        <div>
                            <label class="block mb-1 text-blue-700">Insurance Pool *</label>
                            <input type="number" step="0.01" name="insurance_allocation" x-model.number="insurance" required min="0"
                                   class="w-full border border-gray-300 rounded-lg p-2 font-mono font-bold text-sm text-blue-700 bg-blue-50/30">
                        </div>
                    </div>
                </div>

                {{-- Live Allocation Bar --}}
                <div class="pt-3 border-t border-gray-100 space-y-1.5">
                    <div class="flex justify-between text-[10px] font-bold text-gray-500">
                        <span>Shares (<span x-text="sharesPct()"></span>%)</span>
                        <span>Insurance (<span x-text="insurancePct()"></span>%)</span>
                    </div>
                    <div class="w-full h-2.5 bg-blue-100 rounded-full overflow-hidden flex">
                        <div class="bg-emerald-500 h-full transition-all" :style="'width: ' + sharesPct() + '%'"></div>
                        <div class="bg-blue-500 h-full transition-all" :style="'width: ' + insurancePct() + '%'"></div>
                    </div>
                </div>
            </div>

            {{-- CARD 2: CREDIT & LOAN TERMS --}}
            <div class="bg-white rounded-xl shadow border border-gray-100 p-5 flex flex-col justify-between space-y-4">
                <div class="space-y-3.5">
                    <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                        <div>
                            <h3 class="font-bold text-gray-800 text-sm">Credit &amp; Loan Terms</h3>
                            <p class="text-[11px] text-gray-400 font-normal">Borrowing limits &amp; pricing rules</p>
                        </div>
                        <span class="text-xl">🏦</span>
                    </div>

                    <div>
                        <label class="block mb-1 text-gray-700">Upfront Interest Rate (%) *</label>
                        <input type="number" step="0.1" name="interest_rate" x-model.number="rate" required min="0"
                               class="w-full border border-gray-300 rounded-lg p-2 font-mono font-bold text-sm text-indigo-700">
                    </div>

                    <div>
                        <label class="block mb-1 text-gray-700">Borrowing Savings Multiplier *</label>
                        <input type="number" name="loan_multiplier" x-model.number="mult" required min="1"
                               class="w-full border border-gray-300 rounded-lg p-2 font-mono font-bold text-sm text-gray-800">
                    </div>

                    <div>
                        <label class="block mb-1 text-gray-700">Max Repayment Period (Months) *</label>
                        <input type="number" name="max_repayment_months" value="{{ old('max_repayment_months', $rule->max_repayment_months) }}" required min="1"
                               class="w-full border border-gray-300 rounded-lg p-2 font-mono font-bold text-sm text-gray-800">
                    </div>
                </div>

                <div class="p-3 bg-indigo-50/70 border border-indigo-100 rounded-xl text-[11px] text-indigo-900 leading-relaxed font-normal">
                    <strong>Live Preview:</strong> A member with <strong>KES 10,000</strong> shares qualifies for up to
                    <strong>KES <span x-text="simFace()"></span></strong> face value
                    (<strong>KES <span x-text="simNet()"></span></strong> net cash).
                </div>
            </div>

            {{-- CARD 3: ARREARS & EXIT RULES --}}
            <div class="bg-white rounded-xl shadow border border-gray-100 p-5 flex flex-col justify-between space-y-4">
                <div class="space-y-3.5">
                    <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                        <div>
                            <h3 class="font-bold text-gray-800 text-sm">Arrears &amp; Exit Rules</h3>
                            <p class="text-[11px] text-gray-400 font-normal">Default deterrents &amp; exit settlement</p>
                        </div>
                        <span class="text-xl">🛡️</span>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block mb-1 text-amber-700">Grace Days *</label>
                            <input type="number" name="grace_days" x-model.number="grace" required min="0"
                                   class="w-full border border-gray-300 rounded-lg p-2 font-mono font-bold text-sm text-gray-800">
                        </div>
                        <div>
                            <label class="block mb-1 text-gray-700">Late Fee (KES) *</label>
                            <input type="number" name="penalty_amount" x-model.number="lateFee" required min="0"
                                   class="w-full border border-gray-300 rounded-lg p-2 font-mono font-bold text-sm text-amber-700">
                        </div>
                    </div>

                    <div>
                        <label class="block mb-1 text-red-700">Overdue Monthly Penalty (% / mo) *</label>
                        <input type="number" step="0.01" name="overdue_penalty_rate" x-model.number="overdueRate" required min="0" max="100"
                               class="w-full border border-red-300 rounded-lg p-2 font-mono font-bold text-sm text-red-700 bg-red-50/10">
                    </div>

                    <div>
                        <label class="block mb-1 text-blue-900 font-bold">Exit Shares Refund Scale (%) *</label>
                        <input type="number" step="0.01" name="exit_refund_percentage" value="{{ old('exit_refund_percentage', $rule->exit_refund_percentage ?? 70.00) }}" required min="0" max="100"
                               class="w-full border border-blue-300 rounded-lg p-2 font-mono font-bold text-sm text-blue-700 bg-blue-50/10">
                    </div>
                </div>

                <div class="p-3 bg-amber-50/70 border border-amber-100 rounded-xl text-[11px] text-amber-900 leading-relaxed font-normal">
                    <strong>Arrears Rule:</strong> Contributions unpaid after <strong><span x-text="grace"></span> days</strong> incur
                    <strong>KES <span x-text="lateFee"></span></strong>; overdue loans compound at <strong><span x-text="overdueRate"></span>%</strong>/mo.
                </div>
            </div>

        </div>

        {{-- CARD 4: GOVERNANCE & SITTINGS RULES --}}
        <div class="bg-white rounded-xl shadow border border-gray-100 p-5 space-y-4">
            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <div>
                    <h3 class="font-bold text-gray-800 text-sm">Governance &amp; Sittings Matrix</h3>
                    <p class="text-[11px] text-gray-400 font-normal">Quorum thresholds &amp; roll-call penalty deterrents</p>
                </div>
                <span class="text-xl">🏛️</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block mb-1.5 text-indigo-700">Sitting Quorum Threshold (%)</label>
                    <input type="number" min="1" max="100" name="quorum_percentage" value="{{ old('quorum_percentage', $rule->quorum_percentage ?? 50) }}"
                           class="w-full border border-gray-300 rounded-lg p-2 font-mono font-bold text-sm text-indigo-700">
                </div>
                <div>
                    <label class="block mb-1.5 text-amber-700">Sitting Lateness Fine (KES)</label>
                    <input type="number" step="0.01" min="0" name="meeting_lateness_fine" value="{{ old('meeting_lateness_fine', $rule->meeting_lateness_fine ?? 100) }}"
                           class="w-full border border-gray-300 rounded-lg p-2 font-mono font-bold text-sm text-amber-700">
                </div>
                <div>
                    <label class="block mb-1.5 text-red-700">Unexcused Absence Fine (KES)</label>
                    <input type="number" step="0.01" min="0" name="meeting_absence_fine" value="{{ old('meeting_absence_fine', $rule->meeting_absence_fine ?? 250) }}"
                           class="w-full border border-gray-300 rounded-lg p-2 font-mono font-bold text-sm text-red-600">
                </div>
            </div>
        </div>

        {{-- CARD 5: INTERNAL EXPLANATION MEMO & SUBMIT --}}
        <div class="bg-white rounded-xl shadow border border-gray-100 p-5 space-y-4">
            <div>
                <label class="block mb-1.5 text-gray-700">Internal Policy Explanation Memo / Modification Reason</label>
                <textarea name="notes" rows="2" class="w-full border border-gray-300 rounded-lg p-2.5 font-medium text-sm text-gray-800">{{ old('notes', $rule->notes) }}</textarea>
            </div>

            <div class="flex items-center justify-end gap-3 pt-2 border-t border-gray-100">
                <a href="{{ route('rules.show', $rule->id) }}" class="px-4 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs transition">
                    Cancel
                </a>
                <button type="submit" class="bg-yellow-600 hover:bg-yellow-700 text-white font-bold text-xs px-6 py-2.5 rounded-xl shadow-sm transition">
                    Update Policy Version Set &amp; Log Audit
                </button>
            </div>
        </div>

    </form>
</div>
@endsection
