@extends('layouts.erp')

@section('title', 'Auditor System Integrity Console')

@section('content')
<div class="space-y-6 animate-fadeIn">

    {{-- 1. HEADER BRANDING HUB --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-5 rounded-xl shadow border border-gray-100">
        <div>
            <div class="flex items-center gap-2">
                <span class="text-xs bg-purple-50 text-purple-700 font-bold px-2.5 py-0.5 rounded-full border border-purple-200">Compliance & Verification</span>
                <span class="text-xs text-gray-400 font-mono">ID: AUDIT-DESK-01</span>
            </div>
            <h2 class="text-xl font-bold text-gray-800 mt-1">Internal Audit & Verification Center</h2>
            <p class="text-xs text-gray-500 mt-0.5">Review system-wide transaction sequences, trace user session parameters, and run data reconciliation checks.</p>
        </div>
        <span class="text-2xl font-mono bg-purple-900 border border-purple-800 p-2 rounded-xl text-white font-black tracking-wider shadow-sm">AUDITOR</span>
    </div>

    {{-- 2. TRANSACTION LOGS INTEGRITY STREAM TABLE CONTAINER --}}
    <div class="bg-white p-6 rounded-xl shadow border border-gray-100 space-y-4">
        <div>
            <h3 class="font-bold text-gray-800 text-sm">System Operations Integrity Trail</h3>
            <p class="text-xs text-gray-400">Continuous ledger feed tracking the last 15 operational changes committed to the platform repository.</p>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse border border-gray-100 text-xs">
                <thead>
                    <tr class="bg-gray-50 text-gray-500 font-bold border-b border-gray-100">
                        <th class="p-3 font-mono">Timestamp</th>
                        <th class="p-3">Action Module Trigger</th>
                        <th class="p-3">Operator Reference</th>
                        <th class="p-3">System Log Entry Memo Remarks</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 text-gray-700 font-medium">
                    @forelse($latestSystemLogs as $log)
                        <tr class="hover:bg-gray-50/40 transition">
                            <td class="p-3 text-gray-400 font-mono whitespace-nowrap">
                                {{ $log->created_at ?? now()->format('Y-m-d H:i:s') }}
                            </td>
                            <td class="p-3">
                                <span class="bg-slate-100 text-slate-800 px-2 py-0.5 rounded-md font-bold text-[9px] uppercase tracking-wider font-mono border border-slate-200">
                                    {{ str_replace('_', ' ', $log->action_slug ?? 'Log Entry') }}
                                </span>
                            </td>
                            <td class="p-3 font-bold text-gray-900">{{ $log->operator_name ?? 'System Task Core' }}</td>
                            <td class="p-3 text-gray-600 max-w-xl truncate" title="{{ $log->description_memo ?? '' }}">
                                {{ $log->description_memo ?? 'No entry descriptive payload logged.' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="p-8 text-center text-gray-400 italic font-medium bg-gray-50/30">
                                🔍 Zero core configuration adjustment logs discovered in this database file index session yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
