@extends('layouts.erp')

@section('title', 'Financial Policy Dossier')

@section('content')
@php
    $monthlyTarget = (float) ($rule->monthly_contribution ?? (($rule->shares_allocation ?? 0) + ($rule->insurance_allocation ?? 0)));
    $sharesVal     = (float) ($rule->shares_allocation ?? 0);
    $insuranceVal  = (float) ($rule->insurance_allocation ?? 0);
    $sharesPct     = $monthlyTarget > 0 ? round(($sharesVal / $monthlyTarget) * 100, 1) : 0;
    $insurancePct  = $monthlyTarget > 0 ? round(($insuranceVal / $monthlyTarget) * 100, 1) : 0;
@endphp

<div class="max-w-5xl mx-auto space-y-6">

    {{-- TOP ACTION HEADER --}}
    <div class="bg-white p-5 rounded-xl shadow border border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-start gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-indigo-50 border border-indigo-100 flex items-center justify-center text-xl shrink-0">
                ⚖️
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h2 class="text-xl font-bold text-gray-800">
                        Policy Milestone: {{ \Carbon\Carbon::parse($rule->effective_from)->format('d M Y') }}
                    </h2>
                    @if($rule->active)
                        <span class="bg-emerald-100 text-emerald-800 border border-emerald-200 text-[10px] font-black px-2.5 py-0.5 rounded-full uppercase tracking-wider">
                            🟢 Active Policy
                        </span>
                    @else
                        <span class="bg-gray-100 text-gray-600 border border-gray-200 text-[10px] font-black px-2.5 py-0.5 rounded-full uppercase tracking-wider">
                            Historical Archive
                        </span>
                    @endif
                </div>
                <p class="text-xs text-gray-500 mt-1">
                    Effective Window: <strong class="text-gray-700">{{ \Carbon\Carbon::parse($rule->effective_from)->format('d M Y') }}</strong> &rarr; <strong class="text-gray-700">{{ $effectiveUntil }}</strong>
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('rules.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl border border-gray-300 transition">
                &larr; Back to Policies
            </a>
            <a href="{{ route('rules.edit', $rule->id) }}" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs px-4 py-2.5 rounded-xl shadow-xs transition">
                ✏️ Edit Policy
            </a>
        </div>
    </div>

    {{-- POLICY RATIONALE / GOVERNANCE MEMO BANNER --}}
    <div class="bg-slate-900 text-white p-5 rounded-xl shadow flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="space-y-1">
            <span class="text-[10px] font-black uppercase tracking-widest text-indigo-300 block">
                Internal Policy Explanation Memo / Modification Reason
            </span>
            <p class="text-sm font-medium text-slate-100 leading-relaxed">
                "{{ $rule->notes ?: 'Standard chama financial policy configuration parameters.' }}"
            </p>
        </div>
        <div class="text-left sm:text-right shrink-0 border-t sm:border-t-0 sm:border-l border-slate-700 pt-3 sm:pt-0 sm:pl-5">
            <span class="text-[10px] uppercase tracking-wider text-slate-400 block">Policy Record ID</span>
            <span class="font-mono font-black text-base text-emerald-400">#POL-{{ str_pad($rule->id, 3, '0', STR_PAD_LEFT) }}</span>
        </div>
    </div>

    {{-- 3-DOMAIN POLICY PARAMETER CARDS --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- CARD 1: CONTRIBUTIONS & ALLOCATION SPLIT --}}
        <div class="bg-white rounded-xl shadow border border-gray-100 p-5 flex flex-col justify-between space-y-4">
            <div class="space-y-4">
                <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                    <div>
                        <h3 class="font-bold text-gray-800 text-sm">Contributions &amp; Split</h3>
                        <p class="text-[11px] text-gray-400">Monthly member savings structure</p>
                    </div>
                    <span class="text-xl">💰</span>
                </div>

                <div class="space-y-3 text-xs">
                    <div class="flex justify-between items-center">
                        <span class="text-gray-500">New Member Reg. Fee:</span>
                        <span class="font-mono font-bold text-gray-800">KES {{ number_format($rule->registration_fee ?? 0, 2) }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-500">Gross Monthly Target:</span>
                        <span class="font-mono font-black text-indigo-700 text-sm">KES {{ number_format($monthlyTarget, 2) }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-500">Shares Token Value:</span>
                        <span class="font-mono font-bold text-emerald-700">KES {{ number_format($sharesVal, 2) }} ({{ $sharesPct }}%)</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-500">Insurance Pool Allotment:</span>
                        <span class="font-mono font-bold text-blue-700">KES {{ number_format($insuranceVal, 2) }} ({{ $insurancePct }}%)</span>
                    </div>
                </div>
            </div>

            {{-- Visual Allocation Ratio Bar --}}
            <div class="pt-3 border-t border-gray-100 space-y-1.5">
                <div class="flex justify-between text-[10px] font-bold text-gray-500">
                    <span>Shares ({{ $sharesPct }}%)</span>
                    <span>Insurance ({{ $insurancePct }}%)</span>
                </div>
                <div class="w-full h-2.5 bg-blue-100 rounded-full overflow-hidden flex">
                    <div class="bg-emerald-500 h-full" style="width: {{ $sharesPct }}%"></div>
                    <div class="bg-blue-500 h-full" style="width: {{ $insurancePct }}%"></div>
                </div>
            </div>
        </div>

        {{-- CARD 2: CREDIT & BORROWING RULES --}}
        <div class="bg-white rounded-xl shadow border border-gray-100 p-5 flex flex-col justify-between space-y-4">
            <div class="space-y-4">
                <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                    <div>
                        <h3 class="font-bold text-gray-800 text-sm">Credit &amp; Loan Terms</h3>
                        <p class="text-[11px] text-gray-400">Borrowing limits &amp; pricing rules</p>
                    </div>
                    <span class="text-xl">🏦</span>
                </div>

                <div class="space-y-3 text-xs">
                    <div class="flex justify-between items-center">
                        <span class="text-gray-500">Upfront Interest Rate:</span>
                        <span class="font-mono font-black text-indigo-700 text-sm">{{ number_format($rule->interest_rate ?? 0, 1) }}%</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-500">Borrowing Savings Multiplier:</span>
                        <span class="font-mono font-bold text-gray-800">{{ $rule->loan_multiplier ?? 1 }}x Net Shares</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-500">Max Repayment Period:</span>
                        <span class="font-mono font-bold text-gray-800">{{ $rule->max_repayment_months ?? 1 }} {{ ($rule->max_repayment_months ?? 1) == 1 ? 'Month' : 'Months' }}</span>
                    </div>
                </div>
            </div>

            {{-- Live Example Simulation Box --}}
            <div class="p-3 bg-indigo-50/60 border border-indigo-100 rounded-xl text-[11px] text-indigo-900 leading-relaxed">
                <strong>Quick Illustration:</strong> A member with <strong>KES 10,000</strong> shares qualifies for up to <strong>KES {{ number_format(10000 * ($rule->loan_multiplier ?? 1), 0) }}</strong> face value (<strong>KES {{ number_format(10000 * ($rule->loan_multiplier ?? 1) * (1 - (($rule->interest_rate ?? 0) / 100)), 0) }}</strong> net cash after upfront interest).
            </div>
        </div>

        {{-- CARD 3: PENALTIES, GRACE & EXIT RULES --}}
        <div class="bg-white rounded-xl shadow border border-gray-100 p-5 flex flex-col justify-between space-y-4">
            <div class="space-y-4">
                <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                    <div>
                        <h3 class="font-bold text-gray-800 text-sm">Arrears &amp; Exit Rules</h3>
                        <p class="text-[11px] text-gray-400">Default deterrents &amp; exit settlement</p>
                    </div>
                    <span class="text-xl">🛡️</span>
                </div>

                <div class="space-y-3 text-xs">
                    <div class="flex justify-between items-center">
                        <span class="text-gray-500">Arrears Grace Period:</span>
                        <span class="font-mono font-bold text-gray-800">{{ $rule->grace_days ?? 0 }} Days</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-500">Fixed Late Fee Fallback:</span>
                        <span class="font-mono font-bold text-amber-700">KES {{ number_format($rule->penalty_amount ?? 0, 2) }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-500">Overdue Monthly Penalty:</span>
                        <span class="font-mono font-black text-red-600">{{ number_format($rule->overdue_penalty_rate ?? 0, 1) }}% / mo</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-500">Exit Shares Refund Scale:</span>
                        <span class="font-mono font-bold text-emerald-700">{{ number_format($rule->exit_refund_percentage ?? 100, 0) }}% of Shares</span>
                    </div>
                </div>
            </div>

            <div class="p-3 bg-amber-50/70 border border-amber-100 rounded-xl text-[11px] text-amber-900 leading-relaxed">
                <strong>Arrears Rule:</strong> Contributions unpaid after <strong>{{ $rule->grace_days ?? 0 }} days</strong> incur a <strong>KES {{ number_format($rule->penalty_amount ?? 0, 0) }}</strong> fine; overdue loans compound at <strong>{{ number_format($rule->overdue_penalty_rate ?? 0, 1) }}%</strong> on outstanding balance.
            </div>
        </div>

    </div>

            {{-- CARD 4: GOVERNANCE & SITTINGS RULES --}}
    @php
        $activeMemberCount = \App\Models\Borrower::where('borrower_status', 'active')->count();
        $quorumPctVal      = (int) ($rule->quorum_percentage ?? 50);
        $quorumHeadcount   = max(1, (int) ceil(($activeMemberCount * $quorumPctVal) / 100));
    @endphp
    <div class="bg-white rounded-xl shadow border border-gray-100 p-5 space-y-4">
        <div class="flex items-center justify-between border-b border-gray-100 pb-3">
            <div>
                <h3 class="font-bold text-gray-800 text-sm">Governance &amp; Sittings Rules</h3>
                <p class="text-[11px] text-gray-400">Quorum thresholds &amp; roll-call penalty deterrents</p>
            </div>
            <span class="text-xl">🏛️</span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
            <div class="p-3 rounded-xl bg-gray-50 border border-gray-100 flex justify-between items-center">
                <span class="text-gray-500">Sitting Quorum Threshold:</span>
                <span class="font-mono font-black text-indigo-700">{{ $quorumPctVal }}%</span>
            </div>
            <div class="p-3 rounded-xl bg-gray-50 border border-gray-100 flex justify-between items-center">
                <span class="text-gray-500">Sitting Lateness Fine:</span>
                <span class="font-mono font-bold text-amber-700">KES {{ number_format($rule->meeting_lateness_fine ?? 100, 2) }}</span>
            </div>
            <div class="p-3 rounded-xl bg-gray-50 border border-gray-100 flex justify-between items-center">
                <span class="text-gray-500">Unexcused Absence Fine:</span>
                <span class="font-mono font-black text-red-600">KES {{ number_format($rule->meeting_absence_fine ?? 250, 2) }}</span>
            </div>
        </div>

        <div class="p-3 bg-indigo-50/60 border border-indigo-100 rounded-xl text-[11px] text-indigo-900 leading-relaxed">
            <strong>Quorum Benchmark:</strong> With <strong>{{ $activeMemberCount }}</strong> currently active members, a <strong>{{ $quorumPctVal }}%</strong> threshold requires at least <strong>{{ $quorumHeadcount }} members</strong> present or late to constitute a valid sitting.
        </div>
    </div>


    {{-- POLICY CHANGE AUDIT HISTORY --}}
    <div class="bg-white rounded-xl shadow border border-gray-100 overflow-hidden">
        <div class="p-4 bg-gray-50/80 border-b flex items-center justify-between">
            <div>
                <h3 class="font-bold text-gray-800 text-sm">Policy Revision &amp; Audit Log</h3>
                <p class="text-[11px] text-gray-500 mt-0.5">Chronological record of creation and parameter updates for this policy milestone.</p>
            </div>
            <span class="text-[10px] font-mono text-gray-400">
                Created: {{ $rule->created_at ? \Carbon\Carbon::parse($rule->created_at)->format('d M Y H:i') : '—' }}
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-gray-50 text-gray-500 border-b font-bold">
                    <tr>
                        <th class="px-4 py-2.5">Timestamp</th>
                        <th class="px-4 py-2.5">Officer</th>
                        <th class="px-4 py-2.5">Action</th>
                        <th class="px-4 py-2.5">Audit Details</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($policyLogs as $log)
                        <tr class="hover:bg-gray-50/50">
                            <td class="px-4 py-3 font-mono text-gray-400 whitespace-nowrap">
                                {{ \Carbon\Carbon::parse($log->created_at)->format('d M Y H:i') }}
                            </td>
                            <td class="px-4 py-3 font-semibold text-gray-700 whitespace-nowrap">
                                👤 {{ $log->operator_name }}
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded text-[9px] font-black uppercase bg-slate-100 text-slate-700 border border-slate-200 font-mono">
                                    {{ str_replace('_', ' ', $log->action_slug) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-gray-600">
                                {{ $log->description_memo }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-6 text-center text-gray-400 italic">
                                No modification history entries recorded for this policy milestone yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
