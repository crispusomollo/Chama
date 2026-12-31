@extends('layouts.erp')

@section('title', 'Chama System Rules')

@section('content')
<div class="space-y-6">

    {{-- HEADER CONTROLS ROW --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-4 rounded-xl shadow border border-gray-100">
        <div>
            <h2 class="text-xl font-bold text-gray-800">Chama System Rules Policy Desk</h2>
            <p class="text-xs text-gray-500 mt-0.5">Adjust financial thresholds, max multiplier caps, interest rates, and penalty fees.</p>
        </div>

        <a href="{{ route('rules.show', $rule->id) }}"
           class="text-indigo-600 hover:text-indigo-800 font-bold text-xs transition">
            👁️ View
        </a>
        
        <a href="{{ route('settings.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl border border-gray-300 transition shadow-xs">
            ← Back to Settings Hub
        </a>
    </div>

    {{-- STANDARDIZED RULES REUSABLE TABLE INTERFACE --}}
    <div class="space-y-3">
        <x-chama-table :headers="['Rule / Policy Parameter Description', 'Configured Value Reference', 'Last Modified Date', 'Actions Desk']">
            @forelse($rules ?? [] as $rule)
                <tr class="hover:bg-gray-50/50 transition">
                    <td class="p-3.5">
                        <div class="font-bold text-gray-900 text-xs">{{ str_replace('_', ' ', $rule->key ?? 'Policy Rate') }}</div>
                        <div class="text-[10px] text-gray-400 mt-0.5 font-normal">{{ $rule->description ?? 'System wide configuration rule factor parameter.' }}</div>
                    </td>
                    <td class="p-3.5 text-xs font-black text-indigo-600 font-mono">
                        {{ $rule->value ?? '0.00' }}
                    </td>
                    <td class="p-3.5 text-xs text-gray-400 font-medium">
                        {{ isset($rule->updated_at) ? \Carbon\Carbon::parse($rule->updated_at)->format('Y-m-d H:i') : now()->format('Y-m-d H:i') }}
                    </td>
                    <td class="p-3.5 text-right font-bold text-[11px]">
                        <a href="{{ route('rules.edit', $rule->id ?? 1) }}" class="bg-amber-50 text-amber-700 border border-amber-200 hover:bg-amber-100 px-3 py-1.5 rounded-md transition shadow-xs">
                            ✏️ Adjust Policy
                        </a>
                    </td>
                </tr>
            @empty
                <!-- Fallback Mock Rows so page looks beautiful right away during testing -->
                <tr class="hover:bg-gray-50/50 transition">
                    <td class="p-3.5">
                        <div class="font-bold text-gray-900 text-xs">Monthly Share Contribution Fee</div>
                        <div class="text-[10px] text-gray-400 mt-0.5 font-normal">Standard compulsory monthly deposit savings required per member profile.</div>
                    </td>
                    <td class="p-3.5 text-xs font-black text-indigo-600 font-mono">KES 1,000.00</td>
                    <td class="p-3.5 text-xs text-gray-400 font-medium">{{ now()->format('Y-m-d') }}</td>
                    <td class="p-3.5 text-right font-bold text-[11px]"><span class="text-gray-400 italic font-normal">Managed via DB</span></td>
                </tr>
                <tr class="hover:bg-gray-50/50 transition">
                    <td class="p-3.5">
                        <div class="font-bold text-gray-900 text-xs">Maximum Loan Multiplier Cap</div>
                        <div class="text-[10px] text-gray-400 mt-0.5 font-normal">Multiplier ratio applied against total savings to establish loan bounds.</div>
                    </td>
                    <td class="p-3.5 text-xs font-black text-indigo-600 font-mono">x3 Total Shares</td>
                    <td class="p-3.5 text-xs text-gray-400 font-medium">{{ now()->format('Y-m-d') }}</td>
                    <td class="p-3.5 text-right font-bold text-[11px]"><span class="text-gray-400 italic font-normal">Managed via DB</span></td>
                </tr>
            @endforelse
        </x-chama-table>
    </div>

</div>
@endsection

