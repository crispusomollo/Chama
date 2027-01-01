@extends('layouts.erp')

@section('title', 'Financial Policies')

@section('content')
@php
    $activePolicy = $rules->firstWhere('active', 1) ?? \App\Models\SystemRule::where('active', 1)->latest('effective_from')->first();
@endphp

<div class="space-y-6">

    {{-- HEADER CONTROLS ACTION ROW --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-4 rounded-xl shadow border border-gray-100">
        <div>
            <h2 class="text-xl font-bold text-gray-800">
                Financial Policies &amp; System Rules
            </h2>
            <p class="text-xs text-gray-500 mt-0.5">
                Historical timeline registry tracking contribution quotas, borrowing bounds, interest rates, and governance rules.
            </p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('settings.index') }}" 
               class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl border border-gray-300 transition shadow-xs">
                &larr; Back to Settings
            </a>
            
            <a href="{{ route('rules.create') }}"
               class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs px-4 py-2.5 rounded-xl shadow-sm transition">
                + New Policy Set
            </a>
        </div>
    </div>

    {{-- FLASH ALERTS --}}
    @if(session('success'))
        <div class="p-3 bg-green-50 border border-green-200 text-green-700 text-xs font-bold rounded-xl">
            {{ session('success') }}
        </div>
    @endif

    {{-- ACTIVE POLICY EXECUTIVE SPOTLIGHT BANNER --}}
    @if($activePolicy)
        <div class="bg-slate-900 text-white rounded-2xl shadow-sm p-5 border border-slate-800 space-y-4">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 border-b border-slate-800 pb-3.5">
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 text-[10px] font-black px-2.5 py-0.5 rounded-full uppercase tracking-wider">
                        🟢 Currently Enforced Policy
                    </span>
                    <span class="font-mono text-xs font-bold text-indigo-300">
                        #POL-{{ str_pad($activePolicy->id, 3, '0', STR_PAD_LEFT) }}
                    </span>
                    <span class="text-xs text-slate-400">
                        &bull; Effective since <strong class="text-white">{{ \Carbon\Carbon::parse($activePolicy->effective_from)->format('d M Y') }}</strong>
                    </span>
                </div>

                <div class="flex items-center gap-2">
                    <a href="{{ route('rules.show', $activePolicy->id) }}"
                       class="px-3.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold border border-slate-700 transition">
                        👁️ Inspect Dossier
                    </a>
                    <a href="{{ route('rules.edit', $activePolicy->id) }}"
                       class="px-3.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold transition">
                        ✏️ Edit Active Policy
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-xs">
                <div class="bg-slate-800/70 rounded-xl p-3 border border-slate-700/60">
                    <div class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Monthly Contribution</div>
                    <div class="text-base font-mono font-black text-white mt-0.5">KES {{ number_format($activePolicy->monthly_contribution, 2) }}</div>
                    <div class="text-[10px] text-emerald-400 mt-0.5">
                        Shares {{ number_format($activePolicy->shares_allocation, 0) }} + Ins {{ number_format($activePolicy->insurance_allocation, 0) }}
                    </div>
                </div>

                <div class="bg-slate-800/70 rounded-xl p-3 border border-slate-700/60">
                    <div class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Lending &amp; Interest</div>
                    <div class="text-base font-mono font-black text-indigo-300 mt-0.5">{{ number_format($activePolicy->interest_rate, 1) }}% Upfront</div>
                    <div class="text-[10px] text-slate-300 mt-0.5">
                        Max {{ $activePolicy->loan_multiplier ?? 1 }}x Shares &bull; {{ $activePolicy->max_repayment_months ?? 1 }} Mo
                    </div>
                </div>

                <div class="bg-slate-800/70 rounded-xl p-3 border border-slate-700/60">
                    <div class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Arrears &amp; Exit</div>
                    <div class="text-base font-mono font-black text-amber-300 mt-0.5">{{ number_format($activePolicy->overdue_penalty_rate ?? 0, 1) }}% / mo</div>
                    <div class="text-[10px] text-slate-300 mt-0.5">
                        {{ $activePolicy->grace_days ?? 0 }}d Grace &bull; {{ number_format($activePolicy->exit_refund_percentage ?? 70, 0) }}% Exit Refund
                    </div>
                </div>

                <div class="bg-slate-800/70 rounded-xl p-3 border border-slate-700/60">
                    <div class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Governance &amp; Sittings</div>
                    <div class="text-base font-mono font-black text-emerald-300 mt-0.5">{{ $activePolicy->quorum_percentage ?? 50 }}% Quorum</div>
                    <div class="text-[10px] text-slate-300 mt-0.5">
                        Late KES {{ number_format($activePolicy->meeting_lateness_fine ?? 100, 0) }} &bull; Absent KES {{ number_format($activePolicy->meeting_absence_fine ?? 250, 0) }}
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- POLICY TIMELINE REGISTER TABLE --}}
    <div class="space-y-3">
        <x-chama-table :headers="['Effective Milestone', 'Reg. Fee', 'Monthly Target', 'Shares / Insurance', 'Loan Terms', 'Governance', 'Status', 'Action Link']">
            @foreach($rules as $rule)
                <tr class="{{ $rule->active ? 'bg-indigo-50/30' : 'hover:bg-gray-50/50' }} transition">
                    
                    {{-- EFFECTIVE DATE & ID --}}
                    <td class="p-3.5 text-xs">
                        <div class="font-mono font-bold text-gray-900">
                            {{ \Carbon\Carbon::parse($rule->effective_from)->format('d M Y') }}
                        </div>
                        <div class="font-mono text-[10px] text-gray-400">
                            #POL-{{ str_pad($rule->id, 3, '0', STR_PAD_LEFT) }}
                        </div>
                    </td>

                    {{-- REGISTRATION FEE --}}
                    <td class="p-3.5 text-xs font-bold text-indigo-700">
                        KES {{ number_format($rule->registration_fee ?? 1000, 2) }}
                    </td>

                    {{-- MONTHLY CONTRIBUTION TOTAL --}}
                    <td class="p-3.5 text-xs font-extrabold text-gray-800">
                        KES {{ number_format($rule->monthly_contribution, 2) }}
                    </td>

                    {{-- SHARES & INSURANCE SPLIT --}}
                    <td class="p-3.5 text-xs">
                        <div class="font-bold text-green-600">Shares: {{ number_format($rule->shares_allocation, 0) }}</div>
                        <div class="text-[11px] font-semibold text-blue-600">Ins: {{ number_format($rule->insurance_allocation, 0) }}</div>
                    </td>

                    {{-- LOAN INTEREST & MULTIPLIER --}}
                    <td class="p-3.5 text-xs">
                        <div class="font-black text-slate-800">{{ number_format($rule->interest_rate, 1) }}% Int.</div>
                        <div class="text-[11px] text-gray-500">{{ $rule->loan_multiplier ?? 1 }}x Shares</div>
                    </td>

                    {{-- GOVERNANCE QUORUM & FINES --}}
                    <td class="p-3.5 text-xs">
                        <div class="font-bold text-indigo-700">{{ $rule->quorum_percentage ?? 50 }}% Quorum</div>
                        <div class="text-[11px] text-gray-500">
                            {{ number_format($rule->meeting_lateness_fine ?? 100, 0) }} / {{ number_format($rule->meeting_absence_fine ?? 250, 0) }}
                        </div>
                    </td>

                    {{-- STATUS BADGE --}}
                    <td class="p-3.5">
                        @if($rule->active)
                            <span class="bg-green-100 text-green-800 border border-green-200 px-2.5 py-0.5 rounded-full text-[9px] font-black tracking-wider">
                                ACTIVE
                            </span>
                        @else
                            <span class="bg-gray-100 text-gray-500 border border-gray-200 px-2.5 py-0.5 rounded-full text-[9px] font-bold">
                                HISTORICAL
                            </span>
                        @endif
                    </td>

                    {{-- ACTION LINKS --}}
                    <td class="p-3.5 text-right font-bold text-[11px] whitespace-nowrap">
                        <div class="inline-flex items-center gap-2.5">
                            <a href="{{ route('rules.show', $rule->id) }}"
                               class="text-indigo-600 hover:text-indigo-800 hover:underline transition">
                                👁️ View
                            </a>
                            <span class="text-gray-300">|</span>
                            <a href="{{ route('rules.edit', $rule) }}"
                               class="text-blue-600 hover:underline transition">
                                Edit &rarr;
                            </a>
                        </div>
                    </td>

                </tr>
            @endforeach
        </x-chama-table>
    </div>

    {{-- PAGINATION --}}
    <div class="pt-1">
        {{ $rules->links() }}
    </div>

</div>
@endsection
