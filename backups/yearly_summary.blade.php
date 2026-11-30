@extends('layouts.erp')

@section('title', 'Lifetime Ledger Directory')

@section('content')
<div class="space-y-6">

    {{-- PINNED HEADER RIBBON BANNER --}}
    <div class="sticky top-0 z-30 bg-gray-100 pt-1 pb-2 space-y-4 shadow-3xs">
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-bold text-gray-800">Member Lifetime Ledger Directory</h2>
                <p class="text-xs text-gray-500 mt-0.5">Continuous accounting matrix grouping individual profiles, metadata cards, and chronological statements.</p>
            </div>
            
            <div class="flex items-center gap-2 print:hidden">
                <a href="{{ route('contributions.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl border border-gray-300 transition shadow-xs">
                    ← Back to Control Center
                </a>
            </div>
        </div>
    </div>

    {{-- INTERACTIVE SEARCH FILTERS INPUT BAR --}}
    <div class="bg-white p-4 rounded-xl shadow border border-gray-100 print:hidden">
        <form method="GET" action="{{ route('contributions.yearly_summary') }}" class="flex gap-3 items-center justify-between">
            <div class="w-full md:w-80">
                <input name="search" value="{{ request('search') }}" placeholder="Search participant name..." class="w-full border border-gray-300 rounded-lg px-3 py-1.5 text-xs font-medium focus:ring-1 focus:ring-blue-500 font-sans text-gray-800">
            </div>
            <button class="bg-gray-800 hover:bg-black text-white font-bold text-xs px-5 py-2 rounded-lg transition shadow-sm">
                Apply Search Filter
            </button>
        </form>
    </div>

    {{-- INDIVIDUAL MEMBER PROFILE CARDS MASTER VERTICAL STACK --}}
    <div class="space-y-8">
        @forelse($reportData as $memberBlock)
            <div class="bg-white p-6 rounded-xl shadow border border-gray-100 space-y-4">
                
                {{-- 🔥 PROFILE DETAILS BLOCK HEADER CARD --}}
                <div class="bg-gray-50 p-4 rounded-xl border border-gray-200 grid grid-cols-1 md:grid-cols-3 gap-4 text-xs font-bold text-gray-700">
                    <div>
                        <span class="text-gray-400 block uppercase font-bold text-[9px] tracking-wide mb-0.5">Member Name</span>
                        <span class="text-sm font-black text-gray-900">👤 {{ $memberBlock->full_name }}</span>
                    </div>
                    <div>
                        <span class="text-gray-400 block uppercase font-bold text-[9px] tracking-wide mb-0.5">Phone Contact</span>
                        <span class="font-mono text-gray-800">📞 {{ $memberBlock->phone }}</span>
                    </div>
                    <div>
                        <span class="text-gray-400 block uppercase font-bold text-[9px] tracking-wide mb-0.5">Date Enrolled</span>
                        <span class="text-gray-800 font-mono">📅 {{ $memberBlock->date_joined }}</span>
                    </div>
                </div>

                {{-- UNIFIED CONTINUOUS HISTORY DATA TABLE --}}
                <div class="space-y-1">
                    <x-chama-table :headers="['Calendar Year', 'Contribution Period Month', 'Shares Savings Allotment', 'Insurance Pool fund Portion', 'Gross Total Paid Value']">
                        @forelse($memberBlock->records as $record)
                            <tr class="hover:bg-gray-50/50 text-xs font-semibold text-gray-700 transition">
                                <td class="p-3 font-mono font-bold text-gray-400">{{ $record->year }}</td>
                                <td class="p-3 font-mono text-slate-800">{{ $record->period_name }}</td>
                                <td class="p-3 text-green-600 font-mono">{{ $currencyBase }} {{ number_format($record->shares, 2) }}</td>
                                <td class="p-3 text-blue-600 font-mono">{{ $currencyBase }} {{ number_format($record->insurance, 2) }}</td>
                                <td class="p-3 text-gray-900 font-mono font-black">{{ $currencyBase }} {{ number_format($record->gross, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="p-6 text-center italic text-gray-400">No confirmed payment transactions posted to this participant profile yet.</td>
                            </tr>
                        @endforelse

                        {{-- 🔥 DYNAMIC LIFETIME CLOSING SUMMARY TOTALS FOOTER ROW --}}
                        @if(count($memberBlock->records) > 0)
                            <tr class="bg-indigo-50/40 border-t-2 border-indigo-200 font-bold text-xs">
                                <td colspan="2" class="p-3.5 text-indigo-900 uppercase font-black text-[10px] tracking-wide">🏛️ Lifetime Cumulative Ledger Summary:</td>
                                <td class="p-3.5 text-green-700 font-black font-mono">Total Shares: {{ $currencyBase }} {{ number_format($memberBlock->lifetime_shares, 2) }}</td>
                                <td class="p-3.5 text-blue-700 font-black font-mono">Total Insurance: {{ $currencyBase }} {{ number_format($memberBlock->lifetime_insurance, 2) }}</td>
                                <td class="p-3.5 text-gray-900 font-black font-mono bg-indigo-100/60 text-sm">Gross Paid: {{ $currencyBase }} {{ number_format($memberBlock->lifetime_gross, 2) }}</td>
                            </tr>
                        @endif
                    </x-chama-table>
                </div>

            </div>
        @empty
            <div class="bg-white p-8 text-center text-gray-400 italic font-medium rounded-xl border shadow-xs">
                No active participant records or profiles found inside the system database registry.
            </div>
        @endforelse
    </div>

</div>
@endsection

