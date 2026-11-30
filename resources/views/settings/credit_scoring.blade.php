@extends('layouts.erp')

@section('title', 'Advanced Credit Risk Engine parameters')

@section('content')
<div class="space-y-6 max-w-5xl mx-auto mt-2">

    <!-- 🧭 TOP HEADER ACTION RIBBON BAR -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-5 rounded-xl shadow-sm border border-gray-100 print:hidden">
        <div>
            <h2 class="text-lg font-black text-gray-900 tracking-tight">Institutional Credit Risk Scoring Engine</h2>
            <p class="text-xs text-gray-500 mt-0.5">Configure points baselines, success weights ratios, probation parameters, and default kill-switches used by real-world credit scoring algorithms.</p>
        </div>
        <a href="{{ route('settings.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl border border-gray-300 transition shadow-3xs">
            ← Back to Settings
        </a>
    </div>

    <!-- MAIN FORM SUBMISSION WORKSPACE CONTAINER -->
    <form method="POST" action="{{ route('settings.credit_scoring.update') }}" x-data="{ 
        w_contrib: {{ $configs['scoring_weight_contributions'] ?? 30 }},
        w_repay: {{ $configs['scoring_weight_repayments'] ?? 50 }},
        w_age: {{ $configs['scoring_weight_membership_age'] ?? 20 }},
        submitting: false,
        totalWeight() { return parseInt(this.w_contrib) + parseInt(this.w_repay) + parseInt(this.w_age); }
    }" @submit="if(totalWeight() !== 100) { e.preventDefault(); alert('🛑 Configuration Error: Core Algorithm Weights must sum up to exactly 100%'); return false; } submitting = true">
        @csrf

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <!-- LEFT COLUMN CONTENT AREA (Takes up 2 Columns) -->
            <div class="lg:col-span-2 space-y-6">

                <!-- CARD 1: CORE ALGORITHM ALIGNMENT WEIGHTS (REAL-WORLD CREDIT BUREAUS BALANCE) -->
                <div class="bg-white rounded-xl shadow border border-gray-100 overflow-hidden">
                    <div class="p-4 bg-slate-900 text-white flex justify-between items-center border-b">
                        <h3 class="font-bold text-xs uppercase tracking-wider">Bucket I: Global Risk Component Weights (Total Must = 100%)</h3>
                        <span class="text-[10px] font-mono bg-slate-800 text-blue-400 px-2 py-0.5 rounded border border-slate-700" :class="totalWeight() === 100 ? 'text-green-400 border-green-800' : 'text-red-400 border-red-800'">
                            Live Weight Sum: <span x-text="totalWeight() + '%'"></span>
                        </span>
                    </div>
                    
                    <div class="p-6 grid grid-cols-1 md:grid-cols-3 gap-4 text-xs font-semibold text-gray-600">
                        <!-- Weight 1: Contributions Consistency -->
                        <div class="space-y-1">
                            <label class="block text-gray-700 font-bold">Savings & Contributions Weight (%)</label>
                            <input type="number" name="scoring_weight_contributions" x-model="w_contrib" required min="0" max="100" class="w-full border rounded-lg p-2.5 font-mono font-bold text-gray-800 focus:ring-1 focus:ring-blue-500 bg-gray-50 text-sm">
                            <p class="text-[10px] text-gray-400 font-medium leading-relaxed pt-0.5">Proportional weight given to how consistently the member meets their monthly savings share expectations over time.</p>
                        </div>

                        <!-- Weight 2: Repayments Track Record -->
                        <div class="space-y-1">
                            <label class="block text-gray-700 font-bold">Loan Repayments History Weight (%)</label>
                            <input type="number" name="scoring_weight_repayments" x-model="w_repay" required min="0" max="100" class="w-full border rounded-lg p-2.5 font-mono font-bold text-gray-800 focus:ring-1 focus:ring-blue-500 bg-gray-50 text-sm">
                            <p class="text-[10px] text-gray-400 font-medium leading-relaxed pt-0.5">Real-World FICO Standard: The heaviest weight index. Grades active repayment consistency and completion behavior metrics.</p>
                        </div>

                        <!-- Weight 3: Membership Age Loyalty -->
                        <div class="space-y-1">
                            <label class="block text-gray-700 font-bold">Membership Duration Loyalty Weight (%)</label>
                            <input type="number" name="scoring_weight_membership_age" x-model="w_age" required min="0" max="100" class="w-full border rounded-lg p-2.5 font-mono font-bold text-gray-800 focus:ring-1 focus:ring-blue-500 bg-gray-50 text-sm">
                            <p class="text-[10px] text-gray-400 font-medium leading-relaxed pt-0.5">Account Age Metric: Measures the continuous longevity of a participant's enrollment file inside the chama network.</p>
                        </div>
                    </div>
                </div>

                <!-- CARD 2: REPAYMENT PERFORMANCE GRADIENT SETTINGS (INCREMENTS vs DEDUCTIONS) -->
                <div class="bg-white rounded-xl shadow border border-gray-100 overflow-hidden">
                    <div class="p-4 bg-gray-50 border-b">
                        <h3 class="font-bold text-gray-800 text-xs uppercase tracking-wider">Bucket II: Repayment History Metrics & Delinquency Fines</h3>
                    </div>
                    
                    <div class="p-6 grid grid-cols-1 md:grid-cols-3 gap-4 text-xs font-semibold text-gray-600">
                        <div class="space-y-1">
                            <label class="block text-gray-700 font-bold">Base Starting Anchor (Points)</label>
                            <input type="number" name="scoring_baseline_score" value="{{ $configs['scoring_baseline_score'] ?? '65' }}" required min="0" max="100" class="w-full border rounded-lg p-2.5 font-mono font-bold text-gray-800 focus:ring-1 focus:ring-blue-500">
                            <p class="text-[10px] text-gray-400 font-medium leading-relaxed pt-0.5">The fundamental baseline repayment score value given to members before historical calculations load.</p>
                        </div>

                        <div class="space-y-1">
                            <label class="block text-emerald-800 font-bold">Completed Loan Reward (+ Points)</label>
                            <input type="number" name="scoring_completed_loan_reward" value="{{ $configs['scoring_completed_loan_reward'] ?? '15' }}" required min="0" max="50" class="w-full border border-emerald-200 rounded-lg p-2.5 font-mono font-bold text-green-700 focus:ring-1 focus:ring-emerald-500 bg-emerald-50/20">
                            <p class="text-[10px] text-gray-400 font-medium leading-relaxed pt-0.5">Points added right onto their credit index balance for every distinct loan line item successfully cleared to zero.</p>
                        </div>

                        <div class="space-y-1">
                            <label class="block text-red-800 font-bold">Arrears Penalty Deduction (- Points)</label>
                            <input type="number" name="scoring_overdue_loan_penalty" value="{{ $configs['scoring_overdue_loan_penalty'] ?? '20' }}" required min="0" max="50" class="w-full border border-red-200 rounded-lg p-2.5 font-mono font-bold text-red-700 focus:ring-1 focus:ring-red-500 bg-red-50/20">
                            <p class="text-[10px] text-gray-400 font-medium leading-relaxed pt-0.5">Points subtracted from their credit index score for every distinct loan entry that currently resides in an overdue default status.</p>
                        </div>

                        <!-- space for first time borrower -->

                        
                    </div>
                </div>

                
                <!-- CARD 3: CONTINUOUS LOYALTY AGE & EXPECTATIONS CALENDAR LOOKBACKS -->
                <div class="bg-white rounded-xl shadow border border-gray-100 overflow-hidden">
                    <div class="p-4 bg-gray-50 border-b">
                        <h3 class="font-bold text-gray-800 text-xs uppercase tracking-wider">Bucket III: Loyalty Age Benchmarks & Savings Timelines</h3>
                    </div>
                    
                    <div class="p-6 grid grid-cols-1 md:grid-cols-3 gap-4 text-xs font-semibold text-gray-600">
                        <div class="space-y-1">
                            <label class="block text-gray-700 font-bold">Age Reward Per Month (+)</label>
                            <input type="number" name="scoring_membership_age_reward_per_month" value="{{ $configs['scoring_membership_age_reward_per_month'] ?? '2' }}" required min="0" max="100" class="w-full border rounded-lg p-2.5 font-mono font-bold text-gray-800 focus:ring-1 focus:ring-blue-500">
                            <p class="text-[10px] text-gray-400 font-medium leading-relaxed pt-0.5">Incremental rating points awarded for every month the account file remains registered inside the chama directory.</p>
                        </div>

                        <div class="space-y-1">
                            <label class="block text-gray-700 font-bold">Max Loyalty Point Cap</label>
                            <input type="number" name="scoring_membership_age_max_reward" value="{{ $configs['scoring_membership_age_max_reward'] ?? '20' }}" required min="0" max="100" class="w-full border rounded-lg p-2.5 font-mono font-bold text-gray-800 focus:ring-1 focus:ring-blue-500">
                            <p class="text-[10px] text-gray-400 font-medium leading-relaxed pt-0.5">The upper boundary cap for length-of-membership points. Keeps older records from skewing data algorithms.</p>
                        </div>

                        <div class="space-y-1">
                            <label class="block text-gray-700 font-bold">Savings Lookback (Months)</label>
                            <input type="number" name="scoring_contribution_lookback_months" value="{{ $configs['scoring_contribution_lookback_months'] ?? '12' }}" required min="1" max="60" class="w-full border rounded-lg p-2.5 font-mono font-bold text-gray-800 focus:ring-1 focus:ring-blue-500">
                            <p class="text-[10px] text-gray-400 font-medium leading-relaxed pt-0.5">The chronological time window used by the engine to analyze the member's monthly contribution schedules.</p>
                        </div>
                    </div>
                </div>

            </div> <!-- Closes Left Column Content Div Box -->

            <!-- RIGHT COLUMN SIDE PANEL AREA (Takes up 1 Column) -->
            <div class="lg:col-span-1 space-y-6">
                <div class="bg-white p-5 rounded-xl shadow border border-gray-100 space-y-4">
                    <h4 class="font-bold text-gray-800 text-xs border-b pb-2 uppercase tracking-wide">Hard Blocker Cutoff Guardrails</h4>
                    
                    <div class="space-y-1 bg-slate-50 p-3 rounded-lg border border-slate-200 mb-4">
    <label class="block text-slate-900 font-black uppercase text-[10px] tracking-wider">Scoring Engine Status Switch *</label>
    <select name="scoring_engine_status" required class="w-full text-xs p-2 border border-gray-300 rounded-lg bg-white font-bold focus:ring-1 focus:ring-blue-500 text-gray-700">
        <option value="enabled" {{ ($configs['scoring_engine_status'] ?? 'enabled') === 'enabled' ? 'selected' : '' }}>🟢 scoring engine active (standard vetting)</option>
        <option value="disabled" {{ ($configs['scoring_engine_status'] ?? 'enabled') === 'disabled' ? 'selected' : '' }}>⚠️ scoring engine disabled (bypass risk scoring)</option>
    </select>
    <p class="text-[9px] text-gray-400 leading-normal pt-1 font-medium">
        💡 Board Policy Override: Disabling this parameter forces the system to skip risk points evaluations entirely. Qualifications will rely solely on probation history and savings multiplier ceilings.
    </p>
</div>
                    <!-- Guardrail 1: Minimum Contributions Threshold -->
                    <div class="space-y-1">
                        <label class="block text-gray-700 font-bold">Min Paid Contributions Count</label>
                        <input type="number" name="scoring_min_contributions_threshold" value="{{ $configs['scoring_min_contributions_threshold'] ?? '3' }}" required min="0" max="24" class="w-full border rounded-lg p-2.5 font-mono font-bold text-gray-800 focus:ring-1 focus:ring-blue-500 bg-gray-50">
                        <p class="text-[10px] text-gray-400 font-medium leading-normal pt-0.5">The absolute minimum number of lifetime paid contribution months an account must have before borrowing. Matches your probationary settings.</p>
                    </div>

                    <!-- Guardrail 2: Overdue Kill-Switch -->
                    <div class="space-y-1">
                        <label class="block text-red-900 font-bold">Overdue Kill-Switch Window (Months)</label>
                        <input type="number" name="scoring_defaulter_kill_switch_months" value="{{ $configs['scoring_defaulter_kill_switch_months'] ?? '3' }}" required min="1" max="12" class="w-full border border-red-200 rounded-lg p-2.5 font-mono font-bold text-red-700 focus:ring-1 focus:ring-red-500 bg-red-50/20">
                        <p class="text-[10px] text-gray-400 font-medium leading-normal pt-0.5">The institutional-grade kill switch window. If a member's loan remains in overdue arrears past this time window, their rating score drops to exactly 0.</p>
                    </div>

                    <template x-if="totalWeight() !== 100">
                        <div class="p-3 bg-red-100 border border-red-200 rounded-lg text-[10px] font-black text-red-700 uppercase tracking-wide leading-relaxed shadow-3xs text-center animate-pulse">
                            ⚠️ Weight Balancing Alert:<br>
                            Your Risk Weights sum up to <span x-text="totalWeight() + '%'"></span>. Adjust your inputs to total exactly 100% to activate saving.
                        </div>
                    </template>

                    <template x-if="totalWeight() === 100">
                        <div class="p-3 bg-green-50 border border-green-200 rounded-lg text-[10px] font-black text-green-700 uppercase tracking-wide leading-normal shadow-3xs text-center">
                            ✅ Core Metrics Balanced:<br>
                            System weights sum up to exactly 100%. Form parameters are optimized for deployment.
                        </div>
                    </template>

                    <div class="pt-2 border-t border-gray-50">
                        <button type="submit" :disabled="submitting || totalWeight() !== 100" class="w-full bg-slate-900 hover:bg-black disabled:bg-gray-200 disabled:text-gray-400 text-white font-bold text-xs p-3 rounded-xl shadow transition tracking-wide uppercase">
                            <span x-text="submitting ? 'Recalculating Risk Metrics...' : '💾 Deploy Risk Parameters Matrix'"></span>
                        </button>
                    </div>
                </div>
            </div> <!-- Closes Right Side panel Column Div Box -->
        </div> <!-- Closes Main Parent Split Matrix grid Div Box -->
    </form>
</div>
@endsection
