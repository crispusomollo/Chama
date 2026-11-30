@extends('layouts.erp')

@section('title', 'Master Loans Ledger Report')

@section('content')
<div class="space-y-6">

    <!-- 🧭 TOP HEADER CONTROL NAVIGATION ROW -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-4 rounded-xl shadow-sm border border-gray-100 print:hidden">
        <div>
            <h2 class="text-xl font-bold text-gray-800">Master Loans Ledger Report</h2>
            <p class="text-xs text-gray-500 mt-0.5">Comprehensive audit overview tracking group credit risk allocations, active servicing sheets, and historical balances.</p>
        </div>
        <a href="{{ route('financials.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl border border-gray-300 transition">
            ← Back to Control Hub
        </a>
    </div>

    <!-- 📊 POOL STATS METRICS BANNER CARDS -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="bg-white p-4 rounded-xl shadow-xs border-l-4 border-blue-600">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Filtered Loan Principal Volume</p>
            <h3 class="text-base font-black text-gray-800 mt-0.5">{{ $currency }} {{ number_format($totalLoansVolume, 2) }}</h3>
        </div>
        <div class="bg-white p-4 rounded-xl shadow-xs border-l-4 border-red-600">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Filtered Outstanding Unrecovered Arrears</p>
            <h3 class="text-base font-black text-red-600 mt-0.5">{{ $currency }} {{ number_format($totalOutstandingDebt, 2) }}</h3>
        </div>
    </div>

    <!-- 🧭 SEARCH INPUT FILTERS AND EXPORT COMMAND CONTROLS ROW -->
    <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 print:hidden mx-0.5">
        <form method="GET" action="{{ route('loans.master_ledger_report') }}" class="grid grid-cols-1 md:grid-cols-5 gap-3 items-end">
            
            <!-- Autocomplete Text Filter Column -->
            <div class="relative text-left md:col-span-1" id="ledger-autocomplete-area">
                <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1 tracking-wider">Search Member Name</label>
                <input type="text" id="ledgerSearchInput" placeholder="Type member name..." class="w-full border border-gray-300 rounded-lg px-3 py-1.5 text-xs font-semibold focus:ring-1 focus:ring-blue-500 bg-gray-50" autocomplete="off" value="{{ request('search') }}">
                <input type="hidden" name="search" id="real_ledger_search_query" value="{{ request('search') }}">
                
                <div id="ledgerResultsPanel" class="absolute z-50 bg-white border border-gray-200 rounded-lg shadow-lg w-full mt-1 hidden max-h-44 overflow-y-auto text-xs font-bold text-gray-700">
                    <div class="px-3 py-1.5 text-gray-400 bg-gray-50 italic text-[10px] border-b">Select profile to link...</div>
                    @foreach($borrowers as $b)
                        <div class="px-3 py-2 hover:bg-blue-50 hover:text-blue-700 cursor-pointer ledger-member-option transition border-b border-gray-50 last:border-0" data-name="{{ $b->full_name }}">👤 {{ $b->full_name }}</div>
                    @endforeach
                </div>
            </div>

            <!-- Portfolio Status Option Selector -->
            <div>
                <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1 tracking-wider">Account Stage Status</label>
                <select name="status" onchange="this.form.submit()" class="w-full border border-gray-300 rounded-lg p-1.5 text-xs focus:ring-blue-500 text-gray-700 font-semibold bg-gray-50">
                    <option value="">-- View All Active Statuses --</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Applications Queue</option>
                    <option value="review" {{ request('status') === 'review' ? 'selected' : '' }}>Treasurer Review Queue</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active Servicing</option>
                    <option value="overdue" {{ request('status') === 'overdue' ? 'selected' : '' }}>Overdue Delinquent</option>
                    <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed Closed Ledgers</option>
                </select>
            </div>

            <!-- Date Constraints Row parameters -->
            <div>
                <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1 tracking-wider">From Application Date</label>
                <input type="date" name="from_date" value="{{ request('from_date') }}" class="w-full border border-gray-300 rounded-lg p-1.5 text-xs focus:ring-blue-500 bg-gray-50 font-medium">
            </div>
            <div>
                <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1 tracking-wider">To Application Date</label>
                <input type="date" name="to_date" value="{{ request('to_date') }}" class="w-full border border-gray-300 rounded-lg p-1.5 text-xs focus:ring-blue-500 bg-gray-50 font-medium">
            </div>

            <!-- Action buttons extraction downloads links row -->
            <div class="flex gap-2">
                <button type="submit" class="bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs px-4 py-2 rounded-lg shadow transition flex-1">🔍 Filter</button>
                <a href="{{ route('loans.export.excel', request()->query()) }}" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs px-2.5 py-2 rounded-lg text-center shadow transition" title="Export to Excel Spreadsheet">📥 XL</a>
                <a href="{{ route('loans.export.pdf', request()->query()) }}" target="_blank" class="bg-red-600 hover:bg-red-700 text-white font-bold text-xs px-2.5 py-2 rounded-lg text-center shadow transition" title="Download Landscape PDF Document">🖨️ PDF</a>
                @if(request()->anyFilled(['search', 'status', 'from_date', 'to_date']))
                    <a href="{{ route('loans.master_ledger_report') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 border font-bold text-xs px-2.5 py-2 rounded-lg transition">🔄</a>
                @endif
            </div>

        </form>
    </div>

    <!-- 🗂️ MASTER AUDIT DATA REGISTRY ACCOUNT TABLE GRID -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-gray-100 text-gray-600 border-b">
                    <tr>
                        <!-- SORTABLE COLUMN LINK HANDLERS -->
                        <th class="px-4 py-3 text-left">
                            <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'id', 'sort_order' => $sortOrder === 'asc' ? 'desc' : 'asc']) }}" class="hover:underline flex items-center gap-1">
                                Loan ID ID {!! $sortBy === 'id' ? ($sortOrder === 'asc' ? '▲' : '▼') : '↕' !!}
                            </a>
                        </th>
                        <th class="px-4 py-3 text-left">Borrower Name</th>
                        <th class="px-4 py-3 text-left">
                            <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'loan_date', 'sort_order' => $sortOrder === 'asc' ? 'desc' : 'asc']) }}" class="hover:underline flex items-center gap-1">
                                Posting Date {!! $sortBy === 'loan_date' ? ($sortOrder === 'asc' ? '▲' : '▼') : '↕' !!}
                            </a>
                        </th>
                        <th class="px-4 py-3 text-right">
                            <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'amount', 'sort_order' => $sortOrder === 'asc' ? 'desc' : 'asc']) }}" class="hover:underline flex items-center gap-1 justify-end">
                                Principal {!! $sortBy === 'amount' ? ($sortOrder === 'asc' ? '▲' : '▼') : '↕' !!}
                            </a>
                        </th>
                        <th class="px-4 py-3 text-right">Total Payable</th>
                        <th class="px-4 py-3 text-right">
                            <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'balance', 'sort_order' => $sortOrder === 'asc' ? 'desc' : 'asc']) }}" class="hover:underline flex items-center gap-1 justify-end">
                                Outstanding Balance {!! $sortBy === 'balance' ? ($sortOrder === 'asc' ? '▲' : '▼') : '↕' !!}
                            </a>
                        </th>
                        <th class="px-4 py-3 text-center">Lifecycle Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($loans as $loan)
                        <tr class="hover:bg-gray-50/50 transition">
                            <td class="px-4 py-3.5 font-bold font-mono text-gray-500">#{{ str_pad($loan->id, 4, '0', STR_PAD_LEFT) }}</td>
                                                        <td class="px-4 py-3.5 font-semibold text-gray-800">{{ $loan->borrower->full_name ?? 'Unknown Member' }}</td>
                            <td class="px-4 py-3.5 text-gray-500">{{ \Carbon\Carbon::parse($loan->loan_date)->format('d M Y') }}</td>
                            <td class="px-4 py-3.5 text-right font-medium text-gray-700 font-mono">{{ number_format($loan->amount, 2) }}</td>
                            <td class="px-4 py-3.5 text-right font-medium text-gray-500 font-mono">{{ number_format($loan->total_payable, 2) }}</td>
                            <td class="px-4 py-3.5 text-right font-black font-mono {{ $loan->balance > 0 ? 'text-red-600' : 'text-gray-400' }}">{{ number_format($loan->balance, 2) }}</td>
                            <td class="px-4 py-3.5 text-center">
                                <span class="px-2.5 py-0.5 rounded text-[10px] font-black uppercase border
                                    {{ $loan->loan_status === 'active' ? 'bg-green-100 text-green-700 border-green-200' : '' }}
                                    {{ $loan->loan_status === 'overdue' ? 'bg-red-100 text-red-700 border-red-200' : '' }}
                                    {{ $loan->loan_status === 'completed' ? 'bg-gray-100 text-gray-600 border-gray-200' : '' }}
                                    {{ $loan->loan_status === 'not_disbursed' ? 'bg-blue-100 text-blue-700 border-blue-200' : '' }}
                                ">
                                    {{ str_replace('_', ' ', $loan->loan_status) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-gray-400 italic">No historical credit entries found matching the filter search parameters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($loans->hasPages())
            <div class="p-3 border-t bg-gray-50/50 flex flex-col sm:flex-row justify-between items-center gap-2 text-xs text-gray-500 font-medium print:hidden">
                <div>Showing {{ $loans->firstItem() }} to {{ $loans->lastItem() }} of {{ $loans->total() }} recorded loans</div>
                <div class="pagination-links-wrapper">{{ $loans->links() }}</div>
            </div>
        @endif
    </div>

</div> <!-- Closes the master layout space wrapper layout -->

{{-- INTERACTIVE SUGGESTIONS AUTOCOMPLETE LOGIC SCRIPTS --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('ledgerSearchInput');
    const resultsBox = document.getElementById('ledgerResultsPanel');
    const hiddenQueryInput = document.getElementById('real_ledger_search_query');
    const options = resultsBox.querySelectorAll('.ledger-member-option');

    searchInput.addEventListener('focus', () => resultsBox.classList.remove('hidden'));
    
    searchInput.addEventListener('keyup', function () {
        let value = this.value.toLowerCase().trim();
        hiddenQueryInput.value = this.value;
        options.forEach(option => {
            let text = option.dataset.name.toLowerCase();
            if (text.includes(value)) { 
                option.style.setProperty('display', 'block', 'important'); 
            } else { 
                option.style.setProperty('display', 'none', 'important'); 
            }
        });
    });

    
    options.forEach(option => {
        option.addEventListener('click', function () {
            const selectedName = this.dataset.name ? this.dataset.name.trim() : '';
            searchInput.value = selectedName;
            hiddenQueryInput.value = selectedName; // Saves pure text string without emojis
            resultsBox.classList.add('hidden');
        });
    });


    document.addEventListener('click', function (e) {
        if (!e.target.closest('#ledgerSearchInput') && !e.target.closest('#ledgerResultsPanel')) { 
            resultsBox.classList.add('hidden'); 
        }
    });
});
</script>
@endsection
