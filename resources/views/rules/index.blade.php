@extends('layouts.erp')

@section('title', 'Financial Policies')

@section('content')

<div class="space-y-6">

    {{-- HEADER CONTROLS ACTION ROW (UNIFORM CHAMA ERPS DESIGN PATTERN) --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-4 rounded-xl shadow border border-gray-100">
        <div>
            <h2 class="text-xl font-bold text-gray-800">
                Financial Policies & System Rules
            </h2>
            <p class="text-xs text-gray-500 mt-0.5">
                Historical timeline registry tracking your core contribution quotas, borrowing bounds, and interest rates.
            </p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('settings.index') }}" 
               class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl border border-gray-300 transition shadow-xs">
                ← Back to Settings
            </a>
            
            <a href="{{ route('rules.create') }}"
               class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs px-4 py-2.5 rounded-xl shadow-sm transition">
                + New Policy Set
            </a>
            
        </div>
    </div>

    {{-- SYSTEM FLASH ALERT FEEDBACK CHIPS --}}
    @if(session('success'))
        <div class="p-3 bg-green-50 border border-green-200 text-green-700 text-xs font-bold rounded-xl">
            {{ session('success') }}
        </div>
    @endif

    {{-- STANDARDIZED REGISTER ROWS DATA SHEET (REUSABLE COMPONENT TABLE) --}}
    <div class="space-y-3">
        <!-- 🔥 INTEGRATED YOUR PREFERRED CHAMA-TABLE COMPONENT HERE -->
                <x-chama-table :headers="['Effective Milestone Date', 'Reg. Fee', 'Monthly Target', 'Shares Asset', 'Insurance Pool', 'Interest Rate', 'Policy Status', 'Action Link']">
            @foreach($rules as $rule)
                <tr class="hover:bg-gray-50/50 transition">
                    
                    {{-- EFFECTIVE DATE --}}
                    <td class="p-3.5 font-mono font-bold text-gray-800 text-xs">
                        {{ \Carbon\Carbon::parse($rule->effective_from)->format('d M Y') }}
                    </td>

                    {{-- REGISTRATION FEE --}}
                    <td class="p-3.5 text-xs font-bold text-indigo-700">
                        KES {{ number_format($rule->registration_fee ?? 1000, 2) }}
                    </td>

                    {{-- MONTHLY CONTRIBUTION TOTAL --}}
                    <td class="p-3.5 text-xs font-semibold text-gray-700">
                        KES {{ number_format($rule->monthly_contribution, 2) }}
                    </td>

                    {{-- SHARES BREAKDOWN ALLOCATION --}}
                    <td class="p-3.5 text-xs font-bold text-green-600">
                        KES {{ number_format($rule->shares_allocation, 2) }}
                    </td>

                    {{-- INSURANCE BREAKDOWN ALLOCATION --}}
                    <td class="p-3.5 text-xs font-bold text-blue-600">
                        KES {{ number_format($rule->insurance_allocation, 2) }}
                    </td>

                    {{-- LOAN INTEREST RATE % --}}
                    <td class="p-3.5 text-xs font-black text-slate-800">
                        {{ number_format($rule->interest_rate, 1) }}%
                    </td>

                    {{-- STATUS BADGES COLOR MATRIX --}}
                    <td class="p-3.5">
                        @if($rule->active)
                            <span class="bg-green-50 text-green-700 border border-green-200 px-2.5 py-0.5 rounded-full text-[9px] font-black tracking-wider">
                                ACTIVE
                            </span>
                        @else
                            <span class="bg-gray-50 text-gray-400 border border-gray-200 px-2.5 py-0.5 rounded-full text-[9px] font-bold">
                                HISTORICAL
                            </span>
                        @endif
                    </td>

                                        {{-- ACTION PORTAL LINK --}}
                    <td class="p-3.5 text-right font-bold text-[11px] whitespace-nowrap">
                        <div class="inline-flex items-center gap-2.5">
                            <a href="{{ route('rules.show', $rule->id) }}"
                               class="text-indigo-600 hover:text-indigo-800 hover:underline transition">
                                👁️ View
                            </a>
                            <span class="text-gray-300">|</span>
                            <a href="{{ route('rules.edit', $rule) }}"
                               class="text-blue-600 hover:underline transition">
                                Edit Policy →
                            </a>
                        </div>
                    </td>


                </tr>
            @endforeach
        </x-chama-table>
    </div>

    {{-- PAGINATION INTERFACE LINKS CHUNKS --}}
    <div class="pt-1">
        {{ $rules->links() }}
    </div>

</div>

@endsection

