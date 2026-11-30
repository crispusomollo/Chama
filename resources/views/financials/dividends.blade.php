@extends('layouts.erp')

@section('title', 'Dividends Allocation Management Engine')

@section('content')
<div class="space-y-6">

    <!-- FLASH MESSAGES HANDLING RIBBON -->
    @if(session('success'))
        <div class="p-4 bg-emerald-100 border-l-4 border-emerald-500 text-emerald-800 rounded-xl shadow-3xs text-xs font-bold">
            ✅ {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="p-4 bg-red-100 border-l-4 border-red-500 text-red-800 rounded-xl shadow-3xs text-xs font-bold">
            🛑 {{ session('error') }}
        </div>
    @endif

    <!-- 🏆 ENGINE BANNER HEADING -->
    <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-lg font-black text-gray-900 tracking-tight">Proportional Dividends Allocation Engine</h2>
            <p class="text-xs text-gray-500 mt-0.5">Simulate and execute profit distribution calculations based entirely on active member share equity weights balances on disk.</p>
        </div>
        <div class="bg-slate-50 p-2 rounded-lg border text-right font-mono text-[10px] font-black uppercase text-slate-500">
            System Accounting Rule: Active Members Pro-Rata Split
        </div>
    </div>

    <!-- 📊 INTERACTIVE SIMULATION GRIDS SPACE MATRIX -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- COLUMN 1: SIMULATION FORM TRIGGER CARD -->
        <div class="bg-white p-5 rounded-xl shadow border border-gray-100 h-fit space-y-4">
            <div>
                <h3 class="font-black text-gray-800 text-sm uppercase tracking-wide">Part I: Distribution Initializer</h3>
                <p class="text-[11px] text-gray-400 mt-0.5 leading-normal">Enter the total net profit amount pool to run a live simulation preview mapping allocation percentage weights across the directory roster.</p>
            </div>

            <!-- Action Form Form A: Runs Inline Search Parameter Simulation Preview Maps -->
            <form method="GET" action="{{ route('dividends.index') }}" class="space-y-3 font-bold text-xs text-gray-600">
                <div>
                    <label class="block text-gray-700 mb-1">Target Distribution Financial Year *</label>
                    <select name="financial_year_preview" disabled class="w-full text-xs p-2.5 border border-gray-300 rounded-lg bg-gray-100 font-mono text-gray-500">
                        <option value="{{ date('Y') }}" selected>{{ date('Y') }} (Current Operational Calendar)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-gray-700 mb-1">Total Net Profit Pool to Disburse (KES) *</label>
                    <input type="number" name="total_profit_pool" value="{{ request('total_profit_pool') }}" required min="1" placeholder="e.g. 150000" class="w-full text-xs p-2.5 border border-gray-300 rounded-lg bg-white font-mono font-bold focus:ring-1 focus:ring-blue-500">
                </div>
                <button type="submit" class="w-full bg-slate-800 hover:bg-black text-white text-xs font-bold py-2.5 px-4 rounded-xl shadow border-0 transition duration-150">
                    📊 Run Live Allocations Simulation Preview
                </button>
            </form>

            @if($previewData && count($previewData['allocations']) > 0)
                <div class="border-t pt-4 border-dashed border-gray-200">
                    <div class="p-3 bg-blue-50/50 border border-blue-100 rounded-xl mb-3 text-[11px] text-blue-800 leading-relaxed">
                        <strong>💡 Simulation Complete:</strong><br>
                        Calculated against a combined active capital base of <strong>KES {{ number_format($previewData['total_group_shares'], 2) }}</strong>. Review the generated split allocations on the right.
                    </div>

                    <!-- Action Form B: Executes the Permanent Database Transaction Commit -->
                    <form method="POST" action="{{ route('dividends.store') }}" class="space-y-3 font-bold text-xs text-gray-600" onsubmit="return confirm('🚨 CORE CLEARANCE WARNING: Submitting this form permanently commits individual payouts across member sub-ledger registers. This operation cannot be undone. Proceed?')">
                        @csrf
                        <input type="hidden" name="total_profit_pool" value="{{ $requestedPool }}">
                        
                        <div>
                            <label class="block text-gray-700 mb-1">Confirm Target Financial Year *</label>
                            <input type="number" name="financial_year" value="{{ date('Y') }}" required min="2000" max="2100" class="w-full text-xs p-2.5 border border-gray-300 rounded-lg font-mono bg-gray-50">
                        </div>

                        <div>
                            <label class="block text-gray-700 mb-1">Board Payout Resolution Meeting Minutes Extract *</label>
                            <textarea name="board_resolution_minutes" rows="3" required placeholder="Paste explicit text extract or general resolutions parameters from the committee meeting authorizing this profit distribution pool split..." class="w-full text-xs p-2.5 border border-gray-300 rounded-lg font-medium leading-normal bg-white focus:ring-1 focus:ring-blue-500 shadow-inner"></textarea>
                        </div>

                        <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black py-3 px-4 rounded-xl shadow border-0 tracking-wide uppercase transition duration-150">
                            🚀 Authorize & Disburse Dividend Pool
                        </button>
                    </form>
                </div>
            @endif
        </div>

                <!-- COLUMN 2 & 3: LIVE SIMULATION DISPLAY PREVIEW GRID REGISTER -->
        <div class="lg:col-span-2 bg-white rounded-xl shadow border border-gray-100 overflow-hidden flex flex-col justify-between min-h-[400px]">
            <div>
                <div class="p-4 bg-gray-50 border-b flex justify-between items-center">
                    <h3 class="font-black text-gray-800 text-xs uppercase tracking-wider">Part II: Live Pro-Rata Split Computations Matrix</h3>
                    @if($previewData)
                        <span class="text-[10px] font-mono font-bold uppercase bg-blue-100 text-blue-700 px-2 py-0.5 rounded border border-blue-200">
                            Simulated Pool: KES {{ number_format($requestedPool, 2) }}
                        </span>
                    @endif
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left border-collapse">
                        <thead class="bg-gray-100/80 text-gray-500 uppercase font-bold border-b border-gray-200">
                            <tr>
                                <th class="p-3">Member Name / Tax ID</th>
                                <th class="p-3 text-right">Shares Snapshot Balance</th>
                                <th class="p-3 text-center">Equity Weight</th>
                                <th class="p-3 text-right">Allocated Payout Amount</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-gray-700">
                            @if($previewData && count($previewData['allocations']) > 0)
                                @foreach($previewData['allocations'] as $alloc)
                                    <tr class="hover:bg-slate-50/50 transition duration-100">
                                        <td class="p-3">
                                            <div class="font-bold text-gray-900">👤 {{ $alloc['full_name'] }}</div>
                                            <div class="text-gray-400 font-mono text-[10px] font-medium mt-0.5">PIN: {{ $alloc['national_id'] }}</div>
                                        </td>
                                        <td class="p-3 font-mono font-bold text-gray-600 text-right">KES {{ number_format($alloc['member_shares_snapshot'], 2) }}</td>
                                        <td class="p-3 text-center font-mono font-black text-slate-500">
                                            <span class="bg-slate-100 border px-1.5 py-0.5 rounded text-[10px]">{{ $alloc['ownership_percentage'] }}%</span>
                                        </td>
                                        <td class="p-3 font-mono font-black text-emerald-600 text-right text-sm">KES {{ number_format($alloc['payout_amount'], 2) }}</td>
                                    </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td colspan="4" class="p-12 text-center text-gray-400 italic font-medium">
                                        <span class="text-2xl block mb-2">📊</span>
                                        No active simulation pool processing matrix loaded.<br>
                                        <span class="text-[10px] not-italic font-normal text-gray-400 mt-1 block">Input a value in the form container on the left to review dynamic split layouts.</span>
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>

            @if($previewData && count($previewData['allocations']) > 0)
                <div class="p-4 bg-slate-900 text-white flex flex-row justify-between items-center text-xs font-black tracking-wide uppercase font-mono">
                    <span>Simulated Distribution Aggregate Reconciliation</span>
                    <span class="text-sm text-green-400">KES {{ number_format($requestedPool, 2) }}</span>
                </div>
            @endif
        </div>
    </div>

    
    <!-- HISTORICAL DISBURSEMENT LOGS JOURNAL -->
    <div class="bg-white rounded-xl shadow border border-gray-100 overflow-hidden mt-6">
        <div class="p-4 bg-gray-50 border-b flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h3 class="font-black text-gray-800 text-xs uppercase tracking-wider">Historical Corporate Dividend Disbursement Logs Journal</h3>
                <p class="text-[11px] text-gray-400 mt-0.5">Audited track record showing past authorized capital pool splits, resolution parameters, and allocation tables links.</p>
            </div>
            
                <!-- 🚀 ADDED: MASTER EXPORT PANEL GROUP SHORTCUTS FOR LAST TRANSACTION IF POPULATED -->
                @if(isset($historyLogs) && $historyLogs->count() > 0)
                <div class="flex items-center gap-1.5 print:hidden">
                    <span class="text-[10px] text-gray-400 font-bold uppercase mr-1">Export Latest:</span>
                    <a href="{{ route('dividends.export.excel', $historyLogs->first()->id) }}" class="bg-white hover:bg-gray-50 text-gray-700 font-bold border rounded-lg px-2.5 py-1.5 text-[10px] shadow-3xs inline-flex items-center gap-1 transition">
                        🟢 Excel Sheet
                    </a>
                    <a href="{{ route('dividends.export.pdf', $historyLogs->first()->id) }}" target="_blank" class="bg-white hover:bg-gray-50 text-gray-700 font-bold border rounded-lg px-2.5 py-1.5 text-[10px] shadow-3xs inline-flex items-center gap-1 transition">
                        🔴 PDF Report
                    </a>
                </div>
                @endif
        </div>


        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left border-collapse">
                <thead class="bg-gray-100/80 text-gray-500 uppercase font-bold border-b border-gray-200">
                    <tr>
                        <th class="p-3">Financial Year</th>
                        <th class="p-3">Total Profit Pool Disbursed</th>
                        <th class="p-3">Total Active Shares Base</th>
                        <th class="p-3">Authorized By Officer</th>
                        <th class="p-3">Disbursement Date</th>
                        <th class="p-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700 font-semibold">
                    @forelse($historyLogs as $log)
                        <tr class="hover:bg-slate-50/50 transition duration-100">
                            <td class="p-3 font-mono font-black text-slate-800 text-sm">📅 FY-{{ $log->financial_year }}</td>
                            <td class="p-3 font-mono font-bold text-emerald-600">KES {{ number_format($log->total_profit_pool, 2) }}</td>
                            <td class="p-3 font-mono text-gray-500">KES {{ number_format($log->total_group_shares_base, 2) }}</td>
                            <td class="p-3 font-medium text-gray-700">👤 {{ $log->authorizer ? $log->authorizer->name : 'System Auditor' }}</td>
                            <td class="p-3 text-gray-400 font-mono text-[11px] font-medium">{{ $log->created_at->format('d M Y, H:i') }}</td>
                            <td class="p-3 text-right">
                                <a href="{{ route('dividends.show', $log->id) }}" class="bg-white hover:bg-slate-50 text-slate-700 font-bold border rounded-lg px-3 py-1.5 text-[11px] shadow-3xs inline-flex items-center gap-1 transition">
                                    🔍 View Allocation Ledger
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-8 text-center text-gray-400 italic font-medium">No past dividend distribution events recorded inside this chama database files.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
