@extends('layouts.erp')

@section('title', 'Loan Details')

@section('content')

@php
    $canReverseLoan = !in_array($loan->loan_status, ['completed', 'reversed', 'cancelled'], true)
        && !in_array($loan->application_status, ['rejected', 'cancelled', 'reversed'], true)
        && (float) $loan->totalRepaid() <= 0;
    $isDisbursedLoan = !is_null($loan->disbursed_at) || in_array($loan->loan_status, ['active', 'ongoing', 'overdue'], true);
@endphp

<div class="space-y-6">

    <div x-data="{ openReverseModal: false }" class="flex flex-wrap justify-between items-center gap-3">

        <div>
            <div class="flex items-center gap-2">
                <h2 class="text-2xl font-bold text-gray-700">
                    Loan Details
                </h2>
                @if(in_array($loan->loan_status, ['reversed', 'cancelled'], true))
                    <span class="bg-red-100 text-red-700 border border-red-200 text-[10px] font-black px-2 py-0.5 rounded uppercase tracking-wider">
                        {{ strtoupper($loan->loan_status) }}
                    </span>
                @endif
            </div>

            <p class="text-sm text-gray-500">
                Loan #LN-{{ str_pad($loan->id, 5, '0', STR_PAD_LEFT) }}
            </p>
        </div>

        <div class="flex items-center gap-2">
            @if($canReverseLoan)
                @hasanyrole('admin|treasurer')
                    <button type="button"
                            @click="openReverseModal = true"
                            class="bg-red-600 hover:bg-red-700 text-white font-bold text-xs px-4 py-2.5 rounded-lg shadow-xs transition flex items-center gap-1.5">
                        🛑 {{ $isDisbursedLoan ? 'Reverse Disbursed Loan' : 'Cancel Loan' }}
                    </button>
                @endhasanyrole
            @endif

            <a href="{{ route('loans.index') }}"
               class="bg-gray-600 hover:bg-gray-700 text-white font-bold text-xs px-4 py-2.5 rounded-lg transition">
                ← Back
            </a>
        </div>

        {{-- IMMUTABLE LOAN REVERSAL / CANCELLATION MODAL --}}
        @if($canReverseLoan)
            @hasanyrole('admin|treasurer')
                <div x-show="openReverseModal"
                     x-cloak
                     x-transition.opacity
                     class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center bg-black/50 backdrop-blur-2xs p-4">

                    <div @click.away="openReverseModal = false"
                         class="bg-white rounded-2xl border border-gray-100 shadow-2xl w-full max-w-md overflow-hidden text-left font-sans">

                        <div class="p-4 bg-slate-900 text-white flex justify-between items-center font-bold text-xs uppercase tracking-wider">
                            <span>🛑 {{ $isDisbursedLoan ? 'Initiate Disbursed Loan Reversal' : 'Cancel Pre-Disbursement Loan' }}</span>
                            <button type="button" @click="openReverseModal = false" class="text-slate-400 hover:text-white font-bold text-base leading-none">&times;</button>
                        </div>

                        <form method="POST" action="{{ route('loans.reverse', $loan->id) }}" x-data="{ submitting: false }" @submit="submitting = true" class="p-5 space-y-4">
                            @csrf

                            <div class="bg-gray-50 border border-gray-200 p-3 rounded-xl text-[11px] text-gray-600 space-y-1">
                                <div><strong class="text-gray-400">Loan Reference:</strong> #LN-{{ str_pad($loan->id, 5, '0', STR_PAD_LEFT) }}</div>
                                <div><strong class="text-gray-400">Borrower Profile:</strong> {{ $loan->borrower->full_name }}</div>
                                <div><strong class="text-gray-400">Face Value Principal:</strong> KES {{ number_format($loan->amount, 2) }}</div>
                                @if($isDisbursedLoan)
                                    <div><strong class="text-gray-400">Net Cash to Restore to Reserve:</strong> <span class="font-bold text-emerald-700">KES {{ number_format($loan->net_disbursed_amount ?? ($loan->amount - $loan->interest_amount), 2) }}</span></div>
                                @endif
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1">
                                    Mandatory Reversal Rationale *
                                </label>
                                <textarea name="reversal_reason"
                                          rows="3"
                                          required
                                          minlength="10"
                                          placeholder="Explain why this loan is being cancelled or reversed (e.g., allocated to wrong member profile, incorrect principal amount entered)..."
                                          class="w-full text-xs p-2.5 border border-red-200 bg-red-50/10 rounded-lg focus:ring-1 focus:ring-red-500 font-medium"></textarea>
                            </div>

                            <div class="bg-red-50 border border-red-100 p-3 rounded-xl flex items-start gap-2 text-red-900 leading-normal text-[11px]">
                                <span>⚠️</span>
                                <div>
                                    <strong>Immutable Audit Notice:</strong>
                                    @if($isDisbursedLoan)
                                        This will void all installment schedules, zero out the member's loan liability, and post a balanced credit inflow back into the Loan Funding Reserve.
                                    @else
                                        This will permanently cancel the loan prior to disbursement and log your rationale in the central audit trail.
                                    @endif
                                </div>
                            </div>

                            <div class="pt-2 flex justify-end gap-2 text-xs font-bold">
                                <button type="button" @click="openReverseModal = false" class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 text-gray-600 transition">
                                    Close
                                </button>
                                <button type="submit" :disabled="submitting" class="px-5 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg shadow-2xs transition">
                                    <span x-text="submitting ? 'Processing...' : '💾 Confirm Reversal'"></span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @endhasanyrole
        @endif

    </div>

    <!-- SUMMARY -->

    <div class="bg-white rounded-xl shadow p-6">

        <h3 class="font-semibold text-lg mb-4">
            Loan Summary
        </h3>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">

            <div>
                <strong>Borrower</strong><br>
                {{ $loan->borrower->full_name }}
            </div>

            <div>
                <strong>Requested Amount</strong><br>
                KES {{ number_format($loan->requested_amount) }}
            </div>

            <div>
                <strong>Approved Amount</strong><br>
                KES {{ number_format($loan->approved_amount) }}
            </div>

            <div>
                <strong>Interest Rate</strong><br>
                {{ $loan->interest_rate }}%
            </div>

            <div>
                <strong>Duration</strong><br>
                {{ $loan->duration_months }} Months
            </div>

            <div>
                <strong>Credit Score</strong><br>
                {{ $loan->credit_score }}
            </div>

            <div>
                <strong>Application Status</strong><br>
                {{ strtoupper($loan->application_status) }}
            </div>

            <div>
                <strong>Loan Status</strong><br>
                {{ strtoupper($loan->loan_status) }}
            </div>

            {{-- CREDIT ENGINE RECOMMENDATION BADGE --}}
            <div class="mt-2 flex items-center gap-2">
                <span class="text-gray-400 uppercase text-[9px] font-bold tracking-wide">System Recommendation:</span>
                @if(($loan->system_recommendation ?? '') === 'auto_approved' || ($loan->credit_score ?? 60) >= 70)
                    <span class="bg-green-50 text-green-700 border border-green-200 font-black text-[9px] px-2 py-0.5 rounded uppercase tracking-wider">
                        🛡️ PASSED - EXCELLENT (Score: {{ $loan->credit_score ?? '80' }})
                    </span>
                @elseif(($loan->system_recommendation ?? '') === 'under_review')
                    <span class="bg-amber-50 text-amber-700 border border-amber-200 font-black text-[9px] px-2 py-0.5 rounded uppercase tracking-wider">
                        ⏳ VETTING REQUIRED (Score: {{ $loan->credit_score ?? '55' }})
                    </span>
                @else
                    <span class="bg-red-50 text-red-700 border border-red-200 font-black text-[9px] px-2 py-0.5 rounded uppercase tracking-wider animate-pulse">
                        ❌ HIGH RISK WARNING (Score: {{ $loan->credit_score ?? '35' }})
                    </span>
                @endif
            </div>

        </div>

    </div>

    <!-- FINANCIALS -->

    <div class="bg-white rounded-xl shadow p-6">

        <h3 class="font-semibold text-lg mb-4">
            Financial Summary
        </h3>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">

            <div>
                <strong>Principal</strong><br>
                KES {{ number_format($loan->principal_amount) }}
            </div>

            <div>
                <strong>Interest</strong><br>
                KES {{ number_format($loan->interest_amount) }}
            </div>

            <div>
                <strong>Total Payable</strong><br>
                KES {{ number_format($loan->total_payable) }}
            </div>

            <div>
                <strong>Balance</strong><br>
                KES {{ number_format($loan->balance, 2) }}
            </div>

        </div>

    </div>

    <div class="bg-white rounded-xl shadow p-6">

        <h3 class="font-semibold text-lg mb-4">
            Loan Timeline
        </h3>

        <div class="space-y-3">

            <div>
                <strong>Applied:</strong>
                {{ \Carbon\Carbon::parse($loan->loan_date)->format('d M Y H:i') }}
            </div>

            <div>
                <strong>Approved:</strong>

                @if($loan->approved_at)
                    {{ \Carbon\Carbon::parse($loan->approved_at)->format('d M Y H:i') }}
                @else
                    Pending
                @endif
            </div>

            <div>
                <strong>Disbursed:</strong>

                @if($loan->disbursed_at)
                    {{ \Carbon\Carbon::parse($loan->disbursed_at)->format('d M Y H:i') }}
                @else
                    Not Disbursed
                @endif
            </div>

            <div>
                <strong>Due Date:</strong>
                {{ \Carbon\Carbon::parse($loan->due_date)->format('d M Y') }}
            </div>

            <div>
                <strong>Completed:</strong>

                @if($loan->completed_at)
                    {{ \Carbon\Carbon::parse($loan->completed_at)->format('d M Y') }}
                @else
                    Open
                @endif
            </div>

        </div>

    </div>

    <!-- REPAYMENTS -->

    <div class="space-y-3">
        <div class="px-1">
            <h3 class="font-bold text-gray-700 text-sm">Member Recovery Collections Ledger</h3>
            <p class="text-xs text-gray-400">Chronological confirmation logs of all individual repayment entries cleared against this portfolio debt asset balance.</p>
        </div>

        <x-chama-table :headers="['Date Processed', 'Transaction Method Code', 'Amount Settled Paid', 'Outstanding Balance Position', 'Voucher Receipt Document']">
            @forelse($loan->repayments as $repayment)
                <tr class="hover:bg-gray-50/50 transition font-medium text-xs text-gray-700">
                    
                    <td class="p-3.5 font-mono text-gray-400 font-bold">
                        {{ \Carbon\Carbon::parse($repayment->payment_date)->format('d M Y') }}
                    </td>

                    <td class="p-3.5 font-mono uppercase font-black text-gray-600">
                        {{ $repayment->payment_method ?? 'CASH/MPESA' }}
                    </td>

                    <td class="p-3.5 font-black text-emerald-600 font-mono">
                        + KES {{ number_format($repayment->amount, 2) }}
                    </td>

                    <td class="p-3.5 font-black text-red-600 font-mono">
                        KES {{ number_format($repayment->balance_after ?? max(0, $loan->total_payable - $loan->repayments->where('created_at', '<=', $repayment->created_at)->sum('amount')), 2) }}
                    </td>

                    <td class="p-3.5">
                        <a href="{{ route('repayments.master_receipt', $repayment->id) }}"
                           class="inline-flex items-center gap-1 bg-indigo-50 text-indigo-700 border border-indigo-200 hover:bg-indigo-100 font-black px-2.5 py-1 rounded-md transition shadow-xs text-[10px] uppercase tracking-wide">
                            🧾 #{{ $repayment->receipt_no ?? 'RPY-' . str_pad($repayment->id, 5, '0', STR_PAD_LEFT) }}
                        </a>
                    </td>

                </tr>
            @empty
                <tr>
                    <td colspan="5" class="p-8 text-center text-gray-400 italic font-medium">
                        No individual repayment entries posted against this active loan lifecycle record yet.
                    </td>
                </tr>
            @endforelse
        </x-chama-table>
    </div>

    <div class="bg-white rounded-xl shadow">

        <div class="p-4 border-b">
            <h3 class="font-semibold">
                Repayment Schedule
            </h3>
        </div>

        <table class="w-full text-sm">

            <thead class="bg-gray-100">

                <tr>
                    <th class="px-4 py-3 text-left">
                        Installment
                    </th>
                    <th class="px-4 py-3 text-left">
                        Due Date
                    </th>
                    <th class="px-4 py-3 text-left">
                        Amount
                    </th>
                    <th class="px-4 py-3 text-left">
                        Status
                    </th>
                </tr>

            </thead>

            <tbody>

            @foreach($loan->schedules as $schedule)

                <tr class="border-b">

                    <td class="px-4 py-3">
                        {{ $schedule->installment_number }}
                    </td>

                    <td class="px-4 py-3">
                        {{ \Carbon\Carbon::parse($schedule->due_date)->format('d M Y') }}
                    </td>

                    <td class="px-4 py-3">
                        KES {{ number_format($schedule->installment_amount) }}
                    </td>

                    <td class="px-4 py-3">
                        <span class="px-3 py-1 rounded-full text-xs bg-gray-100">
                            {{ strtoupper($schedule->status) }}
                        </span>
                    </td>

                </tr>

            @endforeach

            </tbody>

        </table>

    </div>

    <div class="bg-white rounded-xl shadow p-6">

        <h3 class="font-semibold text-lg mb-4">
            Portfolio Health
        </h3>

        <div class="grid grid-cols-5 gap-4">

            <div>
                <p class="text-gray-500 text-sm">
                    Credit Score
                </p>

                <h4 class="font-bold text-xl">
                    {{ $loan->credit_score }}
                </h4>
            </div>

            <div>
                <p class="text-gray-500 text-sm">
                    Penalty
                </p>

                <h4 class="font-bold text-xl text-red-600">
                    KES {{ number_format($loan->penalty_amount) }}
                </h4>
            </div>

            <div>
                <p class="text-gray-500 text-sm">
                    Repaid
                </p>

                <h4 class="font-bold text-xl text-green-600">
                    KES {{ number_format($loan->totalRepaid()) }}
                </h4>
            </div>

            <div>
                <p class="text-gray-500 text-sm">
                    Outstanding
                </p>

                <h4 class="font-bold text-xl text-orange-600">
                    KES {{ number_format($loan->balance) }}
                </h4>
            </div>

            <div>
                <p class="text-gray-500 text-sm">
                    Health
                </p>

                <h4 class="font-bold text-xl">

                    @if($loan->healthStatus() === 'performing')
                        <span class="text-green-600">
                            PERFORMING
                        </span>
                    @elseif($loan->healthStatus() === 'watchlist')
                        <span class="text-yellow-600">
                            WATCHLIST
                        </span>
                    @elseif($loan->healthStatus() === 'non_performing')
                        <span class="text-red-600">
                            NON-PERFORMING
                        </span>
                    @else
                        <span class="text-blue-600">
                            HEALTHY
                        </span>
                    @endif

                </h4>
            </div>

        </div>

    </div>

    <div class="bg-white rounded-xl shadow p-6">

        <h3 class="font-semibold text-lg mb-4">
            Audit Trail
        </h3>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-xs font-semibold p-4 bg-gray-50 border rounded-xl">
            
            <!-- Application Stage -->
            <div>
                <span class="text-gray-400 block uppercase text-[9px] font-bold tracking-wide">Applied By</span>
                <span class="text-gray-900 font-bold">👤 {{ $loan->borrower->full_name ?? 'Member' }}</span>
            </div>

            <!-- Approval Stage -->
            <div>
                <span class="text-gray-400 block uppercase text-[9px] font-bold tracking-wide">Approved By</span>
                <span class="text-gray-900 font-black">
                    @if($loan->application_status === 'approved')
                        👤 {{ $loan->reviewer->name ?? \App\Models\User::find($loan->reviewed_by)->name ?? 'Committee Board' }}
                    @else
                        <span class="text-gray-400 italic">Pending Audit</span>
                    @endif
                </span>
                <span class="block text-[10px] text-gray-400 mt-0.5 font-mono">
                    📅 {{ $loan->reviewed_at ? \Carbon\Carbon::parse($loan->reviewed_at)->format('d M Y H:i') : '-' }}
                </span>
            </div>

            <!-- Disbursement Stage -->
            <div>
                <span class="text-gray-400 block uppercase text-[9px] font-bold tracking-wide">Disbursed By</span>
                <span class="text-gray-900 font-bold">
                    {{ $loan->disbursedBy->name ?? \App\Models\User::find($loan->disbursed_by)->name ?? '-' }}
                </span>
                <span class="block text-[10px] text-gray-400 mt-0.5 font-mono">
                    📅 {{ $loan->disbursed_at ? \Carbon\Carbon::parse($loan->disbursed_at)->format('d M Y') : '-' }}
                </span>
            </div>

            @php
                $voidHistory = $loan->histories->whereIn('event', ['loan_reversed', 'loan_cancelled'])->first();
            @endphp

            @if($voidHistory)
                <!-- Cancellation / Reversal Stage -->
                <div>
                    <span class="text-red-500 block uppercase text-[9px] font-bold tracking-wide">
                        {{ $voidHistory->event === 'loan_reversed' ? 'Reversed By' : 'Cancelled By' }}
                    </span>
                    <span class="text-gray-900 font-bold">
                        👤 {{ $voidHistory->user->name ?? 'System Officer' }}
                    </span>
                    <span class="block text-[10px] text-gray-400 mt-0.5 font-mono">
                        📅 {{ $voidHistory->created_at->format('d M Y H:i') }}
                    </span>
                </div>
            @endif

        </div>


        </div>

    </div>

    <!-- EVENT TIMELINE -->

    <div class="bg-white rounded-xl shadow p-6">

        <h3 class="font-semibold text-lg mb-4">
            Activity Timeline
        </h3>

        @if($loan->histories->count())

            <div class="space-y-4">

                @foreach($loan->histories as $history)

                    <div class="border-l-4 border-blue-500 pl-4">

                        <div class="font-medium text-gray-800">
                            {{ ucwords(str_replace('_', ' ', $history->event)) }}
                        </div>

                        <div class="text-sm text-gray-600">
                            {{ $history->description }}
                        </div>

                        <div class="text-xs text-gray-400">
                            {{ $history->created_at->format('d M Y H:i') }}
                        </div>

                    </div>

                @endforeach

            </div>

        @else

            <p class="text-gray-500">
                No timeline activity recorded.
            </p>

        @endif

    </div>

</div>

@endsection
