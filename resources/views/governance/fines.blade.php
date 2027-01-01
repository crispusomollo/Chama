@extends('layouts.erp')

@section('title', 'Governance Attendance Fines Ledger')

@section('content')
<div class="space-y-6">

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="text-xs font-bold uppercase tracking-wider text-amber-600">⚖️ Governance Compliance & Penalties</div>
            <h2 class="text-2xl font-extrabold text-gray-900 mt-1">Attendance Fines & Obligations Ledger</h2>
            <p class="text-xs text-gray-500 mt-0.5">
                Lateness and unexcused absence penalties remain tracked here as member obligations until settled or waived.
            </p>
        </div>

        <a href="{{ route('governance.index') }}"
           class="px-4 py-2.5 rounded-xl bg-gray-100 text-gray-700 text-xs font-bold hover:bg-gray-200 transition">
            &larr; Back to Governance Hub
        </a>
    </div>

    {{-- SUMMARY CARDS --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm">
            <div class="text-xs font-bold uppercase text-gray-400">Total Fines Assessed</div>
            <div class="text-2xl font-extrabold text-gray-900 mt-1">{{ $currency }} {{ number_format($totalAssessed, 2) }}</div>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-emerald-100 shadow-sm">
            <div class="text-xs font-bold uppercase text-emerald-600">Total Settled to Vault</div>
            <div class="text-2xl font-extrabold text-emerald-700 mt-1">{{ $currency }} {{ number_format($totalCollected, 2) }}</div>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-amber-100 shadow-sm">
            <div class="text-xs font-bold uppercase text-amber-600">Outstanding Unpaid Obligations</div>
            <div class="text-2xl font-extrabold text-amber-700 mt-1">{{ $currency }} {{ number_format($totalOutstanding, 2) }}</div>
        </div>
    </div>

    {{-- FILTER BAR --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4">
        <form method="GET" action="{{ route('governance.fines.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search member name or phone..."
                   class="md:col-span-2 rounded-xl border-gray-200 text-xs">

            <select name="fine_status" class="rounded-xl border-gray-200 text-xs">
                <option value="unpaid" {{ request('fine_status', 'unpaid') === 'unpaid' ? 'selected' : '' }}>Unpaid / Partial</option>
                <option value="paid" {{ request('fine_status') === 'paid' ? 'selected' : '' }}>Paid / Settled</option>
                <option value="waived" {{ request('fine_status') === 'waived' ? 'selected' : '' }}>Waived</option>
                <option value="ALL" {{ request('fine_status') === 'ALL' ? 'selected' : '' }}>All Records</option>
            </select>

            <button type="submit" class="bg-gray-900 text-white text-xs font-bold rounded-xl px-4 py-2 hover:bg-gray-800">
                Filter Fines
            </button>
        </form>
    </div>

    {{-- FINES TABLE --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-100 text-xs">
                <thead class="bg-gray-50 text-gray-500 uppercase font-bold">
                    <tr>
                        <th class="px-4 py-3 text-left">Member</th>
                        <th class="px-4 py-3 text-left">Sitting</th>
                        <th class="px-4 py-3 text-center">Infraction</th>
                        <th class="px-4 py-3 text-right">Assessed</th>
                        <th class="px-4 py-3 text-right">Paid</th>
                        <th class="px-4 py-3 text-right">Balance Due</th>
                        <th class="px-4 py-3 text-center">Status / Receipt</th>
                        <th class="px-4 py-3 text-right">Settlement Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($fines as $fine)
                        <tr x-data="{ settleOpen: false, waiveOpen: false }">
                            <td class="px-4 py-3.5 font-bold text-gray-900">
                                {{ $fine->borrower?->full_name }}
                                <div class="text-[11px] font-normal text-gray-400">{{ $fine->borrower?->contact_no }}</div>
                            </td>

                            <td class="px-4 py-3.5">
                                <a href="{{ route('governance.show', $fine->meeting_id) }}" class="font-bold text-indigo-600 hover:underline">
                                    {{ $fine->meeting?->sitting_number }}
                                </a>
                                <div class="text-[11px] text-gray-400">{{ $fine->meeting?->meeting_date?->format('d M Y') }}</div>
                            </td>

                            <td class="px-4 py-3.5 text-center uppercase font-bold">
                                <span class="px-2 py-0.5 rounded-full text-[10px] {{ $fine->status === 'late' ? 'bg-amber-100 text-amber-800' : 'bg-red-100 text-red-700' }}">
                                    {{ $fine->status }}
                                </span>
                            </td>

                                                        <td class="px-4 py-3.5 text-right font-semibold">{{ number_format($fine->fine_amount, 2) }}</td>
                            <td class="px-4 py-3.5 text-right text-emerald-700 font-semibold">{{ number_format($fine->fine_paid, 2) }}</td>
                            <td class="px-4 py-3.5 text-right font-extrabold {{ $fine->fine_status === 'waived' ? 'text-gray-400' : 'text-gray-900' }}">
                                {{ $fine->fine_status === 'waived' ? '0.00' : number_format($fine->unpaid_balance, 2) }}
                            </td>

                            <td class="px-4 py-3.5 text-center">
                                @if($fine->fine_status === 'paid')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700">PAID</span>
                                    @if($fine->contribution)
                                        <div class="mt-1">
                                            <a href="{{ route('contributions.receipt', $fine->contribution->id) }}" class="text-[11px] text-indigo-600 font-bold hover:underline">
                                                {{ $fine->contribution->receipt_no }}
                                            </a>
                                        </div>
                                    @endif
                                @elseif($fine->fine_status === 'waived')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-gray-100 text-gray-600">WAIVED</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">{{ strtoupper($fine->fine_status) }}</span>
                                @endif
                            </td>



                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                @if(in_array($fine->fine_status, ['unpaid', 'partial'], true) && $fine->unpaid_balance > 0)
                                    @hasanyrole('admin|treasurer')
                                        <button type="button" @click="settleOpen = !settleOpen; waiveOpen = false"
                                                class="px-3 py-1 rounded-lg bg-emerald-600 text-white font-bold hover:bg-emerald-700">
                                            Settle Fine
                                        </button>
                                        <button type="button" @click="waiveOpen = !waiveOpen; settleOpen = false"
                                                class="px-2.5 py-1 rounded-lg bg-gray-100 text-gray-700 font-bold hover:bg-gray-200 ml-1">
                                            Waive
                                        </button>

                                        {{-- INLINE SETTLEMENT FORM --}}
                                        <div x-show="settleOpen" x-cloak class="mt-2 p-3 bg-emerald-50 border border-emerald-200 rounded-xl text-left">
                                            <form method="POST" action="{{ route('governance.fines.settle', $fine) }}" class="space-y-2">
                                                @csrf
                                                <div class="grid grid-cols-3 gap-2">
                                                    <input type="number" step="0.01" name="amount" value="{{ $fine->unpaid_balance }}" max="{{ $fine->unpaid_balance }}" required class="rounded-lg border-gray-200 text-xs">
                                                    <input type="date" name="payment_date" value="{{ date('Y-m-d') }}" required class="rounded-lg border-gray-200 text-xs">
                                                    <input type="text" name="transaction_code" placeholder="M-Pesa / Ref #" class="rounded-lg border-gray-200 text-xs">
                                                </div>
                                                <button type="submit" class="w-full py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-xs">
                                                    Post Receipt & Credit Central Vault
                                                </button>

                                            </form>
                                        </div>

                                        {{-- INLINE WAIVER FORM --}}
                                        <div x-show="waiveOpen" x-cloak class="mt-2 p-3 bg-gray-50 border border-gray-200 rounded-xl text-left">
                                            <form method="POST" action="{{ route('governance.fines.waive', $fine) }}" class="space-y-2">
                                                @csrf
                                                <input type="text" name="waiver_reason" required placeholder="Reason for waiving fine..." class="w-full rounded-lg border-gray-200 text-xs">
                                                <button type="submit" class="w-full py-1.5 rounded-lg bg-gray-800 text-white font-bold text-xs">
                                                    Confirm Waiver
                                                </button>
                                            </form>
                                        </div>
                                    @endhasanyrole
                                @else
                                    <span class="text-gray-400">Closed</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-10 text-center text-gray-400">No attendance fines recorded matching this filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($fines->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">
                {{ $fines->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

