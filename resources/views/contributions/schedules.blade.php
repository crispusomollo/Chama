@extends('layouts.erp')

@section('title', 'Contribution Compliance Center')

@section('content')

<div class="space-y-6">

    {{-- HEADER CONTROLS ACTION ROW --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-4 rounded-xl shadow border border-gray-100">
        <div>
            <h2 class="text-xl font-bold text-gray-800">
                Contribution Compliance Center
            </h2>
            <p class="text-xs text-gray-500 mt-0.5">
                Track monthly commitment statuses, unpaid balances, and default penalties.
            </p>
        </div>

        <div class="flex items-center gap-2">
            <!-- SPREADSHEET EXPORT TRIGGER BUTTON -->
            <button onclick="exportSchedulesToExcel()" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs px-4 py-2.5 rounded-xl shadow-sm transition flex items-center gap-1.5">
                📥 Export to Excel
            </button>

            <a href="{{ route('schedules.export.pdf', request()->query()) }}" class="bg-red-600 hover:bg-red-700 text-white font-bold text-xs px-4 py-2.5 rounded-xl shadow-sm transition flex items-center gap-1.5 text-center font-sans">
                🖨️ Export to PDF
            </a>

            <a href="{{ route('contributions.index') }}" 
               class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-4 py-2.5 rounded-xl border border-gray-300 transition shadow-xs">
                ← Back to Main Desk
            </a>
        </div>
    </div>

    {{-- RECONCILED ACCURATE KPI SUMMARY ROW --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Total Expected</p>
            <p class="text-base font-black text-blue-600 mt-1">KES {{ number_format($totalExpected, 2) }}</p>
        </div>
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Total Received</p>
            <p class="text-base font-black text-green-600 mt-1">KES {{ number_format($totalPaid, 2) }}</p>
        </div>
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Total Outstanding</p>
            <p class="text-base font-black text-red-600 mt-1">KES {{ number_format($totalBalance, 2) }}</p>
        </div>
        <div class="bg-white p-4 rounded-xl shadow border border-gray-100">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Accumulated Penalties</p>
            <p class="text-base font-black text-amber-600 mt-1">KES {{ number_format($totalPenalties, 2) }}</p>
        </div>
    </div>

    {{-- ADVANCED SEARCH FILTERS & CRITERIA BAR HUB --}}
    <div class="bg-white p-4 rounded-xl shadow border border-gray-100 mx-1">
        <form method="GET" action="{{ route('contributions.schedules') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
            
            <!-- Filter 1: Name Text Search -->
                        <!-- ========================================== -->
            <!-- 🚀 REFACTORED AUTOCOMPLETE MEMBER SEARCH BOX -->
            <!-- ========================================== -->
            <div class="relative w-full text-left">
                <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Search Member Name</label>
                
                <!-- Visible Lookup Input Box -->
                <input
                    type="text"
                    id="memberSearch"
                    placeholder="🔍 Type name to filter..."
                    class="w-full border border-gray-300 rounded-lg px-3 py-1.5 text-xs font-semibold focus:ring-1 focus:ring-blue-500 focus:border-blue-500 bg-gray-50"
                    autocomplete="off"
                    value="{{ request('search') }}">

                <!-- Hidden Input passes the chosen text filter safely back to the schedules query method -->
                <input type="hidden" name="search" id="real_search_query" value="{{ request('search') }}">

                <!-- Absolute Dropdown Selection Container Matrix -->
                <div id="memberResults" class="absolute z-50 bg-white border border-gray-200 rounded-lg shadow-lg w-full mt-1 hidden max-h-48 overflow-y-auto text-xs font-bold text-gray-700">
                    <div class="px-3 py-2 text-gray-400 bg-gray-50 italic text-[10px] border-b border-gray-100 font-medium">Click a member profile to link...</div>
                    @foreach($availablePeriods && isset($schedules) ? \App\Models\Borrower::orderBy('firstname')->get() : [] as $b)
                        <div class="px-3 py-2 hover:bg-blue-50 hover:text-blue-700 cursor-pointer member-option transition border-b border-gray-50 last:border-0"
                             data-name="{{ $b->full_name }}">
                            👤 {{ $b->full_name }}
                        </div>
                    @endforeach
                </div>
            </div>


            <!-- Filter 2: Historical Calendar Month Selector -->
            <div>
                <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1 tracking-wider">Select Accounting Period</label>
                <select name="period" onchange="this.form.submit()" class="w-full border border-gray-300 rounded-lg p-2 text-xs focus:ring-blue-500 text-gray-700 font-semibold bg-gray-50">
                    @foreach($availablePeriods as $p)
                        <option value="{{ $p }}" {{ $targetPeriod === $p ? 'selected' : '' }}>
                            📅 {{ \Carbon\Carbon::parse($p . '-01')->format('F Y') }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Filter 3: Compliance Category Dropdown Selection Switch -->
            <div>
                <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Compliance Status Filter</label>
                <select name="status" class="w-full border border-gray-300 rounded-lg px-3 py-1.5 text-xs font-semibold focus:ring-1 focus:ring-blue-500 bg-gray-50">
                    <option value="ALL" {{ request('status') === 'ALL' || !request('status') ? 'selected' : '' }}>🔍 View All Active Schedules</option>
                    <option value="PAID" {{ request('status') === 'PAID' || request('status') === 'paid' ? 'selected' : '' }}>🟢 Fully Paid Commitments</option>
                    <option value="PARTIAL" {{ request('status') === 'PARTIAL' ? 'selected' : '' }}>🟡 Partially Cleared Schedules</option>
                    <option value="OVERDUE" {{ request('status') === 'OVERDUE' ? 'selected' : '' }}>🔴 Overdue Default Records</option>
                </select>
            </div>

            <!-- Submission Actions Desk Button Row -->
            <div class="flex gap-2">
                <button type="submit" class="bg-gray-800 hover:bg-black text-white text-xs font-bold px-4 py-2 rounded-lg transition flex-1">
                    Apply Filters
                </button>
                @if(request()->anyFilled(['search', 'status', 'period']))
                    <a href="{{ route('contributions.schedules') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold px-3 py-2 rounded-lg border text-center transition">
                        Reset
                    </a>
                @endif
            </div>

        </form>
    </div>


    {{-- COMPLIANCE DATA TABLE REGISTER LAYER --}}
    <div class="space-y-3">
        <!-- STANDARDIZED REUSABLE COMPONENT TABLE INTERFACE -->
        <x-chama-table :headers="['Chama Member Profile', 'Target Period', 'Expected Value', 'Total Paid', 'Remaining Balance', 'Active Penalty', 'Compliance Status']">
            @forelse($schedules as $s)
                <tr class="hover:bg-gray-50/50 transition">
                    <td class="p-3.5 font-bold text-gray-900 text-xs">{{ $s->borrower->full_name }}</td>
                    <td class="p-3.5 text-xs text-gray-500 font-mono font-bold">{{ $s->period }}</td>
                    <td class="p-3.5 text-xs font-semibold text-gray-700">KES {{ number_format($s->expected_amount, 2) }}</td>
                    <td class="p-3.5 text-xs font-bold text-green-600">KES {{ number_format($s->paid_amount, 2) }}</td>
                    <td class="p-3.5 text-xs font-bold text-red-600">KES {{ number_format($s->balance, 2) }}</td>
                    <td class="p-3.5 text-xs font-bold text-amber-600">KES {{ number_format($s->penalty, 2) }}</td>
                    <td class="p-3.5">
                        @if($s->status == 'paid')
                            <span class="bg-green-50 text-green-700 border border-green-200 px-2.5 py-0.5 rounded-full text-[10px] font-black tracking-wider">PAID</span>
                        @elseif($s->status == 'partial')
                            <span class="bg-amber-50 text-amber-700 border border-amber-200 px-2.5 py-0.5 rounded-full text-[10px] font-black tracking-wider">PARTIAL</span>
                        @elseif($s->status == 'overdue')
                            <span class="bg-red-50 text-red-700 border border-red-200 px-2.5 py-0.5 rounded-full text-[10px] font-black tracking-wider animate-pulse">OVERDUE</span>
                        @else
                            <span class="bg-gray-50 text-gray-600 border border-gray-200 px-2.5 py-0.5 rounded-full text-[10px] font-black tracking-wider">PENDING</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="p-8 text-center text-gray-400 italic font-medium">
                        No member compliance schedules found inside the current ledger registry block.
                    </td>
                </tr>
            @endforelse
        </x-chama-table>
    </div>

    {{-- PAGINATION INTERFACE LINKS (NOW LIMITED TO EXACTLY 10 ITEMS PER PAGE VIEW) --}}
    <div class="pt-1">
        {{ $schedules->links() }}
    </div>

</div>

{{-- INTERACTIVE AUTOCOMPLETE LOOKUP SUGGESTION CONTROLLER SCRIPT --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('memberSearch');
    const resultsBox = document.getElementById('memberResults');
    const hiddenQueryInput = document.getElementById('real_search_query');
    const options = resultsBox.querySelectorAll('.member-option');

    // Show suggestion results panel on active box focus
    searchInput.addEventListener('focus', () => {
        resultsBox.classList.remove('hidden');
    });

    // Run rapid text filters on key release loops
    searchInput.addEventListener('keyup', function () {
        let value = this.value.toLowerCase().trim();
        hiddenQueryInput.value = this.value; // Keeps typing string mapped to query form

        options.forEach(option => {
            let text = option.dataset.name.toLowerCase();
            if (text.includes(value)) {
                option.style.setProperty('display', 'block', 'important');
            } else {
                option.style.setProperty('display', 'none', 'important');
            }
        });
    });

    // Capture explicit row item selection click
    options.forEach(option => {
        option.addEventListener('click', function () {
            const selectedName = this.dataset.name;
            searchInput.value = selectedName;
            hiddenQueryInput.value = selectedName; // Locks full string context for controller execution
            resultsBox.classList.add('hidden');
        });
    });

    // Dismiss panel container when clicking outside components boundaries
    document.addEventListener('click', function (e) {
        if (!e.target.closest('#memberSearch') && !e.target.closest('#memberResults')) {
            resultsBox.classList.add('hidden');
        }
    });
});
</script>


{{-- CLIENT-SIDE AUTOMATED EXCEL EXPORTER SCRIPT ENGINE --}}
<script>
function exportSchedulesToExcel() {
    const rawData = @json($schedules);
    const records = rawData.data || []; 
    
    if(records.length === 0) {
        alert("No compliance data lines available to download inside the current registry page view selection.");
        return;
    }

    const activePeriodLabel = "{{ \Carbon\Carbon::parse($targetPeriod . '-01')->format('F_Y') }}";

    let csvRows = [];
    csvRows.push(`"CHAMA COMPLIANCE SHEET REPORT FOR - ${activePeriodLabel.toUpperCase()}"`);
    csvRows.push('');
    csvRows.push("Chama Member Full Name,Target Accounting Period,Expected Target Allocation (KES),Total Amount Paid (KES),Outstanding Arrears Balance (KES),Active Default Penalty (KES),Current Compliance Status");

    records.forEach(item => {
        // 🚀 FIXED: Combines raw database columns 'firstname' and 'lastname' instead of using 'full_name'
        let memberName = 'Unknown Member';
        if (item.borrower) {
            const first = item.borrower.firstname ? item.borrower.firstname.trim() : '';
            const last = item.borrower.lastname ? item.borrower.lastname.trim() : '';
            memberName = (first + ' ' + last).trim() || 'Unknown Member';
        }

        let row = [
            `"${memberName}"`,
            `"${item.period}"`,
            item.expected_amount ?? 0,
            item.paid_amount ?? 0,
            item.balance ?? 0,
            item.penalty ?? 0,
            `"${String(item.status ?? 'PENDING').toUpperCase()}"`
        ];
        csvRows.push(row.join(","));
    });

    const csvContent = csvRows.join("\n");
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const downloadLink = document.createElement("a");

    if (downloadLink.download !== undefined) {
        const url = URL.createObjectURL(blob);
        downloadLink.setAttribute("href", url);
        downloadLink.setAttribute("download", `Chama_Compliance_Report_${activePeriodLabel}.csv`);
        document.body.appendChild(downloadLink);
        downloadLink.click();
        document.body.removeChild(downloadLink);
    }
}
</script>


@endsection
