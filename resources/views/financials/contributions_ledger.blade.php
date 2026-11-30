@extends('layouts.erp')

@section('title', 'Master Contributions Ledger')

@section('content')
<div class="space-y-6">

    <!-- 🧭 TOP HEADER ACTION RIBBON BAR -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-4 rounded-xl shadow-sm border border-gray-100 print:hidden">
        <div>
            <h2 class="text-xl font-bold text-gray-800">Master Contributions Ledger</h2>
            <p class="text-xs text-gray-500 mt-0.5">Unified double-entry audit overview mapping all cash savings balances, welfare fund distributions, and capital injections.</p>
        </div>
        <a href="{{ route('financials.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl border border-gray-300 transition shadow-2xs">
            ← Back to Control Hub
        </a>
    </div>

    <!-- 📊 POOL STATS METRICS BANNER CARDS -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <!-- Card 1: Gross Filtered Collections Inflows Volume -->
        <div class="bg-white p-4 rounded-xl shadow border-l-4 border-emerald-600">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Filtered Gross Collections Inflow</p>
            <h3 class="text-base font-black text-green-600 mt-0.5">{{ $currency }} {{ number_format($totalInflowsVolume, 2) }}</h3>
            <p class="text-[10px] text-gray-400 mt-0.5 leading-normal">Sum of all master cash deposit receipts matching current criteria.</p>
        </div>
        
        <!-- Card 2: Mobile Money Throughput Reconciliation Volume -->
        <div class="bg-white p-4 rounded-xl shadow border-l-4 border-indigo-500">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Estimated Mobile Channel Throughput</p>
            <h3 class="text-base font-black text-indigo-600 mt-0.5">{{ $currency }} {{ number_format($mpesaThroughputVolume, 2) }}</h3>
            <p class="text-[10px] text-gray-400 mt-0.5 leading-normal">Cross-reference point to match with your physical M-Pesa statement balances.</p>
        </div>
    </div>


    <!-- 🧭 ADVANCED MULTI-COLUMN SEARCH FILTERS BAR -->
    <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 print:hidden mx-0.5">
        <form method="GET" action="{{ route('contributions.master_ledger_report') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
            
            <!-- Filter 1: Description Keyword Search strings -->
            <div>
                <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1 tracking-wider">Search Keyword / Member Name</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="🔍 Type search terms..." class="w-full border border-gray-300 rounded-lg p-2 text-xs focus:ring-blue-500">
            </div>

            <!-- Filter 2: Explicit Ledger Account Pool selector 
            <div>
                <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1 tracking-wider">Ledger Account Pool</label>
                <select name="pool_type" onchange="this.form.submit()" class="w-full border border-gray-300 rounded-lg p-1.5 text-xs focus:ring-blue-500 text-gray-700 font-semibold bg-gray-50">
                    <option value="">-- View All Unified Pools --</option>
                    <option value="shares" {{ request('pool_type') === 'shares' ? 'selected' : '' }}>Shares Account Pool (Savings)</option>
                    <option value="insurance" {{ request('pool_type') === 'insurance' ? 'selected' : '' }}>Insurance Pool (Welfare)</option>
                </select>
            </div>-->

                        <!-- ========================================== -->
            <!-- 🚀 REFACTORED CATEGORY FILTER SELECT MENU -->
            <!-- ========================================== -->
            <div>
                <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1 tracking-wider">Contribution Category Type</label>
                <select name="pool_type" onchange="this.form.submit()" class="w-full border border-gray-300 rounded-lg p-1.5 text-xs focus:ring-blue-500 text-gray-700 font-semibold bg-gray-50 shadow-3xs">
                    <option value="">-- View All Cash Receipts --</option>
                    <option value="monthly" {{ request('pool_type') === 'monthly' ? 'selected' : '' }}>📅 Monthly Recurring Deposits</option>
                    <option value="registration" {{ request('pool_type') === 'registration' ? 'selected' : '' }}>👤 New Member Registration Fees</option>
                    <option value="welfare" {{ request('pool_type') === 'welfare' ? 'selected' : '' }}>🤝 Special Welfare / Harambee Funds</option>
                    <option value="penalty" {{ request('pool_type') === 'penalty' ? 'selected' : '' }}>⚠️ Late Fine Penalty Resolution</option>
                </select>
            </div>


            <!-- Filter 3 & 4: Chronological Date Range constraints -->
            <div>
                <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1 tracking-wider">From Posting Date</label>
                <input type="date" name="from_date" value="{{ request('from_date') }}" class="w-full border border-gray-300 rounded-lg p-1.5 text-xs focus:ring-blue-500 bg-gray-50 font-medium">
            </div>
            <div>
                <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1 tracking-wider">To Posting Date</label>
                <input type="date" name="to_date" value="{{ request('to_date') }}" class="w-full border border-gray-300 rounded-lg p-1.5 text-xs focus:ring-blue-500 bg-gray-50 font-medium">
            </div>

                        <!-- Action form submission filters and file extraction shortcuts button row -->
            <div class="flex flex-wrap gap-2 md:col-span-4 justify-end mt-2">
                
                <button type="submit" class="bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs px-5 py-2 rounded-lg shadow transition flex-1 sm:flex-none">
                    🔍 Filter General Ledger
                </button>
                
                <!-- 🚀 EXCEL SPREADSHEET EXTRACTION BUTTON -->
                <a href="{{ route('contributions.export_ledger_excel', request()->query()) }}" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs px-4 py-2 rounded-lg text-center shadow transition block" title="Export current filtered data to CSV sheet">
                    📥 Export Excel
                </a>

                <!-- 🚀 PRINT-READY LANDSCAPE PDF STATEMENT EXTRACTION BUTTON -->
                <a href="{{ route('contributions.export_ledger_pdf', request()->query()) }}" target="_blank" class="bg-red-600 hover:bg-red-700 text-white font-bold text-xs px-4 py-2 rounded-lg text-center shadow transition block" title="Download corporate uneditable PDF report">
                    🖨️ Download PDF Report
                </a>

                @if(request()->anyFilled(['search', 'pool_type', 'from_date', 'to_date']))
                    <a href="{{ route('contributions.master_ledger_report') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 border font-bold text-xs px-4 py-2 rounded-lg text-center transition block">
                        Reset Filters
                    </a>
                @endif
                
            </div>


        </form>
    </div>

    <!-- 🗂️ MASTER AUDIT REGISTRY BALANCING JOURNAL DATATABLE 
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-gray-100 text-gray-600 border-b">
                    <tr>
                        <th class="px-4 py-3 text-left">Posting Date</th>
                        <th class="px-4 py-3 text-left">Member Account Name</th>
                        <th class="px-4 py-3 text-left">Ledger Account Pool</th>
                        <th class="px-4 py-3 text-left">Description Details Memo</th>
                        <th class="px-4 py-3 text-right">Debit (-)</th>
                        <th class="px-4 py-3 text-right">Credit (+)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($ledgerRows as $tx)
                        <tr class="hover:bg-gray-50/50 transition">
                            <td class="px-4 py-3.5 font-mono text-gray-500">{{ \Carbon\Carbon::parse($tx->date)->format('d M Y') }}</td>
                            <td class="px-4 py-3.5 font-bold text-slate-800">{{ $tx->member_name }}</td>
                            <td class="px-4 py-3.5">
                                <span class="px-2 py-0.5 rounded text-[9px] font-black uppercase border
                                    {{ $tx->pool_type === 'shares' ? 'bg-blue-50 text-blue-700 border-blue-200' : 'bg-purple-50 text-purple-700 border-purple-200' }}
                                ">
                                    {{ $tx->pool_type }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-gray-600 max-w-xs truncate">{{ $tx->description }}</td>
                            <td class="px-4 py-3.5 text-right font-semibold font-mono text-red-600">
                                {{ $tx->debit > 0 ? number_format($tx->debit, 2) : '-' }}
                            </td>
                            <td class="px-4 py-3.5 text-right font-black font-mono text-green-600">
                                {{ $tx->credit > 0 ? number_format($tx->credit, 2) : '-' }}
                            </td>
                            
                            
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-gray-400 italic">No historical contribution transactions found matching the chosen criteria.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($ledgerRows->hasPages())
            <div class="p-3 border-t bg-gray-50/50 flex justify-between items-center text-xs text-gray-500 font-medium">
                <div>Showing {{ $ledgerRows->firstItem() }} to {{ $ledgerRows->lastItem() }} of {{ $ledgerRows->total() }} recorded entries</div>
                <div>{{ $ledgerRows->links() }}</div>
            </div>
        @endif
    </div>-->

        
    <!-- ========================================== -->
    <!-- 🗂️ MASTER CASH RECONCILIATION DATA REGISTRY TABLE -->
    <!-- ========================================== -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-gray-100 text-gray-600 border-b">
                    <tr>
                        <th class="px-4 py-3 text-left">Receipt No.</th>
                        <th class="px-4 py-3 text-left">Ref Code</th>
                        <th class="px-4 py-3 text-left">Payment Date</th>
                        <th class="px-4 py-3 text-left">Member Account Name</th>
                        <th class="px-4 py-3 text-left">Category</th>
                        <th class="px-4 py-3 text-left">Description Memo Remarks</th>
                        <th class="px-4 py-3 text-right">Gross Cash Paid (+)</th>
                        <th class="px-4 py-3 text-right">Running Balance</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                        @php
                        // 🚀 FIXED: Exclude all voided reversals from the base collection sum
                        $runningSum = \App\Models\Contribution::where('is_reversed', false)->sum('amount');
                        
                        // Deduct all values from newer pages to align the current page balance precisely
                        if($ledgerRows->currentPage() > 1) {
                            $newerPagesSum = \App\Models\Contribution::where('is_reversed', false)
                                ->orderBy('id', 'desc')
                                ->take(($ledgerRows->currentPage() - 1) * $ledgerRows->perPage())
                                ->sum('amount');
                            $runningSum -= $newerPagesSum;
                        }
                    @endphp

                    @forelse($ledgerRows as $tx)
                        <!-- Apply a clean visual void indicator row style if reversed -->
                        <tr class="hover:bg-gray-50/50 transition {{ $tx->is_reversed ? 'bg-red-50/40 text-red-900 font-semibold' : '' }}">
                            <td class="px-4 py-3.5 font-bold font-mono text-blue-600">
                                {{ $tx->receipt_no ?? 'VCH-'.str_pad($tx->id, 4, '0', STR_PAD_LEFT) }}
                                @if($tx->is_reversed)
                                    <span class="ml-1 text-[8px] bg-red-100 text-red-700 font-black px-1 py-0.5 rounded border border-red-200 uppercase tracking-wide">VOID</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 font-mono text-gray-500 font-semibold uppercase">
                                {{ $tx->transaction_code ?? 'N/A' }}
                            </td>
                            <td class="px-4 py-3.5 font-mono text-gray-500">
                                {{ \Carbon\Carbon::parse($tx->contribution_date)->format('d M Y') }}
                            </td>
                            <td class="px-4 py-3.5 font-bold text-slate-800">
                                {{ $tx->borrower ? ($tx->borrower->firstname . ' ' . $tx->borrower->lastname) : 'Chama Pool' }}
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="px-2 py-0.5 rounded text-[9px] font-black uppercase border
                                    {{ $tx->is_reversed ? 'bg-red-100 text-red-800 border-red-200' : '' }}
                                    {{ !$tx->is_reversed && $tx->type === 'monthly' ? 'bg-indigo-50 text-indigo-700 border-indigo-200' : '' }}
                                    {{ !$tx->is_reversed && $tx->type === 'registration' ? 'bg-blue-50 text-blue-700 border-blue-200' : '' }}
                                    {{ !$tx->is_reversed && $tx->type === 'welfare' ? 'bg-purple-50 text-purple-700 border-purple-200' : '' }}
                                ">
                                    {{ str_replace('_', ' ', $tx->type) }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-gray-600 max-w-xs truncate">
                                {{ $tx->notes ?? 'Official scheduled contribution deposit' }}
                            </td>
                            <!-- Gross Cash Paid Cell (Displays struck-through amount if voided) -->
                            <td class="px-4 py-3.5 text-right font-black font-mono {{ $tx->is_reversed ? 'text-red-500 line-through' : 'text-green-600' }}">
                                {{ $currency }} {{ number_format($tx->amount, 2) }}
                            </td>
                            <!-- 🚀 FIXED RUNNING LIQUID BALANCE CELL (Handles void rows without dropping to 0) -->
                            <td class="px-4 py-3.5 text-right font-black font-mono text-slate-800 bg-gray-50/30">
                                {{ $currency }} {{ number_format($runningSum, 2) }}
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                <!-- Re-injecting your exact textless Alpine Pop-up Reversal Modal Icons here safely -->
                                <div class="flex items-center justify-center gap-3">
                                    <a href="{{ route('contributions.receipt', $tx->id) }}" target="_blank" class="text-slate-500 hover:text-slate-800 p-1 rounded border shadow-3xs" title="Print Receipt">🖨️</a>
                                    @if($tx->is_reversed)
                                        <span class="text-red-500 font-black cursor-not-allowed text-xs">🛇</span>
                                    @else
                                        <a href="#" class="text-slate-600 hover:text-blue-600 p-1 rounded border shadow-3xs" title="Edit Voucher">⚙️</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @php
                            // Subtract from the running total only if the transaction has not been voided
                            if (!$tx->is_reversed) {
                                $runningSum -= $tx->amount;
                            }
                        @endphp
                    @empty

                        <tr>
                            <td colspan="8" class="px-4 py-8 text-center text-gray-400 italic">No historical cash contribution receipts found inside the database logs.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($ledgerRows->hasPages())
            <div class="p-3 border-t bg-gray-50/50 flex justify-between items-center text-xs text-gray-500 font-medium">
                <div>Showing {{ $ledgerRows->firstItem() }} to {{ $ledgerRows->lastItem() }} of {{ $ledgerRows->total() }} recorded receipts</div>
                <div>{{ $ledgerRows->links() }}</div>
            </div>
        @endif
    </div>



</div>
@endsection

