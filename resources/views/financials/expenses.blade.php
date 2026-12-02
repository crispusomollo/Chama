@extends('layouts.erp')

@section('title', 'Operational Expenditure Management Registry')

@section('content')
<div class="space-y-6">

    <!-- FLASH MESSAGE NOTIFICATION WORKSPACE BANNER -->

    @if(session('error'))
        <div class="p-4 bg-red-100 border-l-4 border-red-600 text-red-800 rounded-xl shadow-3xs text-xs font-black">
            {{ session('error') }}
        </div>
    @endif

    <!-- 💰 EXPENSES SUB-VAULT LIQUIDITY STATUS BAR -->
    <div class="bg-amber-50/70 border border-amber-200 rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
        <div>
            <span class="font-black text-amber-900 uppercase tracking-wide">💸 Expenses Sub-Vault Available Liquidity</span>
            <p class="text-[11px] text-amber-700 mt-0.5">All operational outlays are funded strictly from allocations transferred out of the Central Vault.</p>
        </div>
        <div class="flex items-center gap-3">
            <span class="font-mono text-base font-black {{ $expensesVaultBalance > 0 ? 'text-amber-900' : 'text-red-600' }} bg-white px-3 py-1.5 rounded-lg border border-amber-200">
                KES {{ number_format($expensesVaultBalance, 2) }}
            </span>
            <a href="{{ route('financials.vault_management') }}" class="bg-slate-900 hover:bg-black text-white font-bold px-3 py-2 rounded-lg transition">
                + Fund Sub-Vault
            </a>
        </div>
    </div>


    <!-- 🏆 HIGH-DENSITY ANALYTICAL OVERVIEW KPI SUMMARY CARDS -->
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
        <!-- Card A: Global Collective Operational Outlays -->
        <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 flex flex-col justify-between">
            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Gross Outlays Pool</span>
            <div class="flex items-baseline gap-1 mt-1">
                <span class="text-xl font-black text-slate-900 font-mono">KES {{ number_format($grossExpensesTotal, 2) }}</span>
            </div>
            <span class="text-[9px] text-gray-400 mt-2 font-medium">Cumulative lifetime running costs</span>
        </div>

        <!-- Card B: Statutory and Legal Administrative Vouchers -->
        <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 flex flex-col justify-between">
            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Statutory Fees</span>
            <div class="flex items-baseline gap-1 mt-1">
                <span class="text-xl font-black text-blue-600 font-mono">KES {{ number_format($categoryTotals['statutory_fees'] ?? 0, 2) }}</span>
            </div>
            <span class="text-[9px] text-gray-400 mt-2 font-medium">State filings & regulatory compliance</span>
        </div>

        <!-- Card C: Logistics, Refreshments and Stationeries -->
        <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 flex flex-col justify-between">
            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Logistics & Amenities</span>
            <div class="flex items-baseline gap-1 mt-1">
                @php 
                    $amenitiesTotal = ($categoryTotals['stationery'] ?? 0) + ($categoryTotals['transport'] ?? 0) + ($categoryTotals['refreshments'] ?? 0);
                @endphp
                <span class="text-xl font-black text-amber-600 font-mono">KES {{ number_format($amenitiesTotal, 2) }}</span>
            </div>
            <span class="text-[9px] text-gray-400 mt-2 font-medium">Office books, travel, and sessions tea</span>
        </div>

        <!-- Card D: Miscellaneous Other Group Expenditures -->
        <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 flex flex-col justify-between">
            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Uncategorised / Other</span>
            <div class="flex items-baseline gap-1 mt-1">
                <span class="text-xl font-black text-gray-600 font-mono">KES {{ number_format($categoryTotals['other'] ?? 0, 2) }}</span>
            </div>
            <span class="text-[9px] text-gray-400 mt-2 font-medium">General overhead support expenses</span>
        </div>
    </div>

    <!-- 📊 DUAL COLUMN MATRIX INTERACTIVE GRID -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- SIDE PANEL COLUMN 1: EXPENDITURE RECORD INTAKE FORM -->
        <div class="bg-white p-5 rounded-xl shadow border border-gray-100 h-fit space-y-4">
            <div>
                <h3 class="font-black text-gray-800 text-sm uppercase tracking-wide">Log Operational Outlay</h3>
                <p class="text-[11px] text-gray-400 mt-0.5 leading-relaxed">Register corporate overhead costs, tag allocation channels, and upload scanned supporting invoice receipts vouchers.</p>
            </div>

            <form method="POST" action="{{ route('expenses.store') }}" enctype="multipart/form-data" class="space-y-3.5 font-bold text-xs text-gray-600">
                @csrf

                <div>
                    <label class="block text-gray-700 mb-1">Outlay Disbursement Date *</label>
                    <input type="date" name="expense_date" value="{{ date('Y-m-d') }}" required max="{{ date('Y-m-d') }}" class="w-full text-sm p-2 border border-gray-300 rounded-lg bg-white font-medium font-mono focus:ring-1 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-gray-700 mb-1">Expense Allocation Category *</label>
                    <select name="category" required class="w-full text-xs p-2.5 border border-gray-300 rounded-lg bg-white font-bold focus:ring-1 focus:ring-blue-500 text-gray-700">
                        <option value="stationery">📋 Office Stationery & Print Supplies</option>
                        <option value="transport">🚗 Committee Travel & Mobilization Logistics</option>
                        <option value="refreshments">☕ General Meeting Refreshments & Snacks</option>
                        <option value="statutory_fees">⚖️ Legal, Banking & State Regulatory Filings</option>
                        <option value="other">⚙️ Miscellaneous Other Operational Overhead</option>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-gray-700 mb-1">Disbursement Channel *</label>
                        <select name="payment_method" required class="w-full text-[11px] p-2.5 border border-gray-300 rounded-lg bg-white font-bold focus:ring-1 focus:ring-blue-500 text-gray-700">
                            <option value="cash">💵 Cash Box Handout</option>
                            <option value="mpesa">📱 Safaricom M-Pesa</option>
                            <option value="bank_wire">🏦 Corporate Bank Transfer</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-gray-700 mb-1">Reference Code / ID</label>
                        <input type="text" name="reference_number" placeholder="e.g. QXG79NJZ0K / CHQ-104" class="w-full text-[11px] p-2.5 border border-gray-300 rounded-lg bg-white font-mono font-bold uppercase focus:ring-1 focus:ring-blue-500 placeholder-gray-300">
                    </div>
                </div>

                <div>
                    <label class="block text-gray-700 mb-1">Net Outlay Amount (KES) *</label>
                    <input type="number" name="amount" min="1" max="{{ $expensesVaultBalance }}" step="0.01" placeholder="e.g. 3500" required class="w-full text-sm p-2.5 border border-gray-300 rounded-lg bg-white font-mono font-bold focus:ring-1 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-gray-700 mb-1">Comprehensive Voucher Particulars *</label>
                    <textarea name="description" rows="3" required placeholder="Detail specific vendor context, itemize purchases, or copy board minute authorizations matching this cash disbursement..." class="w-full text-xs p-2.5 border border-gray-300 rounded-lg font-medium leading-normal bg-white focus:ring-1 focus:ring-blue-500 shadow-inner"></textarea>
                </div>

                <div>
                    <label class="block text-gray-700 mb-1">Attach Scanned Receipt Document (PDF/Image)</label>
                    <input type="file" name="attachment" class="w-full text-[10px] text-gray-400 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-[10px] file:font-bold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer">
                </div>

                <button type="submit" class="w-full bg-slate-900 hover:bg-black text-white text-xs font-black py-2.5 px-4 rounded-xl shadow transition tracking-wide uppercase">
                    🚀 Verify and Post Expense Voucher
                </button>
            </form>
        </div>

                <!-- MAIN LAYOUT COLUMN 2 & 3: PAGINATED ACTIVITY GENERAL EXPENSES TRACKER LOG -->
        <div class="lg:col-span-2 bg-white rounded-xl shadow border border-gray-100 overflow-hidden flex flex-col justify-between min-h-[450px]">
            <div>
                                <div class="p-4 bg-gray-50 border-b flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h3 class="font-black text-gray-800 text-xs uppercase tracking-wider">Expenditure General Ledger Book</h3>
                    </div>
                    
                    <!-- Dynamic Sorting Dropdown Filter Form -->
                    <div class="flex flex-wrap items-center gap-2">
                        <form method="GET" action="{{ route('expenses.index') }}" class="flex items-center gap-1.5">
                            <select name="category" onchange="this.form.submit()" class="text-[11px] p-1.5 border border-gray-300 rounded-lg font-bold bg-white focus:ring-1 focus:ring-blue-500 text-gray-700 shadow-3xs">
                                <option value="">📁 View All Ledger Categories</option>
                                <option value="stationery" {{ request('category') === 'stationery' ? 'selected' : '' }}>Office Stationery</option>
                                <option value="transport" {{ request('category') === 'transport' ? 'selected' : '' }}>Travel Logistics</option>
                                <option value="refreshments" {{ request('category') === 'refreshments' ? 'selected' : '' }}>Refreshments</option>
                                <option value="statutory_fees" {{ request('category') === 'statutory_fees' ? 'selected' : '' }}>Statutory Fees</option>
                                <option value="other" {{ request('category') === 'other' ? 'selected' : '' }}>Miscellaneous</option>
                            </select>
                            @if(request('category'))
                                <a href="{{ route('expenses.index') }}" class="text-[10px] text-gray-400 font-bold hover:underline">Clear</a>
                            @endif
                        </form>

                        <!-- 🚀 ADDED: FILTER-BALANCED LIVE EXPORT STREAM SHORTCUTS BUTTON MATRIX -->
                        <div class="flex items-center gap-1 border-l pl-2 border-gray-200">
                            <a href="{{ route('expenses.export.excel', ['category' => request('category')]) }}" class="bg-white hover:bg-slate-50 text-slate-700 border font-bold px-2 py-1.5 rounded-lg text-[10px] shadow-3xs inline-flex items-center gap-0.5 transition" title="Download Excel Sheet">
                                🟢 Excel
                            </a>
                            <a href="{{ route('expenses.export.pdf', ['category' => request('category')]) }}" target="_blank" class="bg-white hover:bg-slate-50 text-slate-700 border font-bold px-2 py-1.5 rounded-lg text-[10px] shadow-3xs inline-flex items-center gap-0.5 transition" title="Print PDF Statement">
                                🔴 PDF
                            </a>
                        </div>
                    </div>
                </div>


                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left border-collapse">
                        <thead class="bg-gray-100/80 text-gray-500 uppercase font-bold border-b border-gray-200">
                            <tr>
                                <th class="p-3">Disbursement Particulars</th>
                                <th class="p-3">Reference / Method</th>
                                <th class="p-3 text-right">Net Amount</th>
                                <th class="p-3 text-center">Receipt Doc</th>
                                @if(Auth::user()->hasRole('admin')) <th class="p-3 text-right">Actions</th> @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-gray-700">
                            @forelse($expenses as $item)
                                <tr class="hover:bg-slate-50/40 transition duration-100">
                                    <td class="p-3 max-w-xs">
                                        <div class="flex items-center gap-1.5">
                                            <span class="px-1.5 py-0.5 text-[9px] font-black uppercase tracking-wider rounded font-mono border bg-slate-50 text-slate-600">
                                                {{ str_replace('_', ' ', $item->category) }}
                                            </span>
                                            <span class="text-[11px] font-mono text-gray-400 font-medium">{{ \Carbon\Carbon::parse($item->expense_date)->format('d M Y') }}</span>
                                        </div>
                                        <p class="text-gray-600 font-medium text-[11px] leading-normal mt-1">{{ $item->description }}</p>
                                        <div class="text-[10px] text-gray-400 font-semibold mt-0.5">👤 Recorder: {{ $item->recorder ? $item->recorder->name : 'System Auditor' }}</div>
                                    </td>
                                    
                                    <td class="p-3 font-mono font-bold text-gray-600 text-xs">
                                        <div class="capitalize text-gray-800 text-[11px] font-sans">{{ $item->payment_method }}</div>
                                        <div class="text-[10px] text-gray-400 tracking-tight mt-0.5">{{ $item->reference_number ?? 'No Code' }}</div>
                                    </td>
                                    
                                    <td class="p-3 font-mono font-black text-red-600 text-right text-sm">KES {{ number_format($item->amount, 2) }}</td>
                                    
                                    <td class="p-3 text-center">
                                        @if($item->attachment_path)
                                            <a href="{{ Storage::url($item->attachment_path) }}" target="_blank" class="text-blue-600 hover:text-blue-800 font-bold tracking-tight inline-flex items-center gap-0.5 hover:underline text-[11px]">
                                                📎 Open File
                                            </a>
                                        @else
                                            <span class="text-gray-300 italic font-mono font-normal">--</span>
                                        @endif
                                    </td>

                                    @if(Auth::user()->hasRole('admin'))
                                        <td class="p-3 text-right">
                                            <form method="POST" action="{{ route('expenses.destroy', $item->id) }}" onsubmit="return confirm('⚠️ SYSTEM AUDIT WARNING: Erasing this expense voucher permanently removes the record lines and alters ledger history metrics. Proceed?')" class="inline-block">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-500 hover:text-red-700 font-black hover:underline tracking-tighter text-[11px] bg-transparent border-0 cursor-pointer">
                                                    ❌ Delete
                                                </button>
                                            </form>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="p-16 text-center text-gray-400 italic font-medium">
                                        <span class="text-3xl block mb-2">💵</span>
                                        No expenditure transactions logged under this ledger search category view.<br>
                                        <span class="text-[10px] not-italic font-normal text-gray-400 mt-1 block">Operational outlays posted from the initializer container on the left will render here.</span>
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="p-3 bg-gray-50 border-t border-gray-100 font-semibold">
                {{ $expenses->appends(request()->query())->links() }}
            </div>
        </div>
    </div>

        <!-- 📒 EXPENSES SUB-VAULT ALLOCATIONS & SPEND LEDGER -->
    <div class="bg-white rounded-xl shadow border border-gray-100 overflow-hidden">
        <div class="p-4 bg-amber-50/40 border-b">
            <h3 class="font-black text-gray-800 text-xs uppercase tracking-wider">Expenses Sub-Vault Funding & Spend Audit Trail</h3>
            <p class="text-[11px] text-gray-500 mt-0.5">Traces incoming allocations from the Central Vault alongside operational expense deductions.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-gray-100 text-gray-600 border-b">
                    <tr>
                        <th class="p-3">Movement Description</th>
                        <th class="p-3">Ref Code</th>
                        <th class="p-3 text-right">Outflow / Spend (-)</th>
                        <th class="p-3 text-right">Allocation In (+)</th>
                        <th class="p-3 text-right">Sub-Vault Balance</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($vaultMovements as $mv)
                        <tr class="hover:bg-gray-50/50">
                            <td class="p-3 text-gray-800 font-medium">
                                {{ $mv->description }}
                                <span class="block text-[10px] text-gray-400">📅 {{ \Carbon\Carbon::parse($mv->created_at)->format('d M Y H:i') }} • Officer: {{ $mv->officer_name ?? 'System' }}</span>
                            </td>
                            <td class="p-3 font-mono text-gray-500">{{ $mv->transaction_code ?? 'N/A' }}</td>
                            <td class="p-3 text-right font-mono font-bold text-red-600">{{ $mv->debit > 0 ? 'KES ' . number_format($mv->debit, 2) : '-' }}</td>
                            <td class="p-3 text-right font-mono font-bold text-emerald-600">{{ $mv->credit > 0 ? 'KES ' . number_format($mv->credit, 2) : '-' }}</td>
                            <td class="p-3 text-right font-mono font-black text-amber-900 bg-amber-50/20">KES {{ number_format($mv->balance, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="p-6 text-center text-gray-400 italic">No sub-vault funding movements recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>


</div>
@endsection

