@extends('layouts.erp')

@section('title', 'System Administration Settings')

@section('content')
<div class="space-y-6">

    {{-- HUB BANNER INTRO --}}
    <div class="bg-white p-4 rounded-xl shadow border border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-gray-800">System Administration Hub</h2>
            <p class="text-xs text-gray-500 mt-0.5">Configure operational policy parameters, manage administrative credentials, and execute system archives.</p>
        </div>
        <div class="text-xs font-bold text-gray-400 font-mono bg-gray-50 border border-gray-100 p-2 rounded-lg">
            System Core v1.2.5 / SECURE DESK
        </div>
    </div>

    {{-- 🔥 4-COLUMN WORKSPACE CONFIGURATION MATRIX GRID --}}
    <div class="grid grid-cols-1 md:grid-cols-3 xl:grid-cols-3 gap-6 mt-4">
        
        <!-- CONFIG PANEL 1: CHAMA SYSTEM RULES (EXISTING) -->
        <a href="{{ route('rules.index') }}" class="bg-white p-5 rounded-xl shadow border border-gray-100 hover:shadow-md hover:border-blue-200 transition flex flex-col justify-between group">
            <div>
                <div class="w-10 h-10 bg-gray-50 rounded-lg flex items-center justify-center border border-gray-100 text-xl group-hover:bg-blue-50 transition">
                    ⚖️
                </div>
                <h3 class="font-bold text-gray-800 group-hover:text-blue-600 text-xs mt-3 transition">Chama System Rules</h3>
                <p class="text-[11px] text-gray-400 mt-1 leading-relaxed">
                    Fine-tune max loan multiplier thresholds, interest rates, penalty configurations, and membership probation periods.
                </p>
            </div>
            <div class="text-blue-600 font-bold text-[10px] mt-4 flex items-center gap-1 group-hover:underline">
                Manage Rules →
            </div>
        </a>


        <!-- SECTOR 7: INDEPENDENT RISK RULES ENGINE DASHBOARD -->
        <a href="{{ route('settings.credit_scoring.index') }}" class="bg-white p-6 rounded-xl shadow border border-gray-100 hover:shadow-md hover:border-blue-200 transition flex flex-col justify-between group animate-fadeIn">
            <div>
                <div class="w-12 h-12 bg-gray-50 rounded-xl flex items-center justify-center border border-gray-100 text-2xl group-hover:bg-blue-50 transition">📊</div>
                <h3 class="font-bold text-gray-800 group-hover:text-blue-600 text-sm mt-4 transition">Credit Risk Settings</h3>
                <p class="text-xs text-gray-400 mt-1.5 leading-relaxed">Configure points baselines, completed loan rewards, and default penalty bounds used by background credit rating algorithms.</p>
            </div>
            <div class="text-blue-600 font-bold text-[11px] mt-6 flex items-center gap-1 group-hover:underline">Open Risk Settings Desk →</div>
        </a>


        <!-- CONFIG PANEL 3: USER ROLE MANAGEMENT (NEW) -->
        <a href="{{ route('settings.users') }}" class="bg-white p-5 rounded-xl shadow border border-gray-100 hover:shadow-md hover:border-blue-200 transition flex flex-col justify-between group">
            <div>
                <div class="w-10 h-10 bg-gray-50 rounded-lg flex items-center justify-center border border-gray-100 text-xl group-hover:bg-blue-50 transition">
                    👥
                </div>
                <h3 class="font-bold text-gray-800 group-hover:text-blue-600 text-xs mt-3 transition">User Role Management</h3>
                <p class="text-[11px] text-gray-400 mt-1 leading-relaxed">
                    Invite new committee executives, edit administrator credentials, reset access codes, and manage Spatie permission matrices.
                </p>
            </div>
            <div class="text-blue-600 font-bold text-[10px] mt-4 flex items-center gap-1 group-hover:underline">
                Manage Users →
            </div>
        </a>

        <!-- CONFIG PANEL 4: REPORTS CONFIGURATION MASTER (NEW) -->
        <a href="{{ route('settings.reports_master') }}" class="bg-white p-5 rounded-xl shadow border border-gray-100 hover:shadow-md hover:border-blue-200 transition flex flex-col justify-between group">
            <div>
                <div class="w-10 h-10 bg-gray-50 rounded-lg flex items-center justify-center border border-gray-100 text-xl group-hover:bg-blue-50 transition">
                    🛠️
                </div>
                <h3 class="font-bold text-gray-800 group-hover:text-blue-600 text-xs mt-3 transition">Reports Config Master</h3>
                <p class="text-[11px] text-gray-400 mt-1 leading-relaxed">
                    Adjust financial accounting calendar parameters, chart colour accent targets, and layout branding details for statements.
                </p>
            </div>
            <div class="text-blue-600 font-bold text-[10px] mt-4 flex items-center gap-1 group-hover:underline">
                Configure Layouts →
            </div>
        </a>


        <!-- CONFIG PANEL 2: DATABASE BACKUP ENGINE (NEW) -->
        <a href="{{ route('settings.backup') }}" class="bg-white p-5 rounded-xl shadow border border-gray-100 hover:shadow-md hover:border-blue-200 transition flex flex-col justify-between group">
            <div>
                <div class="w-10 h-10 bg-gray-50 rounded-lg flex items-center justify-center border border-gray-100 text-xl group-hover:bg-blue-50 transition">
                    💾
                </div>
                <h3 class="font-bold text-gray-800 group-hover:text-blue-600 text-xs mt-3 transition">Database Backup Engine</h3>
                <p class="text-[11px] text-gray-400 mt-1 leading-relaxed">
                    Run raw system snapshots, download full SQLite database archives, or restore history files safely for offline disaster recovery.
                </p>
            </div>
            <div class="text-blue-600 font-bold text-[10px] mt-4 flex items-center gap-1 group-hover:underline">
                Launch Backup Desk →
            </div>
        </a>


        <!-- CONFIG PANEL 6: DEDICATED FULL-SCREEN VIEW LINK -->
        <a href="{{ route('settings.audit_logs') }}" class="bg-white p-5 rounded-xl shadow border border-gray-100 hover:shadow-md hover:border-blue-200 transition flex flex-col justify-between group">
            <div>
                <div class="w-10 h-10 bg-gray-50 rounded-lg flex items-center justify-center border border-gray-100 text-xl group-hover:bg-blue-50 transition">
                    📜
                </div>
                <h3 class="font-bold text-gray-800 group-hover:text-blue-600 text-xs mt-3 transition">Full Screen Audit Logs</h3>
                <p class="text-[11px] text-gray-400 mt-1 leading-relaxed">
                    Open a wide screen presentation layout view of your central security timeline to trace detailed old-vs-new data state differences.
                </p>
            </div>
            <div class="text-blue-600 font-bold text-[10px] mt-4 flex items-center gap-1 group-hover:underline">
                Open Full Screen Logs →
            </div>
        </a>

    </div>

        <!-- ========================================== -->
        <!-- 🚀 EMBEDDED REAL-TIME AUDIT TRAILS CARD      -->
        <!-- ========================================== -->
        <div class="bg-white p-5 rounded-xl shadow border border-gray-100 flex flex-col justify-between md:col-span-2 xl:col-span-3 mt-2 animate-fadeIn">
            
            <!-- Card Header Subtitle -->
            <div class="border-b pb-3 mb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h3 class="font-bold text-gray-800 text-sm flex items-center gap-1.5">
                        📜 Central Security Audit Ledger
                    </h3>
                    <p class="text-[11px] text-gray-400 mt-0.5 font-medium leading-normal">
                        Real-time chronological timeline monitoring administrative system decisions and rule updates.
                    </p>
                </div>
                <div class="text-[10px] bg-gray-50 text-gray-500 font-mono font-bold px-2 py-1 rounded border border-gray-100">
                    System State: Secured
                </div>
            </div>

            <!-- Scrollable Inline Audit Table Roster Matrix -->
            <div class="overflow-x-auto max-h-64 rounded-xl border border-gray-100">
                <table class="w-full text-xs text-left">
                    <thead class="bg-gray-50 text-gray-500 border-b font-bold sticky top-0 z-10">
                        <tr>
                            <th class="px-4 py-2.5">Timestamp</th>
                            <th class="px-4 py-2.5">User</th>
                            <th class="px-4 py-2.5">Action Trigger</th>
                            <th class="px-4 py-2.5">Activity Details Memo</th>
                        </tr>
                    </thead>
                                        <tbody class="divide-y divide-gray-100 bg-white">
                        {{-- 🚀 FIXED: Read from the clean pre-loaded array variable passed down by the controller [source: 2] --}}
                        @forelse($recentLogs as $log)
                            <tr class="hover:bg-gray-50/50 transition">
                                
                                {{-- TIMESTAMP --}}
                                <td class="px-4 py-3 font-mono text-gray-400 font-bold whitespace-nowrap text-[11px]">
                                    {{ \Carbon\Carbon::parse($log->created_at)->format('d M H:i:s') }}
                                </td>
                                
                                {{-- RESPONSIBLE ADMINISTRATOR --}}
                                <td class="px-4 py-3 font-semibold text-gray-700 whitespace-nowrap text-xs">
                                    👤 {{ $log->operator_name }}
                                </td>
                                
                                {{-- EVENT SLUG BADGE --}}
                                <td class="px-4 py-3">
                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-black uppercase border bg-slate-50 text-slate-600 border-slate-200 whitespace-nowrap font-mono">
                                        {{ str_replace('_', ' ', $log->action_slug) }}
                                    </span>
                                </td>

                                {{-- DESCRIPTION SENTENCE --}}
                                <td class="px-4 py-3 text-xs text-gray-600">
                                    {{ $log->description_memo }}
                                </td>

                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="p-4 text-center text-gray-400 italic text-xs">No recent security history or administrative adjustments tracked.</td>
                            </tr>
                        @endforelse
                    </tbody>

                </table>
            </div>

        </div> <!-- Closes Embedded Card Wrapper Div -->


</div>
@endsection
