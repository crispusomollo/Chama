@extends('layouts.erp')

@section('title', 'Database Backup Engine')

@section('content')
<div class="space-y-6">

    {{-- HEADER CONTROLS NAVIGATION BAR HUB --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-4 rounded-xl shadow border border-gray-100">
        <div>
            <h2 class="text-xl font-bold text-gray-800">Database Backup & Disaster Recovery</h2>
            <p class="text-xs text-gray-500 mt-0.5">Generate unedited snapshots, extract file history, or download archives for safe offline storage.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @hasrole('admin')
                <a href="{{ route('settings.backup.reset_console') }}" class="bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-300 font-bold text-xs px-4 py-2.5 rounded-xl transition shadow-xs">
                    🧹 Test-to-Live Data Reset
                </a>
            @endhasrole
            <a href="{{ route('settings.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl border border-gray-300 transition shadow-xs">
                &larr; Back to Settings Hub
            </a>
        </div>
    </div>


    {{-- DYNAMIC OPERATIONAL NOTIFICATION CHIPS --}}
    
    @if(session('error'))
        <div class="p-3.5 bg-red-50 border border-red-200 text-red-700 text-xs font-bold rounded-xl shadow-3xs">
            {{ session('error') }}
        </div>
    @endif

    {{-- INTERACTIVE BACKUP CONTROLS DESK BLOCK --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        
        <!-- LEFT SYSTEM ACTION WORKSPACE COLUMN GRID SPAN -->
        <div class="md:col-span-2 space-y-6">
            
            <!-- MODULE 1: EXECUTABLE BACKUP ARCHIVE DOWNLOAD EXTRACTION CONSOLE -->
            <div class="bg-white p-6 rounded-xl shadow border border-gray-100 flex flex-col justify-between">
                <div class="space-y-4">
                    <div class="flex items-center gap-3">
                        <span class="text-3xl">💾</span>
                        <div>
                            <h3 class="font-bold text-gray-800 text-sm">Automated Archive Extractor</h3>
                            <p class="text-xs text-gray-400">Downloads a direct copy of your active database state onto your local device memory storage.</p>
                        </div>
                    </div>
                    <div class="p-4 bg-amber-50 border border-amber-100 text-amber-800 text-xs rounded-xl leading-relaxed">
                        <strong>Core System Security Protocol:</strong> Database backup extraction downloads sensitive financial transaction records, ledger points, and member contact lists. Ensure downloaded files are encrypted and stored in secure, private offline locations.
                    </div>
                </div>
                                <div class="pt-6 border-t border-gray-100 mt-6 flex flex-wrap items-center gap-3">
                    <a href="{{ route('settings.backup.download') }}" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs px-5 py-3 rounded-xl shadow-sm transition inline-flex items-center gap-2">
                        Execute &amp; Download New Database Backup
                    </a>

                    <form method="POST" action="{{ route('settings.backup.snapshot') }}" class="inline">
                        @csrf
                        <button type="submit" class="bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 font-bold text-xs px-4 py-3 rounded-xl transition inline-flex items-center gap-1.5">
                            📌 Save Server Snapshot Now
                        </button>
                    </form>
                </div>

            </div>

            <!-- MODULE 2: SECURE DISASTER RECOVERY ROLLBACK ENGINE -->
            <div class="bg-white p-6 rounded-xl shadow border border-gray-100">
                <div class="flex items-center gap-3 mb-4">
                    <span class="text-3xl">🔄</span>
                    <div>
                        <h3 class="font-bold text-gray-800 text-sm">Disaster Recovery Restoration Console</h3>
                        <p class="text-xs text-gray-400">Overwrites active system records state by uploading a valid historical backup registry snapshot.</p>
                    </div>
                </div>

                <form action="{{ route('settings.backup.restore') }}" method="POST" enctype="multipart/form-data" onsubmit="return confirm('CRITICAL WARNING: Executing a database state rollback completely overwrites all current member balances, repayments logs, and system ledgers immediately. Are you absolutely certain you want to proceed?');" class="space-y-4 mt-4 pt-4 border-t border-gray-100">
                    @csrf
                    <div class="bg-red-50 border border-red-200 text-red-800 text-xs p-4 rounded-xl leading-relaxed font-sans">
                        <span class="font-black block uppercase tracking-wide mb-1">🚨 Danger Zone Governance Action Alert</span>
                        Before initiating execution parameters, verify that no active dashboard users are creating new ledger profiles. Uploading an outdated schema overrides current data logs immediately.
                    </div>

                    <div class="flex flex-col sm:flex-row gap-3 items-center">
                        <div class="w-full">
                            <input type="file" name="backup_file" required accept=".sqlite,.db" class="w-full text-xs text-slate-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 border border-gray-200 p-1.5 rounded-xl cursor-pointer">
                        </div>
                        <button type="submit" class="w-full sm:w-auto bg-red-600 hover:bg-red-700 text-white font-bold text-xs px-5 py-3.5 rounded-xl shadow-xs transition uppercase tracking-wider whitespace-nowrap">
                            Upload & Overwrite State
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- RIGHT PANEL: CORE DISK TRACKING METRICS GRID SPAN -->
        <div class="space-y-4 md:col-span-1">
            
            <!-- Card 1: File Storage Size Footprint -->
            <div class="bg-white p-5 rounded-xl shadow border border-gray-100">
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Active Database Disk Footprint</p>
                <h2 class="text-2xl font-black text-indigo-600 mt-1">{{ $dbSize }}</h2>
                <p class="text-[10px] text-gray-400 mt-1">&check; Total volume on local filesystem disk.</p>
            </div>
            
            <!-- Card 2: Last Modified Snapshot Timestamp Tracking -->
            <div class="bg-white p-5 rounded-xl shadow border border-gray-100">
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Last Transaction Activity Date</p>
                <h2 class="text-base font-black text-gray-800 mt-1.5 font-mono">{{ $lastBackupDate }}</h2>
                <p class="text-[10px] text-gray-400 mt-1">&check; Accurate system tracking timestamp.</p>
            </div>

            {{-- NEW INTEGRATION: RECENT 5 HISTORY BACKUP RUN LOGS LIST --}}
            <div class="bg-white p-5 rounded-xl shadow border border-gray-100 space-y-3">
                <div class="border-b border-gray-100 pb-2">
                    <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Recent Automated Run History</p>
                    <p class="text-[9px] text-gray-400 mt-0.5">Displays last 5 system copies taken dynamically at 8AM, 12PM, and 8PM.</p>
                </div>
                <div class="space-y-2 max-h-[220px] overflow-y-auto pr-1">
                    @forelse($historicalLogsList as $log)
                                                <div class="p-2 bg-slate-50 hover:bg-slate-100/70 border border-slate-100 rounded-lg flex flex-col gap-0.5 text-[10px] transition">
                            <div class="flex items-center justify-between font-mono font-bold text-slate-700 gap-2">
                                <a href="{{ route('settings.backup.download_file', $log->file_name) }}"
                                   class="truncate max-w-[140px] text-indigo-700 hover:underline"
                                   title="Download {{ $log->file_name }}">
                                    {{ $log->file_name }}
                                </a>
                                <span class="text-indigo-600 bg-indigo-50 px-1.5 py-0.5 rounded text-[9px] font-sans shrink-0">{{ $log->file_size }}</span>
                            </div>
                            <div class="flex justify-between items-center text-gray-400 text-[9px] mt-0.5 font-medium">
                                <span>Click filename to download</span>
                                <span class="font-mono">{{ $log->logged_at }}</span>
                            </div>
                        </div>

                    @empty
                        <p class="text-[10px] text-gray-400 italic text-center py-4">No automated scheduled backup snapshots discovered inside disk memory slots yet.</p>
                    @endforelse
                </div>
            </div>

        </div>
    </div>

    {{-- ========================================================================= --}}
    {{-- NEW INTEGRATION: AUTOMATED SYSTEM CHECK & PERFORMANCE ANALYTICS DECK --}}
    {{-- ========================================================================= --}}
    <div class="space-y-2 mt-4">
        <h3 class="text-xs font-bold text-gray-400 uppercase tracking-wider px-1">SQLite Health & Production Performance Analytics</h3>
        
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4 font-sans font-bold text-gray-800">
            
            <!-- Check 1: Structure Allocation Integrity -->
            <div class="p-4 bg-white rounded-xl shadow-3xs border border-gray-100 flex flex-col justify-between min-h-[90px]">
                <span class="text-[10px] uppercase text-gray-400 tracking-wide">File Integrity check</span>
                <div class="flex items-center justify-between mt-2">
                    <span class="text-base font-black font-mono {{ $performanceMetrics->integrity === 'PASS' ? 'text-green-600' : 'text-red-600' }}">
                        {{ $performanceMetrics->integrity }}
                    </span>
                    <span class="text-xs">{{ $performanceMetrics->integrity === 'PASS' ? '🟢 Healthy' : '🔴 Corrupted' }}</span>
                </div>
            </div>

            <!-- Check 2: Dynamic Write ACID Isolation Check -->
            <div class="p-4 bg-white rounded-xl shadow-3xs border border-gray-100 flex flex-col justify-between min-h-[90px]">
                <span class="text-[10px] uppercase text-gray-400 tracking-wide">Transaction ACID check</span>
                <div class="flex items-center justify-between mt-2">
                    <span class="text-base font-black font-mono {{ $performanceMetrics->write_acid === 'PASS' ? 'text-green-600' : 'text-red-600' }}">
                        {{ $performanceMetrics->write_acid }}
                    </span>
                    <span class="text-xs">{{ $performanceMetrics->write_acid === 'PASS' ? '⚡ Secure' : '⚠️ Locked' }}</span>
                </div>
            </div>

            <!-- Metric 1: Cache Size Mapping -->
            <div class="p-4 bg-white rounded-xl shadow-3xs border border-gray-100 flex flex-col justify-between min-h-[90px]">
                <span class="text-[10px] uppercase text-gray-400 tracking-wide">Memory Cache Memory</span>
                <div class="mt-2">
                    <span class="text-base font-black font-mono text-indigo-600 block">{{ $performanceMetrics->cache_size }}</span>
                    <span class="text-[10px] text-gray-400 font-medium font-sans">Active engine lookback pages.</span>
                </div>
            </div>

                        <!-- Metric 2: Concurrency Timeout Threshold -->
            <div class="p-4 bg-white rounded-xl shadow-3xs border border-gray-100 flex flex-col justify-between min-h-[90px]">
                <span class="text-[10px] uppercase text-gray-400 tracking-wide">Lock Timeout Cap</span>
                <div class="mt-2">
                    <span class="text-base font-black font-mono text-indigo-600 block">{{ $performanceMetrics->busy_timeout }}</span>
                    <span class="text-[10px] text-gray-400 font-medium font-sans">Max connection wait bounds.</span>
                </div>
            </div>

            <!-- Metric 3: Journal Engine Mode Mapping -->
            <div class="p-4 bg-white rounded-xl shadow-3xs border border-gray-100 flex flex-col justify-between min-h-[90px]">
                <span class="text-[10px] uppercase text-gray-400 tracking-wide">Journal Engine Mode</span>
                <div class="mt-2">
                    <span class="text-base font-black font-mono text-slate-800 block">{{ $performanceMetrics->journal_mode }}</span>
                    <span class="text-[10px] font-sans font-medium {{ $performanceMetrics->journal_mode === 'WAL' ? 'text-green-600' : 'text-amber-500' }}">
                        {{ $performanceMetrics->journal_mode === 'WAL' ? '✓ WAL Concurrent Active' : '⚠ Non-Concurrent' }}
                    </span>
                </div>
            </div>

            <!-- Metric 4: Synchronous Disk Write Commits Tracking -->
            <div class="p-4 bg-white rounded-xl shadow-3xs border border-gray-100 flex flex-col justify-between min-h-[90px]">
                <span class="text-[10px] uppercase text-gray-400 tracking-wide">Synchronous Commits</span>
                <div class="mt-2">
                    <span class="text-base font-black font-mono text-slate-800 block">{{ $performanceMetrics->synchronous }}</span>
                    <span class="text-[10px] font-sans font-medium text-gray-400">
                        Disk synchronization level.
                    </span>
                </div>
            </div>

        </div>
    </div>

</div>
@endsection
