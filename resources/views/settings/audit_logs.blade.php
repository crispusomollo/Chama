@extends('layouts.erp')

@section('title', 'Central Security Audit Trails')

@section('content')
<div class="space-y-6">

    <!-- 🧭 TOP HEADER CONTROL NAVIGATION HEADER ROW -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-4 rounded-xl shadow-sm border border-gray-100 print:hidden">
        <div>
            <h2 class="text-xl font-bold text-gray-800">Central Security Audit Trails</h2>
            <p class="text-xs text-gray-500 mt-0.5">Audited activity timeline monitoring configuration shifts, collection logs, and administrative decision trees.</p>
        </div>
        <a href="{{ route('financials.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl border border-gray-300 transition shadow-2xs">
            ← Back to Control Hub
        </a>
    </div>

    <!-- ========================================== -->
    <!-- 🗂️ CENTRAL UNIFIED AUDIT ACTIVITY TIMELINE REGISTER -->
    <!-- ========================================== -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-gray-100 text-gray-600 border-b">
                    <tr>
                        <th class="px-4 py-3 text-left">Timestamp</th>
                        <th class="px-4 py-3 text-left">Responsible User</th>
                        <th class="px-4 py-3 text-left">Action Trigger</th>
                        <th class="px-4 py-3 text-left">Activity History Details Memo</th>
                    </tr>
                </thead>
                                <tbody class="divide-y divide-gray-100 bg-white">
                                    <tbody class="divide-y divide-gray-100 bg-white">
                    {{-- 🚀 FIXED: Changed from @foreach to @forelse to match your @empty fallback condition --}}
                    @forelse($logs as $log)
                        @php
                            // Bind old legacy layout metrics straight onto your new table properties [source: 2]
                            $log->action      = $log->action_slug ?? null;
                            $log->description = $log->description_memo ?? null;
                            $log->old_values  = $log->before_state ?? null;
                            $log->new_values  = $log->after_state ?? null;
                            $log->operator_name = $log->operator_name ?? 'System Task';
                        @endphp
                        

                        <tr class="hover:bg-gray-50/60 transition items-start">
                            <td class="px-4 py-3.5 font-mono text-gray-400 font-bold whitespace-nowrap">
                                {{ \Carbon\Carbon::parse($log->created_at)->format('d M Y H:i:s') }}
                            </td>
                            
                            <!-- Re-Aligned User Relationship Profile Cell -->
                            <td class="px-4 py-3.5 font-semibold text-slate-800">
                                👤 {{ $log->user->name ?? 'System Administrator' }}
                                <div class="text-[10px] text-gray-400 font-mono mt-0.5">IP: {{ $log->ip_address ?? '127.0.0.1' }}</div>
                            </td>

                            <td class="px-4 py-3.5">
                                <span class="px-2 py-0.5 rounded text-[9px] font-black uppercase border tracking-wider bg-slate-50 text-slate-700 border-slate-200 whitespace-nowrap">
                                    {{ str_replace('_', ' ', $log->action) }}
                                </span>
                            </td>

                            <td class="px-4 py-3.5 space-y-2 max-w-xl">
                                <p class="text-gray-700 leading-relaxed font-medium">{{ $log->description }}</p>
                                
                                <!-- JSON Old-vs-New state difference blocks -->
                                @if($log->old_values || $log->new_values)
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 mt-2 bg-gray-50 p-2.5 rounded-lg border border-gray-100 font-mono text-[10px] text-gray-600">
                                        <div>
                                            <strong class="text-red-700 uppercase text-[9px] font-sans block mb-1">◀ Previous Original State</strong>
                                            @if($log->old_values)
                                                <pre class="whitespace-pre-wrap truncate">{{ is_array($log->old_values) ? json_encode($log->old_values, JSON_PRETTY_PRINT) : $log->old_values }}</pre>
                                            @else
                                                <span class="text-gray-400 italic">No initialization baseline values</span>
                                            @endif
                                        </div>
                                        <div class="border-t sm:border-t-0 sm:border-l border-gray-200 pt-2 sm:pt-0 sm:pl-2.5">
                                            <strong class="text-green-700 uppercase text-[9px] font-sans block mb-1">▶ Fresh Committed State</strong>
                                            @if($log->new_values)
                                                <pre class="whitespace-pre-wrap truncate">{{ is_array($log->new_values) ? json_encode($log->new_values, JSON_PRETTY_PRINT) : $log->new_values }}</pre>
                                            @else
                                                <span class="text-gray-400 italic">No modifications committed</span>
                                            @endif
                                        </div>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty

                        <tr>
                            <td colspan="4" class="px-4 py-8 text-center text-gray-400 italic">No system audit trails or parameter alterations recorded inside the ledger matrix.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
            <div class="p-3 border-t bg-gray-50/50 flex justify-end">
                {{ $logs->links() }}
            </div>
        @endif
    </div>

</div>
@endsection

